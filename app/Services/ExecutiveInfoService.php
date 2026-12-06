<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExecutiveInfoService
{
    /**
     * 1. BALANCED SCORECARD & ENTERPRISE HEALTH INDEX (Agregasi TPS, OAS, KMS, MIS, DSS, ES)
     */
    public function getBalancedScorecard(): array
    {
        // Metrik Keuangan (TPS + MIS)
        $totalOmzet = (float) DB::table('sales')
            ->where('status_transaksi', 'Completed')
            ->sum('grand_total');

        $totalModalTerjual = (float) DB::table('sale_items')
            ->join('sales', 'sale_items.id_sale', '=', 'sales.id_sale')
            ->join('products', 'sale_items.id_produk', '=', 'products.id_produk')
            ->where('sales.status_transaksi', 'Completed')
            ->sum(DB::raw('sale_items.kuantitas * products.harga_beli'));

        $estimasiLabaKotor = max(0, $totalOmzet - $totalModalTerjual);

        $avgMarginCatalog = (float) (DB::table('products')
            ->where('harga_jual', '>', 0)
            ->selectRaw('AVG(((harga_jual - harga_beli) / harga_jual) * 100) as avg_margin')
            ->value('avg_margin') ?? 0);

        // Metrik Pelanggan & Rantai Pasok (TPS)
        $totalProduk = DB::table('products')->count();
        $produkStokAman = DB::table('products')->where('stok', '>', 5)->count();
        $rasioStokAman = $totalProduk > 0 ? round(($produkStokAman / $totalProduk) * 100, 2) : 100.0;
        $totalTransaksi = DB::table('sales')->where('status_transaksi', 'Completed')->count();

        // Metrik Proses Internal (OAS)
        $totalTasks = DB::table('tasks')->count();
        $doneTasks = DB::table('tasks')->where('status_task', 'Selesai')->count();
        $totalDocs = DB::table('documents')->count();
        $approvedDocs = DB::table('documents')->where('status_dokumen', 'Disetujui')->count();

        $totalOasItems = $totalTasks + $totalDocs;
        $completedOasItems = $doneTasks + $approvedDocs;
        $rasioEfisiensiOas = $totalOasItems > 0
            ? round(($completedOasItems / $totalOasItems) * 100, 2)
            : 100.0;

        // Metrik Pembelajaran & Pertumbuhan (KMS)
        $produkDenganSop = DB::table('knowledge_articles')
            ->whereNotNull('id_produk')
            ->distinct()
            ->count('id_produk');
        $rasioCakupanKms = $totalProduk > 0
            ? round(($produkDenganSop / $totalProduk) * 100, 2)
            : 100.0;

        $actualMap = [
            'BSC-FIN-01' => round($avgMarginCatalog, 2),
            'BSC-CUS-01' => $rasioStokAman,
            'BSC-INT-01' => $rasioEfisiensiOas,
            'BSC-LRN-01' => $rasioCakupanKms,
        ];

        $targets = Schema::hasTable('eis_strategic_targets')
            ? DB::table('eis_strategic_targets')->orderBy('id_target')->get()
            : collect();

        $scorecard = [];
        $achievementScores = [];

        foreach ($targets as $t) {
            $aktual = $actualMap[$t->kode_kpi] ?? 0.0;
            $targetVal = max(0.01, (float) $t->nilai_target);
            $waspadaVal = (float) $t->ambang_waspada;

            $capaianPersen = min(100.0, round(($aktual / $targetVal) * 100, 1));
            $achievementScores[] = $capaianPersen;

            $statusRag = match (true) {
                $aktual >= $targetVal => 'HIJAU',
                $aktual >= $waspadaVal => 'KUNING',
                default => 'MERAH',
            };

            $scorecard[] = [
                'id_target' => $t->id_target,
                'kode_kpi' => $t->kode_kpi,
                'nama_kpi' => $t->nama_kpi,
                'perspektif_bsc' => $t->perspektif_bsc,
                'nilai_aktual' => $aktual,
                'nilai_target' => (float) $t->nilai_target,
                'ambang_waspada' => $waspadaVal,
                'satuan' => $t->satuan,
                'periode' => $t->periode,
                'capaian_persen' => $capaianPersen,
                'status_rag' => $statusRag,
            ];
        }

        $enterpriseHealthIndex = count($achievementScores) > 0
            ? round(array_sum($achievementScores) / count($achievementScores), 1)
            : 0.0;

        return [
            'enterprise_health_index' => $enterpriseHealthIndex,
            'predikat_kesehatan' => match (true) {
                $enterpriseHealthIndex >= 85 => 'SANGAT SEHAT (OPTIMAL)',
                $enterpriseHealthIndex >= 65 => 'CUKUP SEHAT (PERLU PENGAWASAN)',
                default => 'KRITIS (BUTUH INTERVENSI EKSEKUTIF)',
            },
            'ringkasan_finansial' => [
                'total_omzet' => $totalOmzet,
                'estimasi_laba_kotor' => $estimasiLabaKotor,
                'rata_rata_margin_persen' => round($avgMarginCatalog, 2),
                'total_transaksi' => $totalTransaksi,
            ],
            'scorecard' => $scorecard,
        ];
    }

    /**
     * 2. ANALISIS TREN TIME-SERIES (Omzet, Volume Transaksi, & Penyelesaian Tugas)
     */
    public function getExecutiveTrends(int $days = 7): array
    {
        $startDate = now()->subDays(max(1, $days - 1))->startOfDay();

        $salesDaily = DB::table('sales')
            ->where('status_transaksi', 'Completed')
            ->where('tanggal_transaksi', '>=', $startDate)
            ->selectRaw('DATE(tanggal_transaksi) as tanggal, COUNT(*) as jumlah_transaksi, SUM(grand_total) as total_omzet')
            ->groupBy(DB::raw('DATE(tanggal_transaksi)'))
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateStr = now()->subDays($i)->format('Y-m-d');
            $row = $salesDaily->get($dateStr);
            $series[] = [
                'tanggal' => $dateStr,
                'label' => now()->subDays($i)->format('d M'),
                'jumlah_transaksi' => (int) ($row->jumlah_transaksi ?? 0),
                'total_omzet' => (float) ($row->total_omzet ?? 0),
            ];
        }

        return $series;
    }

    /**
     * 3. PERFORMA UNIT & PERSONEL LINTAS MODUL (TPS + OAS + KMS)
     */
    public function getOrganizationalPerformance(): array
    {
        $users = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->select('users.id_user', 'users.nama_lengkap', 'roles.nama_role')
            ->get();

        return $users->map(function ($u) {
            $omzetKontribusi = (float) DB::table('sales')
                ->where('id_user', $u->id_user)
                ->where('status_transaksi', 'Completed')
                ->sum('grand_total');

            $tugasAssigned = DB::table('tasks')->where('ditugaskan_kepada', $u->id_user)->count();
            $tugasDone = DB::table('tasks')
                ->where('ditugaskan_kepada', $u->id_user)
                ->where('status_task', 'Selesai')
                ->count();

            $artikelKms = DB::table('knowledge_articles')->where('id_author', $u->id_user)->count();

            $skorKinerja = min(100, round(
                ($tugasAssigned > 0 ? ($tugasDone / $tugasAssigned) * 50 : 35)
                + ($artikelKms * 10)
                + ($omzetKontribusi > 0 ? 25 : 0),
                1
            ));

            return [
                'id_user' => $u->id_user,
                'nama_lengkap' => $u->nama_lengkap,
                'nama_role' => $u->nama_role ?? 'Staf',
                'omzet_tps' => $omzetKontribusi,
                'tugas_selesai' => $tugasDone,
                'tugas_total' => $tugasAssigned,
                'artikel_kms' => $artikelKms,
                'skor_kinerja' => $skorKinerja,
            ];
        })->sortByDesc('skor_kinerja')->values()->all();
    }

    /**
     * 4. RADAR RISIKO & EXCEPTION REPORTING (Sintesis DSS + ES)
     */
    public function getExecutiveRiskRadar(): array
    {
        $dssRisks = Schema::hasTable('dss_recommendations')
            ? DB::table('dss_recommendations')
                ->join('products', 'dss_recommendations.id_produk', '=', 'products.id_produk')
                ->whereIn('dss_recommendations.tingkat_prioritas', ['Kritis', 'Tinggi'])
                ->select(
                    'products.id_produk',
                    'products.nama_produk',
                    'products.stok',
                    'dss_recommendations.skor_saw',
                    'dss_recommendations.tingkat_prioritas',
                    'dss_recommendations.rekomendasi_tindakan'
                )
                ->orderByDesc('dss_recommendations.skor_saw')
                ->limit(5)
                ->get()
                ->map(fn ($r) => [
                    'sumber' => 'DSS (SAW)',
                    'judul' => "{$r->nama_produk} (Sisa stok: {$r->stok})",
                    'tingkat' => strtoupper($r->tingkat_prioritas),
                    'skor' => "SAW " . number_format((float) $r->skor_saw, 4),
                    'rekomendasi' => $r->rekomendasi_tindakan,
                ])->all()
            : [];

        $esRisks = [];
        if (class_exists(ExpertSystemService::class) && Schema::hasTable('es_rules')) {
            $esResult = app(ExpertSystemService::class)->runForwardChaining('ALL');
            foreach (array_slice($esResult['diagnoses'] ?? [], 0, 5) as $diag) {
                $esRisks[] = [
                    'sumber' => "ES ({$diag['kode_rule']})",
                    'judul' => $diag['nama_rule'],
                    'tingkat' => $diag['cf_hasil'] >= 0.90 ? 'KRITIS' : 'TINGGI',
                    'skor' => "CF " . $diag['persentase_keyakinan'] . "%",
                    'rekomendasi' => $diag['rekomendasi_aksi'],
                ];
            }
        }

        return array_merge($esRisks, $dssRisks);
    }

    /**
     * 5. DRILL-DOWN EKSEKUTIF PER DIMENSI (Financial, Operations, Knowledge, Risks)
     */
    public function drillDown(string $dimension): array
    {
        return match (strtolower($dimension)) {
            'financial' => DB::table('products')
                ->leftJoin('sale_items', 'products.id_produk', '=', 'sale_items.id_produk')
                ->select(
                    'products.id_produk',
                    'products.kode_sku',
                    'products.nama_produk',
                    'products.harga_beli',
                    'products.harga_jual',
                    'products.stok',
                    DB::raw('COALESCE(SUM(sale_items.kuantitas), 0) as total_terjual'),
                    DB::raw('COALESCE(SUM(sale_items.subtotal), 0) as total_pendapatan'),
                    DB::raw('ROUND(((products.harga_jual - products.harga_beli) / NULLIF(products.harga_jual, 0)) * 100, 2) as margin_persen')
                )
                ->groupBy('products.id_produk', 'products.kode_sku', 'products.nama_produk', 'products.harga_beli', 'products.harga_jual', 'products.stok')
                ->orderByDesc('total_pendapatan')
                ->get()
                ->all(),

            'operations' => [
                'tugas_tertunda' => DB::table('tasks')
                    ->leftJoin('users', 'tasks.ditugaskan_kepada', '=', 'users.id_user')
                    ->whereIn('tasks.status_task', ['Baru', 'Dikerjakan'])
                    ->select('tasks.*', 'users.nama_lengkap as pelaksana')
                    ->orderBy('tasks.tenggat_waktu')
                    ->get()
                    ->all(),
                'dokumen_menunggu' => DB::table('documents')
                    ->leftJoin('users', 'documents.id_uploader', '=', 'users.id_user')
                    ->whereIn('documents.status_dokumen', ['Draft', 'Menunggu Persetujuan'])
                    ->select('documents.*', 'users.nama_lengkap as uploader')
                    ->get()
                    ->all(),
            ],

            'knowledge' => DB::table('products')
                ->leftJoin('knowledge_articles', 'products.id_produk', '=', 'knowledge_articles.id_produk')
                ->select(
                    'products.id_produk',
                    'products.kode_sku',
                    'products.nama_produk',
                    DB::raw('COUNT(knowledge_articles.id_article) as jumlah_artikel_sop')
                )
                ->groupBy('products.id_produk', 'products.kode_sku', 'products.nama_produk')
                ->orderBy('jumlah_artikel_sop')
                ->get()
                ->all(),

            default => $this->getExecutiveRiskRadar(),
        };
    }

    /**
     * 6. ARAHAN EKSEKUTIF (Top-Down Directive -> Otomatis ke Memo & Tugas OAS)
     */
    public function issueExecutiveDirective(array $data, int $executiveUserId): array
    {
        return DB::transaction(function () use ($data, $executiveUserId) {
            $kodeArahan = 'DIR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
            $assigneeId = (int) ($data['ditugaskan_kepada'] ?? $executiveUserId);

            // 1. Terbitkan Memo Resmi di OAS
            $idMemo = DB::table('memos')->insertGetId([
                'id_pengirim' => $executiveUserId,
                'subjek' => "[ARAHAN EKSEKUTIF {$kodeArahan}] {$data['judul_arahan']}",
                'isi_pesan' => "Perspektif BSC: {$data['perspektif_bsc']}\nPrioritas: {$data['prioritas']}\n\nInstruksi Eksekutif:\n{$data['isi_arahan']}",
                'prioritas' => $data['prioritas'] === 'Normal' ? 'Normal' : 'Tinggi',
                'waktu_kirim' => now(),
            ]);

            if (Schema::hasTable('memo_recipients')) {
                DB::table('memo_recipients')->insert([
                    'id_memo' => $idMemo,
                    'id_penerima' => $assigneeId,
                    'status_baca' => 'Belum Dibaca',
                ]);
            }

            // 2. Terbitkan Tugas Tindak Lanjut di OAS
            $idTask = DB::table('tasks')->insertGetId([
                'judul_task' => "[EIS {$kodeArahan}] {$data['judul_arahan']}",
                'deskripsi' => $data['isi_arahan'],
                'ditugaskan_oleh' => $executiveUserId,
                'ditugaskan_kepada' => $assigneeId,
                'tenggat_waktu' => date('Y-m-d H:i:s', strtotime($data['target_selesai'])),
                'status_task' => 'Baru',
            ]);

            // 3. Simpan ke tabel eis_executive_directives
            $idDirective = DB::table('eis_executive_directives')->insertGetId([
                'kode_arahan' => $kodeArahan,
                'judul_arahan' => $data['judul_arahan'],
                'isi_arahan' => $data['isi_arahan'],
                'perspektif_bsc' => $data['perspektif_bsc'],
                'prioritas' => $data['prioritas'],
                'target_selesai' => date('Y-m-d H:i:s', strtotime($data['target_selesai'])),
                'status_arahan' => 'Aktif',
                'id_eksekutif' => $executiveUserId,
                'id_memo_oas' => $idMemo,
                'id_task_oas' => $idTask,
                'created_at' => now(),
            ]);

            // 4. Audit Log
            DB::table('logs')->insert([
                'id_user' => $executiveUserId,
                'aksi' => 'ISSUE_EIS_DIRECTIVE',
                'keterangan' => "Eksekutif menerbitkan arahan {$kodeArahan} ({$data['judul_arahan']}) ke OAS.",
                'waktu_log' => now(),
            ]);

            return [
                'id_directive' => $idDirective,
                'kode_arahan' => $kodeArahan,
                'id_memo_oas' => $idMemo,
                'id_task_oas' => $idTask,
            ];
        });
    }
}