<?php

namespace App\Http\Controllers\Api;

use App\Events\SystemDataUpdated;
use App\Http\Controllers\Controller;
use App\Services\ExpertSystemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExpertSystemController extends Controller
{
    public function __construct(
        private readonly ExpertSystemService $esService
    ) {}

    private function resolveActorId(Request $request): int
    {
        return (int) (
            $request->input('id_user')
            ?? $request->header('X-User-Id')
            ?? $request->user()?->id_user
            ?? 1
        );
    }

    private function safeBroadcast(object $event): void
    {
        try {
            broadcast($event)->toOthers();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * GET /api/v1/es/overview
     * Menampilkan Working Memory lintas modul (TPS, OAS, KMS, MIS, DSS),
     * hasil inferensi otomatis, daftar aturan pakar, dan riwayat konsultasi.
     */
    public function overview(Request $request): JsonResponse
    {
        $domain = $request->query('domain');
        $inference = $this->esService->runForwardChaining($domain);

        $rules = DB::table('es_rules')->orderBy('kode_rule')->get();
        $consultations = DB::table('es_consultations')
            ->join('users', 'es_consultations.id_user', '=', 'users.id_user')
            ->select('es_consultations.*', 'users.nama_lengkap as konsultan')
            ->orderByDesc('es_consultations.id_consultation')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => 'success',
            'working_memory' => $inference['working_memory'],
            'diagnoses' => $inference['diagnoses'],
            'summary' => [
                'total_aturan' => $inference['total_aturan_dievaluasi'],
                'diagnosis_terpicu' => $inference['total_diagnosis_terpicu'],
                'cf_tertinggi' => $inference['cf_tertinggi'],
            ],
            'rules' => $rules,
            'consultations' => $consultations,
        ]);
    }

    /**
     * POST /api/v1/es/diagnose
     * Menjalankan konsultasi pakar (Forward Chaining + Certainty Factor)
     * dan menyimpan jejak penalaran ke tabel es_consultations.
     */
    public function diagnose(Request $request): JsonResponse
    {
        $userId = $this->resolveActorId($request);

        $validated = $request->validate([
            'domain' => 'nullable|in:ALL,TPS,OAS,KMS,MIS,DSS,TERPADU',
            'cf_fakta' => 'nullable|numeric|min:0.1|max:1.0',
            'gejala_tambahan' => 'nullable|array',
            'simpan_riwayat' => 'nullable|boolean',
        ]);

        $domain = $validated['domain'] ?? 'ALL';
        $cfFakta = (float) ($validated['cf_fakta'] ?? 1.0);
        $customFacts = $validated['gejala_tambahan'] ?? [];
        $result = $this->esService->runForwardChaining($domain, $customFacts, $cfFakta);

        $consultationId = null;
        if ($validated['simpan_riwayat'] ?? true) {
            $consultationId = DB::table('es_consultations')->insertGetId([
                'id_user' => $userId,
                'mode_inferensi' => empty($customFacts) ? 'AUTO_SCAN' : 'INTERACTIVE',
                'fakta_input_json' => json_encode($result['working_memory']),
                'hasil_diagnosis_json' => json_encode($result['diagnoses']),
                'cf_tertinggi' => $result['cf_tertinggi'],
                'status_tindak_lanjut' => 'Belum Dieksekusi',
                'waktu_konsultasi' => now(),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'id_consultation' => $consultationId,
            'inference' => $result,
        ]);
    }

    /**
     * POST /api/v1/es/rules
     * Menambahkan aturan pakar baru ke basis pengetahuan (Knowledge Base ES)
     */
    public function storeRule(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode_rule' => 'required|string|max:20|unique:es_rules,kode_rule',
            'nama_rule' => 'required|string|max:150',
            'domain_modul' => 'required|in:TPS,OAS,KMS,MIS,DSS,TERPADU',
            'kondisi' => 'required|array|min:1',
            'kondisi.*.fact' => 'required|string',
            'kondisi.*.operator' => 'required|in:>,>=,<,<=,==,!=',
            'kondisi.*.value' => 'required',
            'hipotesis' => 'required|string|max:255',
            'rekomendasi_aksi' => 'required|string',
            'aksi_otomatis_tipe' => 'required|in:CREATE_OAS_TASK,CREATE_OAS_MEMO,CREATE_KMS_DRAFT,LOG_ALERT',
            'cf_pakar' => 'required|numeric|min:0.1|max:1.0',
        ]);

        $idRule = DB::table('es_rules')->insertGetId([
            'kode_rule' => strtoupper(trim($validated['kode_rule'])),
            'nama_rule' => $validated['nama_rule'],
            'domain_modul' => $validated['domain_modul'],
            'kondisi_json' => json_encode($validated['kondisi']),
            'hipotesis' => $validated['hipotesis'],
            'rekomendasi_aksi' => $validated['rekomendasi_aksi'],
            'aksi_otomatis_tipe' => $validated['aksi_otomatis_tipe'],
            'cf_pakar' => $validated['cf_pakar'],
            'is_active' => 1,
            'created_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Aturan pakar {$validated['kode_rule']} berhasil ditambahkan.",
            'id_rule' => $idRule,
        ], 201);
    }

    /**
     * POST /api/v1/es/execute
     * Mengeksekusi rekomendasi pakar menjadi tugas/memo OAS atau draf SOP KMS
     */
    public function execute(Request $request): JsonResponse
    {
        $actorId = $this->resolveActorId($request);

        $validated = $request->validate([
            'id_rule' => 'required|integer|exists:es_rules,id_rule',
            'ditugaskan_kepada' => 'nullable|integer|exists:users,id_user',
            'id_consultation' => 'nullable|integer|exists:es_consultations,id_consultation',
        ]);

        try {
            $execution = $this->esService->executePrescription(
                (int) $validated['id_rule'],
                $actorId,
                $validated['ditugaskan_kepada'] ?? null
            );

            if (!empty($validated['id_consultation'])) {
                DB::table('es_consultations')
                    ->where('id_consultation', $validated['id_consultation'])
                    ->update(['status_tindak_lanjut' => 'Dieksekusi']);
            }

            $this->safeBroadcast(new SystemDataUpdated('ES', "Tindakan pakar {$execution['rule']} dieksekusi", $execution));

            return response()->json([
                'status' => 'success',
                'message' => "Rekomendasi pakar {$execution['rule']} berhasil dieksekusi lintas modul.",
                'execution' => $execution,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}