<?php

namespace App\Http\Controllers\Api;

use App\Events\SystemDataUpdated;
use App\Http\Controllers\Controller;
use App\Services\ExecutiveInfoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ExecutiveInfoController extends Controller
{
    public function __construct(
        private readonly ExecutiveInfoService $eisService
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
     * GET /api/v1/eis/overview
     * Kokpit Utama Eksekutif: Balanced Scorecard, Enterprise Health Index,
     * Tren Harian, Performa Organisasi, Radar Risiko (DSS+ES), & Arahan Eksekutif.
     */
    public function overview(Request $request): JsonResponse
    {
        $days = max(3, min(30, (int) $request->query('days', 7)));

        $bsc = $this->eisService->getBalancedScorecard();
        $trends = $this->eisService->getExecutiveTrends($days);
        $orgPerformance = $this->eisService->getOrganizationalPerformance();
        $riskRadar = $this->eisService->getExecutiveRiskRadar();

        $directives = DB::table('eis_executive_directives')
            ->join('users', 'eis_executive_directives.id_eksekutif', '=', 'users.id_user')
            ->select('eis_executive_directives.*', 'users.nama_lengkap as eksekutif')
            ->orderByDesc('eis_executive_directives.id_directive')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => 'success',
            'enterprise_health_index' => $bsc['enterprise_health_index'],
            'predikat_kesehatan' => $bsc['predikat_kesehatan'],
            'ringkasan_finansial' => $bsc['ringkasan_finansial'],
            'scorecard' => $bsc['scorecard'],
            'trends' => $trends,
            'organizational_performance' => $orgPerformance,
            'risk_radar' => $riskRadar,
            'directives' => $directives,
        ]);
    }

    /**
     * GET /api/v1/eis/drilldown?dimension=financial|operations|knowledge|risks
     * Penelusuran mendalam dari ringkasan KPI eksekutif ke rincian operasional.
     */
    public function drilldown(Request $request): JsonResponse
    {
        $dimension = (string) $request->query('dimension', 'financial');
        $allowed = ['financial', 'operations', 'knowledge', 'risks'];

        if (!in_array(strtolower($dimension), $allowed, true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dimensi drill-down tidak valid. Gunakan: financial, operations, knowledge, atau risks.',
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'dimension' => strtolower($dimension),
            'records' => $this->eisService->drillDown($dimension),
        ]);
    }

    /**
     * POST /api/v1/eis/targets
     * Memperbarui target KPI Balanced Scorecard eksekutif.
     */
    public function updateTarget(Request $request): JsonResponse
    {
        $actorId = $this->resolveActorId($request);

        $validated = $request->validate([
            'kode_kpi' => 'required|string|exists:eis_strategic_targets,kode_kpi',
            'nilai_target' => 'required|numeric|min:0',
            'ambang_waspada' => 'required|numeric|min:0',
            'periode' => 'nullable|string|max:30',
        ]);

        DB::table('eis_strategic_targets')
            ->where('kode_kpi', $validated['kode_kpi'])
            ->update([
                'nilai_target' => $validated['nilai_target'],
                'ambang_waspada' => $validated['ambang_waspada'],
                'periode' => $validated['periode'] ?? 'Bulanan',
                'updated_by' => $actorId,
                'updated_at' => now(),
            ]);

        return response()->json([
            'status' => 'success',
            'message' => "Target KPI {$validated['kode_kpi']} berhasil diperbarui.",
        ]);
    }

    /**
     * POST /api/v1/eis/directives
     * Menerbitkan instruksi/arahan strategis eksekutif yang otomatis masuk ke OAS.
     */
    public function storeDirective(Request $request): JsonResponse
    {
        $actorId = $this->resolveActorId($request);

        $validated = $request->validate([
            'judul_arahan' => 'required|string|max:180',
            'isi_arahan' => 'required|string',
            'perspektif_bsc' => 'required|in:KEUANGAN,PELANGGAN,PROSES_INTERNAL,PEMBELAJARAN_KMS',
            'prioritas' => 'required|in:Normal,Tinggi,Kritis',
            'target_selesai' => 'required|date',
            'ditugaskan_kepada' => 'nullable|integer|exists:users,id_user',
        ]);

        $result = $this->eisService->issueExecutiveDirective($validated, $actorId);

        $this->safeBroadcast(new SystemDataUpdated(
            'EIS',
            "Arahan Eksekutif {$result['kode_arahan']} diterbitkan",
            $result
        ));

        return response()->json([
            'status' => 'success',
            'message' => "Arahan eksekutif {$result['kode_arahan']} diterbitkan & dikirim ke OAS.",
            'directive' => $result,
        ], 201);
    }

    /**
     * PATCH /api/v1/eis/directives/{id}/status
     * Memperbarui status pencapaian arahan strategis eksekutif.
     */
    public function updateDirectiveStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status_arahan' => 'required|in:Aktif,Dalam Proses,Tercapai,Dibatalkan',
        ]);

        $updated = DB::table('eis_executive_directives')
            ->where('id_directive', $id)
            ->update(['status_arahan' => $validated['status_arahan']]);

        if (!$updated) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data arahan eksekutif tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Status arahan eksekutif diperbarui menjadi {$validated['status_arahan']}.",
        ]);
    }
}