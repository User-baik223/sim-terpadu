<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DssEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DssController extends Controller
{
    public function __construct(private readonly DssEngineService $dssEngine)
    {
    }

    /**
     * GET /api/v1/dss/overview
     * Mengambil analisis keputusan, kriteria bobot, dan riwayat keputusan manajer
     */
    public function overview(Request $request): JsonResponse
    {
        $options = [
            'target_stok_aman' => $request->query('target_stok_aman', 10),
            'w_sales' => $request->query('w_sales', 0.35),
            'w_stock_urgency' => $request->query('w_stock_urgency', 0.35),
            'w_margin' => $request->query('w_margin', 0.15),
            'w_kms_readiness' => $request->query('w_kms_readiness', 0.15),
        ];

        $alternatives = $this->dssEngine->evaluateRestockAlternatives($options);
        $criteria = DB::table('dss_criteria')->orderBy('id_criteria')->get();

        $decisions = DB::table('dss_decisions')
            ->leftJoin('users', 'dss_decisions.id_user', '=', 'users.id_user')
            ->leftJoin('tasks', 'dss_decisions.id_task_oas', '=', 'tasks.id_task')
            ->select(
                'dss_decisions.*',
                'users.nama_lengkap as pengambil_keputusan',
                'tasks.status_task as status_tugas_oas'
            )
            ->orderByDesc('dss_decisions.diputuskan_pada')
            ->limit(25)
            ->get();

        // Indikator kesehatan lintas sistem (TPS + OAS + KMS)
        $openTasks = DB::table('tasks')->whereIn('status_task', ['Baru', 'Dikerjakan'])->count();
        $pendingDocs = DB::table('documents')->where('status_dokumen', 'Menunggu Persetujuan')->count();
        $unverifiedFeedback = DB::table('knowledge_feedbacks')->where('is_verified_solution', 0)->count();

        return response()->json([
            'status' => 'success',
            'generated_at' => now()->toDateTimeString(),
            'parameters' => $options,
            'health_indicators' => [
                'critical_restock_count' => count(array_filter($alternatives, fn ($a) => in_array($a['tingkat_prioritas'], ['Kritis', 'Tinggi']))),
                'open_oas_tasks' => $openTasks,
                'pending_oas_documents' => $pendingDocs,
                'unverified_kms_feedbacks' => $unverifiedFeedback,
            ],
            'criteria' => $criteria,
            'alternatives' => $alternatives,
            'decisions' => $decisions,
        ]);
    }

    /**
     * POST /api/v1/dss/simulate
     * Menjalankan simulasi skenario bobot & batas stok aman lalu menyimpan rekomendasi
     */
    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_stok_aman' => 'nullable|integer|min:1|max:500',
            'w_sales' => 'nullable|numeric|min:0|max:1',
            'w_stock_urgency' => 'nullable|numeric|min:0|max:1',
            'w_margin' => 'nullable|numeric|min:0|max:1',
            'w_kms_readiness' => 'nullable|numeric|min:0|max:1',
            'persist' => 'nullable|boolean',
        ]);

        $alternatives = $this->dssEngine->evaluateRestockAlternatives($validated);

        if ($request->boolean('persist', true)) {
            $this->dssEngine->persistRecommendations($alternatives);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Simulasi DSS berhasil dihitung.',
            'alternatives' => $alternatives,
        ]);
    }

    /**
     * POST /api/v1/dss/execute
     * Menetapkan keputusan manajer dan otomatis membuat tugas eksekusi di modul OAS (tasks)
     */
    public function executeDecision(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_user' => 'required|integer|exists:users,id_user',
            'id_produk' => 'nullable|integer|exists:products,id_produk',
            'ditugaskan_kepada' => 'nullable|integer|exists:users,id_user',
            'judul_keputusan' => 'required|string|max:200',
            'catatan_manajer' => 'nullable|string',
            'skor_saw' => 'nullable|numeric',
            'tingkat_prioritas' => 'nullable|in:Rendah,Sedang,Tinggi,Kritis',
            'buat_tugas_oas' => 'nullable|boolean',
        ]);

        $result = DB::transaction(function () use ($validated, $request) {
            $idRec = null;
            if (!empty($validated['id_produk'])) {
                $idRec = DB::table('dss_recommendations')->insertGetId([
                    'jenis_keputusan' => 'RESTOCK_PRODUK',
                    'id_produk' => $validated['id_produk'],
                    'judul_alternatif' => $validated['judul_keputusan'],
                    'skor_saw' => $validated['skor_saw'] ?? 0.5,
                    'tingkat_prioritas' => $validated['tingkat_prioritas'] ?? 'Tinggi',
                    'rekomendasi_tindakan' => $validated['catatan_manajer'] ?? $validated['judul_keputusan'],
                    'dihitung_pada' => now(),
                ]);
            }

            $taskId = null;
            if ($request->boolean('buat_tugas_oas', true)) {
                $assignee = $validated['ditugaskan_kepada'] ?? $validated['id_user'];
                $taskId = DB::table('tasks')->insertGetId([
                    'judul_task' => '[DSS] ' . $validated['judul_keputusan'],
                    'deskripsi' => $validated['catatan_manajer'] ?? 'Tindak lanjut keputusan manajer dari modul DSS.',
                    'ditugaskan_oleh' => $validated['id_user'],
                    'ditugaskan_kepada' => $assignee,
                    'id_produk' => $validated['id_produk'] ?? null,
                    'tenggat_waktu' => now()->addDays(2),
                    'status_task' => 'Baru',
                ]);
            }

            $decisionId = DB::table('dss_decisions')->insertGetId([
                'id_recommendation' => $idRec,
                'id_user' => $validated['id_user'],
                'id_task_oas' => $taskId,
                'judul_keputusan' => $validated['judul_keputusan'],
                'skenario_parameter' => json_encode([
                    'skor_saw' => $validated['skor_saw'] ?? null,
                    'tingkat_prioritas' => $validated['tingkat_prioritas'] ?? null,
                ]),
                'catatan_manajer' => $validated['catatan_manajer'] ?? null,
                'status_keputusan' => 'Disetujui',
                'diputuskan_pada' => now(),
            ]);

            return [
                'id_decision' => $decisionId,
                'id_task_oas' => $taskId,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Keputusan DSS tercatat dan tugas OAS telah dibuat.',
            'data' => $result,
        ], 201);
    }
}