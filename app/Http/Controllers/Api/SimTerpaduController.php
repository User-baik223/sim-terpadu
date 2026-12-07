<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Events\SystemDataUpdated;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SimTerpaduController extends Controller
{
    /**
     * GET /api/v1/state
     * Mengambil data lengkap TPS, OAS, KMS, serta kalkulasi KPI Eksekutif Manajer
     */
    public function getFullState(): JsonResponse
    {
        // 1. Master Data
        $roles = DB::table('roles')->get();
        $departments = DB::table('departments')->get();
        $users = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->leftJoin('departments', 'users.id_department', '=', 'departments.id_department')
            ->select(
                'users.id_user',
                'users.username',
                'users.nama_lengkap',
                'users.email',
                'users.status_aktif',
                'roles.nama_role',
                'departments.nama_dept'
            )
            ->get();

        // 2. Modul TPS
        $products = DB::table('products')
            ->leftJoin('categories', 'products.id_kategori', '=', 'categories.id_kategori')
            ->leftJoin('brands', 'products.id_brand', '=', 'brands.id_brand')
            ->select('products.*', 'categories.nama_kategori', 'brands.nama_brand')
            ->orderBy('products.id_produk', 'asc')
            ->get();

        $sales = DB::table('sales')
            ->join('users', 'sales.id_user', '=', 'users.id_user')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->leftJoin('payments', 'sales.id_sale', '=', 'payments.id_sale')
            ->select(
                'sales.*',
                'users.nama_lengkap as pelaku_transaksi',
                'roles.nama_role as peran_pelaku',
                'payments.metode_bayar',
                'payments.jumlah_bayar',
                'payments.kembalian'
            )
            ->orderByDesc('sales.tanggal_transaksi')
            ->limit(50)
            ->get();

        $saleItems = DB::table('sale_items')
            ->join('products', 'sale_items.id_produk', '=', 'products.id_produk')
            ->select('sale_items.*', 'products.nama_produk', 'products.kode_sku')
            ->get();

        // 3. Modul OAS
        $documents = DB::table('documents')
            ->join('users', 'documents.id_uploader', '=', 'users.id_user')
            ->leftJoin('departments', 'documents.id_department', '=', 'departments.id_department')
            ->select('documents.*', 'users.nama_lengkap as uploader', 'departments.nama_dept')
            ->orderByDesc('documents.tanggal_dokumen')
            ->get();

        $tasks = DB::table('tasks')
            ->join('users as u_to', 'tasks.ditugaskan_kepada', '=', 'u_to.id_user')
            ->leftJoin('products', 'tasks.id_produk', '=', 'products.id_produk')
            ->select('tasks.*', 'u_to.nama_lengkap as pelaksana', 'products.nama_produk')
            ->orderByDesc('tasks.id_task')
            ->get();

        $memos = DB::table('memos')
            ->join('users', 'memos.id_pengirim', '=', 'users.id_user')
            ->select('memos.*', 'users.nama_lengkap as pengirim')
            ->orderByDesc('memos.waktu_kirim')
            ->get();

        // 4. Modul KMS
        $articles = DB::table('knowledge_articles')
            ->join('knowledge_categories', 'knowledge_articles.id_kms_category', '=', 'knowledge_categories.id_kms_category')
            ->join('users', 'knowledge_articles.id_author', '=', 'users.id_user')
            ->leftJoin('products', 'knowledge_articles.id_produk', '=', 'products.id_produk')
            ->select(
                'knowledge_articles.*',
                'knowledge_categories.nama_kategori as kategori_kms',
                'users.nama_lengkap as penulis',
                'products.nama_produk as produk_terkait'
            )
            ->orderByDesc('knowledge_articles.updated_at')
            ->get();

        $feedbacks = DB::table('knowledge_feedbacks')
            ->join('users', 'knowledge_feedbacks.id_user', '=', 'users.id_user')
            ->select('knowledge_feedbacks.*', 'users.nama_lengkap as pemberi_ulasan')
            ->orderByDesc('knowledge_feedbacks.waktu_komentar')
            ->get();

        // 5. Kalkulasi Metrik Kinerja Perusahaan (Dasbor Manajer)
        $totalOmzet = (float) DB::table('sales')->where('status_transaksi', 'Completed')->sum('grand_total');
        $totalTransaksi = DB::table('sales')->where('status_transaksi', 'Completed')->count();
        $stokKritis = DB::table('products')->where('stok', '<=', 5)->count();
        $dokumenDisetujui = DB::table('documents')->where('status_dokumen', 'Disetujui')->count();
        $totalDokumen = DB::table('documents')->count();
        $tugasSelesai = DB::table('tasks')->where('status_task', 'Selesai')->count();
        $totalTugas = DB::table('tasks')->count();
        $artikelPublished = DB::table('knowledge_articles')->where('status_publikasi', 'Published')->count();
        $solusiTerverifikasi = DB::table('knowledge_feedbacks')->where('is_verified_solution', 1)->count();

        return response()->json([
            'status' => 'success',
            'server_time' => now()->toDateTimeString(),
            'kpi' => [
                'tps_total_omzet' => $totalOmzet,
                'tps_total_transaksi' => $totalTransaksi,
                'tps_stok_kritis' => $stokKritis,
                'oas_dokumen_disetujui' => $dokumenDisetujui,
                'oas_total_dokumen' => $totalDokumen,
                'oas_tugas_selesai' => $tugasSelesai,
                'oas_total_tugas' => $totalTugas,
                'kms_artikel_published' => $artikelPublished,
                'kms_solusi_terverifikasi' => $solusiTerverifikasi,
            ],
            'data' => [
                'roles' => $roles,
                'departments' => $departments,
                'users' => $users,
                'products' => $products,
                'sales' => $sales,
                'sale_items' => $saleItems,
                'documents' => $documents,
                'tasks' => $tasks,
                'memos' => $memos,
                'articles' => $articles,
                'feedbacks' => $feedbacks,
            ],
        ]);
    }

    /**
     * Mengirim event broadcast secara aman agar tidak menggagalkan transaksi
     * apabila server WebSocket (Reverb/Pusher) sedang tidak aktif.
     */
    private function safeBroadcast(object $event): void
    {
        try {
            broadcast($event)->toOthers();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Mengambil ID user dari body request atau header X-User-Id.
     */
    private function resolveActorId(Request $request, string $field = 'id_user'): mixed
    {
        return $request->input($field)
            ?? $request->header('X-User-Id')
            ?? $request->user()?->id_user;
    }

    /**
     * POST /api/v1/tps/checkout
     * Menyimpan transaksi baru, memotong stok produk, mencatat pembayaran,
     * menulis audit log, dan memicu otomatis tugas restock OAS jika stok <= 5
     */
    public function storeTransaction(Request $request): JsonResponse
    {
        $request->merge([
            'id_user' => $this->resolveActorId($request, 'id_user'),
        ]);

        $validated = $request->validate([
            'id_user' => 'required|integer|exists:users,id_user',
            'metode_bayar' => 'required|in:Tunai,Kartu Debit,Kartu Kredit,Qris,Transfer Bank',
            'jumlah_bayar' => 'required|numeric|min:0',
            'diskon' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.id_produk' => 'required|integer|exists:products,id_produk',
            'items.*.kuantitas' => 'required|integer|min:1',
        ]);

        try {
            $result = DB::transaction(function () use ($validated) {
                $totalBelanja = 0;
                $preparedItems = [];

                // Validasi stok dengan Row-Level Locking (lockForUpdate)
                foreach ($validated['items'] as $item) {
                    $product = DB::table('products')
                        ->where('id_produk', $item['id_produk'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product || $product->stok < $item['kuantitas']) {
                        throw new \RuntimeException("Stok tidak mencukupi untuk produk: " . ($product->nama_produk ?? 'ID ' . $item['id_produk']));
                    }

                    $subtotal = $product->harga_jual * $item['kuantitas'];
                    $totalBelanja += $subtotal;

                    $preparedItems[] = [
                        'product' => $product,
                        'kuantitas' => $item['kuantitas'],
                        'harga_satuan' => $product->harga_jual,
                        'subtotal' => $subtotal,
                    ];
                }

                $diskon = (float) ($validated['diskon'] ?? 0);
                $pajak = round(($totalBelanja - $diskon) * 0.11, 2); // PPN 11%
                $grandTotal = max(0, ($totalBelanja - $diskon) + $pajak);
                $kembalian = max(0, $validated['jumlah_bayar'] - $grandTotal);
                $noInvoice = 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

                // 1. Insert ke tabel sales
                $idSale = DB::table('sales')->insertGetId([
                    'id_user' => $validated['id_user'],
                    'no_invoice' => $noInvoice,
                    'tanggal_transaksi' => now(),
                    'total_belanja' => $totalBelanja,
                    'pajak' => $pajak,
                    'diskon' => $diskon,
                    'grand_total' => $grandTotal,
                    'status_transaksi' => 'Completed',
                ]);

                // 2. Insert ke sale_items & potong stok products
                foreach ($preparedItems as $row) {
                    DB::table('sale_items')->insert([
                        'id_sale' => $idSale,
                        'id_produk' => $row['product']->id_produk,
                        'kuantitas' => $row['kuantitas'],
                        'harga_satuan' => $row['harga_satuan'],
                        'subtotal' => $row['subtotal'],
                    ]);

                    $sisaStok = $row['product']->stok - $row['kuantitas'];
                    DB::table('products')
                        ->where('id_produk', $row['product']->id_produk)
                        ->update(['stok' => $sisaStok]);

                    // Otomatisasi TPS -> OAS: Buat task restock jika stok <= 5
                    if ($sisaStok <= 5) {
                        DB::table('tasks')->insert([
                            'judul_task' => 'Restock Otomatis: ' . $row['product']->nama_produk,
                            'deskripsi' => "Sisa stok tinggal {$sisaStok} unit setelah transaksi {$noInvoice}.",
                            'ditugaskan_oleh' => $validated['id_user'],
                            'ditugaskan_kepada' => $validated['id_user'],
                            'id_produk' => $row['product']->id_produk,
                            'tenggat_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
                            'status_task' => 'Baru',
                        ]);
                    }
                }

                // 3. Insert ke tabel payments
                DB::table('payments')->insert([
                    'id_sale' => $idSale,
                    'metode_bayar' => $validated['metode_bayar'],
                    'jumlah_bayar' => $validated['jumlah_bayar'],
                    'kembalian' => $kembalian,
                    'waktu_bayar' => now(),
                ]);

                // 4. Catat audit trail ke tabel logs
                DB::table('logs')->insert([
                    'id_user' => $validated['id_user'],
                    'aksi' => 'CHECKOUT_TPS',
                    'keterangan' => "Transaksi {$noInvoice} berhasil sebesar Rp " . number_format($grandTotal, 0, ',', '.'),
                    'waktu_log' => now(),
                ]);

                return [
                    'id_sale' => $idSale,
                    'no_invoice' => $noInvoice,
                    'grand_total' => $grandTotal,
                    'kembalian' => $kembalian,
                ];
            });

            $this->safeBroadcast(new SystemDataUpdated('TPS', "Transaksi baru {$result['no_invoice']}", $result));

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi berhasil diproses',
                'transaction' => $result,
            ], 201);

        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function restockProduct(Request $request, int $id): JsonResponse
    {
        $request->merge([
            'id_user' => $this->resolveActorId($request, 'id_user'),
        ]);

        $validated = $request->validate([
            'id_user' => 'required|integer|exists:users,id_user',
            'jumlah_tambah' => 'required|integer|min:1|max:10000',
        ]);

        try {
            $result = DB::transaction(function () use ($id, $validated) {
                $product = DB::table('products')
                    ->where('id_produk', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \RuntimeException("Produk dengan ID #{$id} tidak ditemukan.");
                }

                $stokBaru = (int) $product->stok + (int) $validated['jumlah_tambah'];

                DB::table('products')
                    ->where('id_produk', $id)
                    ->update(['stok' => $stokBaru]);

                DB::table('logs')->insert([
                    'id_user' => $validated['id_user'],
                    'aksi' => 'RESTOCK_TPS',
                    'keterangan' => "Penambahan stok {$product->nama_produk} (+{$validated['jumlah_tambah']} unit), total stok kini {$stokBaru}.",
                    'waktu_log' => now(),
                ]);

                return [
                    'id_produk' => $id,
                    'nama_produk' => $product->nama_produk,
                    'stok_sebelumnya' => (int) $product->stok,
                    'stok_sekarang' => $stokBaru,
                ];
            });

            $this->safeBroadcast(new SystemDataUpdated('TPS', "Restock {$result['nama_produk']} (+{$validated['jumlah_tambah']})", $result));

            return response()->json([
                'status' => 'success',
                'message' => "Stok {$result['nama_produk']} berhasil ditambah menjadi {$result['stok_sekarang']} unit.",
                'product' => $result,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * POST /api/v1/oas/documents
     * Menyimpan arsip dokumen OAS (termasuk laporan hasil transaksi TPS)
     */
    public function storeDocument(Request $request): JsonResponse
    {
        $request->merge([
            'id_uploader' => $this->resolveActorId($request, 'id_uploader'),
        ]);

        $validated = $request->validate([
            'judul_dokumen' => 'required|string|max:200',
            'jenis_dokumen' => 'required|in:Surat Masuk,Surat Keluar,Nota Dinas,Laporan TPS,SOP,Lainnya',
            'id_uploader' => 'required|integer|exists:users,id_user',
            'id_department' => 'nullable|integer|exists:departments,id_department',
            'id_sale' => 'nullable|integer|exists:sales,id_sale',
        ]);

        $nomorDok = 'DOK-' . now()->format('Ym') . '-' . rand(1000, 9999);

        $idDoc = DB::table('documents')->insertGetId([
            'nomor_dokumen' => $nomorDok,
            'judul_dokumen' => $validated['judul_dokumen'],
            'jenis_dokumen' => $validated['jenis_dokumen'],
            'file_path' => 'archives/' . Str::slug($validated['judul_dokumen']) . '.pdf',
            'id_uploader' => $validated['id_uploader'],
            'id_department' => $validated['id_department'] ?? null,
            'id_sale' => $validated['id_sale'] ?? null,
            'status_dokumen' => 'Menunggu Persetujuan',
            'tanggal_dokumen' => now(),
        ]);

        $this->safeBroadcast(new SystemDataUpdated('OAS', "Dokumen baru {$nomorDok} diarsipkan"));

        return response()->json([
            'status' => 'success',
            'id_document' => $idDoc,
            'nomor_dokumen' => $nomorDok,
        ], 201);
    }

    /**
     * POST /api/v1/oas/tasks
     */
    public function storeTask(Request $request): JsonResponse
    {
        $actorId = $this->resolveActorId($request, 'ditugaskan_oleh');
        $request->merge([
            'ditugaskan_oleh' => $actorId,
            'ditugaskan_kepada' => $request->input('ditugaskan_kepada') ?? $actorId,
        ]);

        $validated = $request->validate([
            'judul_task' => 'required|string|max:150',
            'deskripsi' => 'nullable|string',
            'ditugaskan_oleh' => 'required|integer|exists:users,id_user',
            'ditugaskan_kepada' => 'required|integer|exists:users,id_user',
            'id_produk' => 'nullable|integer|exists:products,id_produk',
            'tenggat_waktu' => 'required|date',
        ]);

        $idTask = DB::table('tasks')->insertGetId([
            'judul_task' => $validated['judul_task'],
            'deskripsi' => $validated['deskripsi'] ?? '',
            'ditugaskan_oleh' => $validated['ditugaskan_oleh'],
            'ditugaskan_kepada' => $validated['ditugaskan_kepada'],
            'id_produk' => $validated['id_produk'] ?? null,
            'tenggat_waktu' => Carbon::parse($validated['tenggat_waktu'])->format('Y-m-d H:i:s'),
            'status_task' => 'Baru',
        ]);

        $this->safeBroadcast(new SystemDataUpdated('OAS', "Tugas baru ditambahkan"));

        return response()->json(['status' => 'success', 'id_task' => $idTask], 201);
    }

    /**
     * POST /api/v1/kms/articles
     * Publikasi pengetahuan baru yang dapat ditautkan ke produk TPS & dokumen OAS
     */
    public function storeArticle(Request $request): JsonResponse
    {
        $categoryId = $request->input('id_kms_category');
        if (!$categoryId || !DB::table('knowledge_categories')->where('id_kms_category', $categoryId)->exists()) {
            $categoryId = DB::table('knowledge_categories')->value('id_kms_category');
            if (!$categoryId) {
                $categoryId = DB::table('knowledge_categories')->insertGetId([
                    'nama_kategori' => 'Operasional Umum',
                ]);
            }
        }

        $request->merge([
            'id_kms_category' => $categoryId,
            'id_author' => $this->resolveActorId($request, 'id_author'),
        ]);

        $validated = $request->validate([
            'id_kms_category' => 'required|integer|exists:knowledge_categories,id_kms_category',
            'id_author' => 'required|integer|exists:users,id_user',
            'id_produk' => 'nullable|integer|exists:products,id_produk',
            'id_document' => 'nullable|integer|exists:documents,id_document',
            'judul_artikel' => 'required|string|max:200',
            'ringkasan' => 'nullable|string',
            'konten_pengetahuan' => 'required|string',
            'tipe_pengetahuan' => 'required|in:Explicit,Tacit,SOP,FAQ',
        ]);

        $kodeArtikel = 'KMS-' . now()->format('Y') . '-' . rand(100, 999);

        $idArticle = DB::table('knowledge_articles')->insertGetId([
            'id_kms_category' => $validated['id_kms_category'],
            'id_author' => $validated['id_author'],
            'id_produk' => $validated['id_produk'] ?? null,
            'id_document' => $validated['id_document'] ?? null,
            'kode_artikel' => $kodeArtikel,
            'judul_artikel' => $validated['judul_artikel'],
            'ringkasan' => $validated['ringkasan'] ?? Str::limit(strip_tags($validated['konten_pengetahuan']), 120),
            'konten_pengetahuan' => $validated['konten_pengetahuan'],
            'tipe_pengetahuan' => $validated['tipe_pengetahuan'],
            'status_publikasi' => 'Published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->safeBroadcast(new SystemDataUpdated('KMS', "Artikel pengetahuan {$kodeArtikel} diterbitkan"));

        return response()->json([
            'status' => 'success',
            'id_article' => $idArticle,
            'kode_artikel' => $kodeArtikel,
        ], 201);
    }

    public function getAnggota()
    {
        $anggota = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->leftJoin('sales', 'users.id_user', '=', 'sales.id_user')
            ->select(
                'users.id_user as id_anggota',
                'users.id_user as id_pembeli',
                'users.nama_lengkap',
                'users.email',
                'roles.nama_role',
                DB::raw('COUNT(sales.id_sale) as total_transaksi'),
                DB::raw('COALESCE(SUM(sales.grand_total), 0) as total_belanja')
            )
            // Hapus komentar baris di bawah jika hanya ingin menampilkan role 'Pembeli':
            // ->where('roles.nama_role', 'Pembeli')
            ->groupBy('users.id_user', 'users.nama_lengkap', 'users.email', 'roles.nama_role')
            ->orderBy('users.id_user', 'asc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $anggota
        ]);
    }

    public function updateDocumentStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status_dokumen' => 'required|in:Disetujui,Ditolak,Menunggu Persetujuan',
        ]);

        // Pastikan hanya pengguna dengan peran Manajer yang dapat menyetujui dokumen
        $userId = $request->header('X-User-Id') ?? auth()->id();
        $user = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->where('users.id_user', $userId)
            ->select('roles.nama_role')
            ->first();

        if (!$user || !str_contains(strtolower($user->nama_role ?? ''), 'manajer')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Hanya Manajer yang dapat menyetujui atau menolak dokumen.'
            ], 403);
        }

        $pkColumn = \Illuminate\Support\Facades\Schema::hasColumn('documents', 'id_document')
            ? 'id_document'
            : 'id_dokumen';

        $updated = DB::table('documents')
            ->where($pkColumn, $id)
            ->update([
                'status_dokumen' => $validated['status_dokumen'],
            ]);

        if (!$updated) {
            return response()->json([
                'status' => 'error',
                'message' => 'Dokumen tidak ditemukan atau status tidak berubah.'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Status dokumen berhasil diubah menjadi {$validated['status_dokumen']}."
        ]);
    }

    /**
     * PATCH /api/v1/kms/feedbacks/{id}/verify
     */
    public function verifyFeedback(int $id): JsonResponse
    {
        DB::table('knowledge_feedbacks')
            ->where('id_feedback', $id)
            ->update(['is_verified_solution' => 1]);

        $this->safeBroadcast(new SystemDataUpdated('KMS', "Solusi #{$id} diverifikasi"));

        return response()->json(['status' => 'success']);
    }
}