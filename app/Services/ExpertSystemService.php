<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ExpertSystemService
{
    /**
     * 1. WORKING MEMORY: Mengumpulkan fakta real-time dari TPS, OAS, KMS, MIS, dan DSS
     */
    public function collectWorkingMemory(): array
    {
        // Fakta TPS
        $totalProduk = DB::table('products')->count();
        $stokKritisList = DB::table('products')->where('stok', '<=', 5)->get();
        $stokKritisCount = $stokKritisList->count();
        $totalTransaksi = DB::table('sales')->where('status_transaksi', 'Completed')->count();
        $totalOmzet = (float) DB::table('sales')->where('status_transaksi', 'Completed')->sum('grand_total');

        // Fakta OAS
        $openTasks = DB::table('tasks')->whereIn('status_task', ['Baru', 'Dikerjakan'])->count();
        $openRestockTasks = DB::table('tasks')
            ->whereIn('status_task', ['Baru', 'Dikerjakan'])
            ->where(function ($q) {
                $q->whereNotNull('id_produk')
                  ->orWhere('judul_task', 'like', '%Restock%');
            })
            ->count();
        $tugasOverdue = DB::table('tasks')
            ->whereIn('status_task', ['Baru', 'Dikerjakan'])
            ->where('tenggat_waktu', '<', now())
            ->count();
        $dokumenMenunggu = DB::table('documents')
            ->whereIn('status_dokumen', ['Draft', 'Menunggu Persetujuan'])
            ->count();

        // Fakta KMS
        $artikelPublished = DB::table('knowledge_articles')
            ->where('status_publikasi', 'Published')
            ->count();
        $produkDenganArtikel = DB::table('knowledge_articles')
            ->whereNotNull('id_produk')
            ->distinct()
            ->count('id_produk');
        $produkTanpaArtikel = max(0, $totalProduk - $produkDenganArtikel);
        $feedbackBelumVerifikasi = DB::table('knowledge_feedbacks')
            ->where('is_verified_solution', 0)
            ->count();

        // Fakta MIS (Analisis Profitabilitas & Efisiensi)
        $marginStats = DB::table('products')
            ->where('harga_jual', '>', 0)
            ->selectRaw('AVG(((harga_jual - harga_beli) / harga_jual) * 100) as avg_margin')
            ->first();
        $rataRataMarginPersen = round((float) ($marginStats->avg_margin ?? 0), 2);

        $totalTugas = DB::table('tasks')->count();
        $tugasSelesai = DB::table('tasks')->where('status_task', 'Selesai')->count();
        $rasioPenyelesaianTugas = $totalTugas > 0
            ? round(($tugasSelesai / $totalTugas) * 100, 2)
            : 100.0;

        // Fakta DSS
        $prioritasKritisCount = Schema::hasTable('dss_recommendations')
            ? DB::table('dss_recommendations')->whereIn('tingkat_prioritas', ['Kritis', 'Tinggi'])->count()
            : 0;
        $skorSawTertinggi = Schema::hasTable('dss_recommendations')
            ? (float) (DB::table('dss_recommendations')->max('skor_saw') ?? 0)
            : 0.0;

        return [
            'tps' => [
                'total_produk' => $totalProduk,
                'stok_kritis_count' => $stokKritisCount,
                'produk_kritis_nama' => $stokKritisList->pluck('nama_produk')->values()->all(),
                'total_transaksi' => $totalTransaksi,
                'total_omzet' => $totalOmzet,
            ],
            'oas' => [
                'open_tasks' => $openTasks,
                'open_restock_tasks' => $openRestockTasks,
                'tugas_overdue' => $tugasOverdue,
                'dokumen_menunggu' => $dokumenMenunggu,
            ],
            'kms' => [
                'artikel_published' => $artikelPublished,
                'produk_tanpa_artikel' => $produkTanpaArtikel,
                'feedback_belum_verifikasi' => $feedbackBelumVerifikasi,
            ],
            'mis' => [
                'rata_rata_margin_persen' => $rataRataMarginPersen,
                'rasio_penyelesaian_tugas' => $rasioPenyelesaianTugas,
            ],
            'dss' => [
                'prioritas_kritis_count' => $prioritasKritisCount,
                'skor_saw_tertinggi' => round($skorSawTertinggi, 4),
            ],
        ];
    }

    /**
     * 2. INFERENCE ENGINE: Forward Chaining + Certainty Factor (CF)
     */
    public function runForwardChaining(?string $domainFilter = null, array $customFacts = [], float $cfFaktaUser = 1.0): array
    {
        $workingMemory = $this->collectWorkingMemory();

        // Gabungkan gejala/fakta interaktif dari pengguna jika ada
        if (!empty($customFacts)) {
            $workingMemory['custom'] = $customFacts;
        }

        $flatFacts = $this->flattenFacts($workingMemory);

        $rulesQuery = DB::table('es_rules')->where('is_active', 1)->orderBy('kode_rule');
        if ($domainFilter && strtoupper($domainFilter) !== 'ALL') {
            $rulesQuery->where('domain_modul', strtoupper($domainFilter));
        }
        $rules = $rulesQuery->get();

        $triggeredDiagnoses = [];
        $untriggeredRules = [];

        foreach ($rules as $rule) {
            $conditions = json_decode($rule->kondisi_json, true) ?? [];
            $allMatched = true;
            $trace = [];

            foreach ($conditions as $cond) {
                $factKey = $cond['fact'] ?? '';
                $operator = $cond['operator'] ?? '==';
                $expected = $cond['value'] ?? null;
                $actual = $flatFacts[$factKey] ?? null;

                $matched = $this->evaluateCondition($actual, $operator, $expected);
                if (!$matched) {
                    $allMatched = false;
                }

                $trace[] = [
                    'fakta' => $factKey,
                    'nilai_aktual' => $actual,
                    'operator' => $operator,
                    'ambang_pakar' => $expected,
                    'status' => $matched ? 'TERPENUHI' : 'TIDAK TERPENUHI',
                ];
            }

            if ($allMatched && count($conditions) > 0) {
                $cfPakar = (float) $rule->cf_pakar;
                $cfHasil = round($cfPakar * max(0.1, min(1.0, $cfFaktaUser)), 3);

                $triggeredDiagnoses[] = [
                    'id_rule' => $rule->id_rule,
                    'kode_rule' => $rule->kode_rule,
                    'nama_rule' => $rule->nama_rule,
                    'domain_modul' => $rule->domain_modul,
                    'hipotesis' => $rule->hipotesis,
                    'rekomendasi_aksi' => $rule->rekomendasi_aksi,
                    'aksi_otomatis_tipe' => $rule->aksi_otomatis_tipe,
                    'cf_pakar' => $cfPakar,
                    'cf_hasil' => $cfHasil,
                    'persentase_keyakinan' => round($cfHasil * 100, 1),
                    'jejak_penalaran' => $trace,
                ];
            } else {
                $untriggeredRules[] = $rule->kode_rule;
            }
        }

        usort($triggeredDiagnoses, fn ($a, $b) => $b['cf_hasil'] <=> $a['cf_hasil']);

        return [
            'working_memory' => $workingMemory,
            'diagnoses' => $triggeredDiagnoses,
            'total_aturan_dievaluasi' => $rules->count(),
            'total_diagnosis_terpicu' => count($triggeredDiagnoses),
            'cf_tertinggi' => $triggeredDiagnoses[0]['cf_hasil'] ?? 0.0,
        ];
    }

    /**
     * 3. ACTION EXECUTOR: Mengeksekusi hasil diagnosis ES ke OAS, KMS, dan Logs
     */
    public function executePrescription(int $idRule, int $actorUserId, ?int $assigneeUserId = null): array
    {
        $rule = DB::table('es_rules')->where('id_rule', $idRule)->first();
        if (!$rule) {
            throw new \RuntimeException("Aturan pakar ID #{$idRule} tidak ditemukan.");
        }

        $targetUserId = $assigneeUserId ?: $actorUserId;
        $executedArtifacts = [];

        return DB::transaction(function () use ($rule, $actorUserId, $targetUserId, &$executedArtifacts) {
            if ($rule->aksi_otomatis_tipe === 'CREATE_OAS_TASK') {
                $criticalProduct = DB::table('products')->where('stok', '<=', 5)->orderBy('stok')->first();

                $idTask = DB::table('tasks')->insertGetId([
                    'judul_task' => "[ES-{$rule->kode_rule}] {$rule->nama_rule}",
                    'deskripsi' => "Diagnosis Pakar: {$rule->hipotesis}\nTindakan: {$rule->rekomendasi_aksi}",
                    'ditugaskan_oleh' => $actorUserId,
                    'ditugaskan_kepada' => $targetUserId,
                    'id_produk' => $criticalProduct?->id_produk,
                    'tenggat_waktu' => now()->addDay()->format('Y-m-d H:i:s'),
                    'status_task' => 'Baru',
                ]);

                $executedArtifacts['oas_task_id'] = $idTask;
            } elseif ($rule->aksi_otomatis_tipe === 'CREATE_KMS_DRAFT') {
                $categoryId = DB::table('knowledge_categories')->value('id_kms_category');
                if (!$categoryId) {
                    $categoryId = DB::table('knowledge_categories')->insertGetId([
                        'nama_kategori' => 'SOP & Panduan Operasional',
                    ]);
                }

                $unlinkedProduct = DB::table('products')
                    ->whereNotIn('id_produk', function ($q) {
                        $q->select('id_produk')->from('knowledge_articles')->whereNotNull('id_produk');
                    })
                    ->first();

                $kodeArtikel = 'KMS-ES-' . rand(100, 999);
                $judul = $unlinkedProduct
                    ? "SOP Penanganan & Spesifikasi: {$unlinkedProduct->nama_produk}"
                    : "SOP Standar Operasional ({$rule->kode_rule})";

                $idArticle = DB::table('knowledge_articles')->insertGetId([
                    'id_kms_category' => $categoryId,
                    'id_author' => $actorUserId,
                    'id_produk' => $unlinkedProduct?->id_produk,
                    'kode_artikel' => $kodeArtikel,
                    'judul_artikel' => $judul,
                    'ringkasan' => "Draf SOP otomatis hasil inferensi Expert System ({$rule->kode_rule}).",
                    'konten_pengetahuan' => "Diagnosis: {$rule->hipotesis}\n\nLangkah Standar:\n1. {$rule->rekomendasi_aksi}\n2. Verifikasi kelengkapan stok & transaksi di modul TPS.",
                    'tipe_pengetahuan' => 'SOP',
                    'status_publikasi' => 'Draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $executedArtifacts['kms_article_id'] = $idArticle;
                $executedArtifacts['kode_artikel'] = $kodeArtikel;
            } else {
                $idMemo = DB::table('memos')->insertGetId([
                    'id_pengirim' => $actorUserId,
                    'subjek' => "[Peringatan Pakar {$rule->kode_rule}] {$rule->nama_rule}",
                    'isi_pesan' => "Hipotesis: {$rule->hipotesis}\nRekomendasi Tindakan: {$rule->rekomendasi_aksi}",
                    'prioritas' => 'Tinggi',
                    'waktu_kirim' => now(),
                ]);

                if (Schema::hasTable('memo_recipients')) {
                    DB::table('memo_recipients')->insert([
                        'id_memo' => $idMemo,
                        'id_penerima' => $targetUserId,
                        'status_baca' => 'Belum Dibaca',
                    ]);
                }

                $executedArtifacts['oas_memo_id'] = $idMemo;
            }

            // Catat jejak audit ke tabel logs
            DB::table('logs')->insert([
                'id_user' => $actorUserId,
                'aksi' => 'EXECUTE_EXPERT_SYSTEM',
                'keterangan' => "Eksekusi aturan pakar {$rule->kode_rule} ({$rule->nama_rule}) ke modul {$rule->aksi_otomatis_tipe}.",
                'waktu_log' => now(),
            ]);

            return [
                'rule' => $rule->kode_rule,
                'aksi' => $rule->aksi_otomatis_tipe,
                'artifacts' => $executedArtifacts,
            ];
        });
    }

    private function flattenFacts(array $array, string $prefix = ''): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $newKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
            if (is_array($value) && !array_is_list($value)) {
                $result += $this->flattenFacts($value, $newKey);
            } else {
                $result[$newKey] = $value;
            }
        }
        return $result;
    }

    private function evaluateCondition(mixed $actual, string $operator, mixed $expected): bool
    {
        if ($actual === null) {
            return false;
        }

        return match ($operator) {
            '>'  => $actual > $expected,
            '>=' => $actual >= $expected,
            '<'  => $actual < $expected,
            '<=' => $actual <= $expected,
            '!=' => $actual != $expected,
            default => $actual == $expected,
        };
    }
}