<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DssEngineService
{
    /**
     * Menghitung peringkat prioritas restock & tindak lanjut menggunakan metode SAW
     * dengan parameter simulasi (misal: target_stok_aman, bobot_penjualan, bobot_stok).
     */
    public function evaluateRestockAlternatives(array $options = []): array
    {
        $targetStokAman = max(1, (int) ($options['target_stok_aman'] ?? 10));
        $wSales = (float) ($options['w_sales'] ?? 0.35);
        $wStockUrgency = (float) ($options['w_stock_urgency'] ?? 0.35);
        $wMargin = (float) ($options['w_margin'] ?? 0.15);
        $wKmsReadiness = (float) ($options['w_kms_readiness'] ?? 0.15);

        $totalWeight = max(0.0001, $wSales + $wStockUrgency + $wMargin + $wKmsReadiness);
        $wSales /= $totalWeight;
        $wStockUrgency /= $totalWeight;
        $wMargin /= $totalWeight;
        $wKmsReadiness /= $totalWeight;

        // Agregasi penjualan per produk dari modul TPS
        $salesByProduct = DB::table('sale_items')
            ->join('sales', 'sale_items.id_sale', '=', 'sales.id_sale')
            ->where('sales.status_transaksi', 'Completed')
            ->select('sale_items.id_produk', DB::raw('SUM(sale_items.kuantitas) as total_terjual'))
            ->groupBy('sale_items.id_produk')
            ->pluck('total_terjual', 'id_produk');

        // Hitung jumlah artikel KMS aktif per produk
        $kmsByProduct = DB::table('knowledge_articles')
            ->where('status_publikasi', 'Published')
            ->whereNotNull('id_produk')
            ->select('id_produk', DB::raw('COUNT(*) as jumlah_artikel'))
            ->groupBy('id_produk')
            ->pluck('jumlah_artikel', 'id_produk');

        $products = DB::table('products')->get();
        if ($products->isEmpty()) {
            return [];
        }

        $maxSold = max(1, (float) $salesByProduct->max());
        $maxMargin = max(1, (float) $products->map(fn ($p) => max(0, (float) $p->harga_jual - (float) $p->harga_beli))->max());

        $evaluated = [];
        foreach ($products as $p) {
            $sold = (float) ($salesByProduct[$p->id_produk] ?? 0);
            $stock = (int) $p->stok;
            $margin = max(0, (float) $p->harga_jual - (float) $p->harga_beli);
            $hasKms = ((int) ($kmsByProduct[$p->id_produk] ?? 0)) > 0 ? 1.0 : 0.4;

            // Normalisasi (0..1)
            $normSales = $sold / $maxSold;
            $stockGap = max(0, $targetStokAman - $stock);
            $normStockUrgency = min(1.0, $stockGap / max(1, $targetStokAman));
            $normMargin = $margin / $maxMargin;

            $sawScore = round(
                ($wSales * $normSales) +
                ($wStockUrgency * $normStockUrgency) +
                ($wMargin * $normMargin) +
                ($wKmsReadiness * $hasKms),
                4
            );

            $suggestedQty = max(0, ($targetStokAman * 2) - $stock);

            if ($stock <= 2 || $sawScore >= 0.75) {
                $priority = 'Kritis';
            } elseif ($stock <= 5 || $sawScore >= 0.55) {
                $priority = 'Tinggi';
            } elseif ($sawScore >= 0.35) {
                $priority = 'Sedang';
            } else {
                $priority = 'Rendah';
            }

            $recommendationText = $suggestedQty > 0
                ? "Disarankan pengadaan/restock sebanyak {$suggestedQty} unit untuk menjaga batas aman {$targetStokAman} unit."
                : "Stok berada pada level aman; pantau tren penjualan harian pada TPS.";

            $evaluated[] = [
                'id_produk' => (int) $p->id_produk,
                'kode_sku' => $p->kode_sku,
                'nama_produk' => $p->nama_produk,
                'stok_saat_ini' => $stock,
                'total_terjual' => (int) $sold,
                'margin_unit' => $margin,
                'saran_qty_restock' => $suggestedQty,
                'skor_saw' => $sawScore,
                'tingkat_prioritas' => $priority,
                'rekomendasi_tindakan' => $recommendationText,
            ];
        }

        usort($evaluated, fn ($a, $b) => $b['skor_saw'] <=> $a['skor_saw']);

        return $evaluated;
    }

    /**
     * Menyimpan snapshot rekomendasi teratas ke tabel dss_recommendations
     */
    public function persistRecommendations(array $items): void
    {
        DB::transaction(function () use ($items) {
            DB::table('dss_recommendations')
                ->where('jenis_keputusan', 'RESTOCK_PRODUK')
                ->delete();

            foreach (array_slice($items, 0, 15) as $row) {
                DB::table('dss_recommendations')->insert([
                    'jenis_keputusan' => 'RESTOCK_PRODUK',
                    'id_produk' => $row['id_produk'],
                    'id_task' => null,
                    'id_article' => null,
                    'judul_alternatif' => "{$row['nama_produk']} ({$row['kode_sku']})",
                    'skor_saw' => $row['skor_saw'],
                    'tingkat_prioritas' => $row['tingkat_prioritas'],
                    'rekomendasi_tindakan' => $row['rekomendasi_tindakan'],
                    'dihitung_pada' => now(),
                ]);
            }
        });
    }
}