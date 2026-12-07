<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>SIM-TERPADU Live — TPS, OAS, KMS, DSS, ES &amp; EIS (Laravel)</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    window.LARAVEL_CONFIG = {
      apiBase: "{{ url('/api/v1') }}",
      csrfToken: "{{ csrf_token() }}",
      appUrl: "{{ url('/') }}",
      authUser: @json($authUser ?? ['id_user' => 1, 'nama_lengkap' => 'Manajer', 'nama_role' => 'Manajer'])
    };
  </script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
    body {
      font-family: 'Inter', sans-serif;
    }
    .custom-scrollbar::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 9999px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
      background: transparent;
    }
    @media print {
      .no-print {
        display: none !important;
      }
      body {
        background: #ffffff !important;
      }
    }
  </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased selection:bg-indigo-600 selection:text-white">
  <div id="app" class="min-h-screen flex flex-col">
    <!-- Top Navbar -->
    <header class="no-print sticky top-0 z-30 bg-slate-900 text-white border-b border-slate-800 shadow-sm">
      <div class="max-w-[1440px] mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center shrink-0 shadow">
            <i data-lucide="layers" class="w-5 h-5 text-white"></i>
          </div>
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-extrabold tracking-tight text-sm sm:text-base truncate">SIM-TERPADU</span>
              <span class="hidden md:inline-flex items-center px-2 py-0.5 text-[10px] font-semibold rounded-full bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                TPS &bull; OAS &bull; KMS &bull; DSS &bull; ES &bull; EIS
              </span>
            </div>
            <p class="text-[11px] text-slate-400 truncate">Laravel Live Sync &bull; <code class="text-slate-300">db_tps_oas_kms</code></p>
          </div>
        </div>

        <!-- Live Sync Status & Controls -->
        <div class="flex items-center gap-2 sm:gap-3">
          <div id="syncBadge" class="flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
            <span id="syncDot" class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span id="syncStatusText">Live Polling (10s)</span>
          </div>

          <button type="button" onclick="forceSyncNow()" title="Sinkronkan sekarang"
            class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 transition">
            <i id="refreshIcon" data-lucide="refresh-cw" class="w-4 h-4"></i>
          </button>

          <button type="button" onclick="togglePolling()" id="btnTogglePoll" title="Jeda/Lanjutkan Live Polling"
            class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 transition">
            <i id="pollIcon" data-lucide="pause" class="w-3.5 h-3.5"></i>
            <span id="pollLabel">Jeda</span>
          </button>

          <!-- Active Logged-In User & Logout -->
          <div class="flex items-center gap-2 bg-slate-800 px-3 py-1.5 rounded-xl border border-slate-700">
            <i data-lucide="user-check" class="w-4 h-4 text-indigo-400 shrink-0"></i>
            <div class="text-left leading-tight">
              <div class="text-xs font-bold text-white">{{ $authUser['nama_lengkap'] ?? 'Pengguna' }}</div>
              <div class="text-[10px] text-indigo-300">{{ $authUser['nama_role'] ?? 'Staf' }} (#{{ $authUser['id_user'] ?? 1 }})</div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="ml-1">
              @csrf
              <button type="submit" title="Logout"
                class="px-2 py-1 rounded-lg bg-rose-600/90 hover:bg-rose-600 text-[11px] font-bold text-white transition">
                Logout
              </button>
            </form>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Layout -->
    <div class="flex-1 max-w-[1440px] w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
      <!-- Sidebar Navigation -->
      <aside class="no-print lg:col-span-3 xl:col-span-2 space-y-4">
        <nav class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-2.5 space-y-1">
          <button type="button" data-tab="manager" onclick="switchTab('manager')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold text-left transition bg-indigo-600 text-white shadow-sm">
            <i data-lucide="bar-chart-3" class="w-4 h-4 shrink-0"></i>
            <span>Kinerja Manajer</span>
          </button>
          <button type="button" data-tab="tps" onclick="switchTab('tps')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="shopping-cart" class="w-4 h-4 shrink-0"></i>
            <span>POS &amp; Transaksi (TPS)</span>
          </button>
          <button type="button" data-tab="oas" onclick="switchTab('oas')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="folder-kanban" class="w-4 h-4 shrink-0"></i>
            <span>Arsip &amp; Tugas (OAS)</span>
          </button>
          <button type="button" data-tab="kms" onclick="switchTab('kms')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="book-open" class="w-4 h-4 shrink-0"></i>
            <span>Pengetahuan (KMS)</span>
          </button>
          <button type="button" data-tab="dss" onclick="switchTab('dss')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="compass" class="w-4 h-4 shrink-0"></i>
            <span>Keputusan (DSS)</span>
          </button>
          <button type="button" data-tab="es" onclick="switchTab('es')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="cpu" class="w-4 h-4 shrink-0"></i>
            <span>Sistem Pakar (ES)</span>
          </button>
          <button type="button" data-tab="eis" onclick="switchTab('eis')"
            class="nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100">
            <i data-lucide="presentation" class="w-4 h-4 shrink-0"></i>
            <span>Eksekutif (EIS)</span>
          </button>
        </nav>

        <!-- Live Sync Card -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-2.5 text-xs">
          <div class="flex items-center justify-between">
            <span class="font-bold text-slate-700">Status Sinkronisasi</span>
            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold text-[10px]">API v1</span>
          </div>
          <p class="text-[11px] text-slate-500 leading-relaxed">
            Terhubung langsung ke endpoint <code class="text-slate-700">/api/v1/state</code> dan mutasi database MySQL.
          </p>
          <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px]">
            <span class="text-slate-400">Update terakhir:</span>
            <span id="lastSyncedTime" class="font-mono font-semibold text-slate-700">-</span>
          </div>
        </div>
      </aside>

      <!-- Main Workspace -->
      <main class="lg:col-span-9 xl:col-span-10 space-y-6 min-w-0">
        <!-- Toast Banner -->
        <div id="toastBanner" class="hidden rounded-xl px-4 py-3 text-xs font-semibold border shadow-sm flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <i id="toastIcon" data-lucide="info" class="w-4 h-4 shrink-0"></i>
            <span id="toastMessage"></span>
          </div>
          <button type="button" onclick="hideToast()" class="opacity-70 hover:opacity-100">
            <i data-lucide="x" class="w-4 h-4"></i>
          </button>
        </div>

        <!-- TAB 1: KINERJA MANAJER -->
        <section id="tab-manager" class="tab-panel space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h1 class="text-xl font-extrabold text-slate-900">Dasbor Kinerja Perusahaan (Manajer)</h1>
              <p class="text-xs text-slate-500">Ringkasan metrik operasional transaksi (TPS), administrasi (OAS), dan basis pengetahuan (KMS) secara real-time.</p>
            </div>
            <button type="button" onclick="window.print()" class="no-print self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm">
              <i data-lucide="printer" class="w-4 h-4"></i>
              <span>Cetak Ringkasan</span>
            </button>
          </div>

          <!-- KPI Cards -->
          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Omzet (TPS)</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                  <i data-lucide="wallet" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="kpiOmzet" class="mt-3 text-2xl font-extrabold text-slate-900">Rp 0</p>
              <p id="kpiTransaksiCount" class="mt-1 text-[11px] text-slate-500">0 transaksi selesai</p>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Stok Kritis (&le; 5)</span>
                <span class="p-2 rounded-xl bg-amber-50 text-amber-600">
                  <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="kpiStokKritis" class="mt-3 text-2xl font-extrabold text-slate-900">0</p>
              <p class="mt-1 text-[11px] text-slate-500">Produk memicu tugas restock OAS</p>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Progres OAS</span>
                <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                  <i data-lucide="file-check-2" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="kpiOasSummary" class="mt-3 text-2xl font-extrabold text-slate-900">0 / 0</p>
              <p id="kpiTaskSummary" class="mt-1 text-[11px] text-slate-500">Tugas selesai: 0 / 0</p>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Pengetahuan KMS</span>
                <span class="p-2 rounded-xl bg-purple-50 text-purple-600">
                  <i data-lucide="sparkles" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="kpiKmsPublished" class="mt-3 text-2xl font-extrabold text-slate-900">0</p>
              <p id="kpiKmsVerified" class="mt-1 text-[11px] text-slate-500">0 solusi terverifikasi</p>
            </div>
          </div>

          <!-- Manager Analytics Breakdown -->
          <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
              <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Transaksi Terbaru (Pembeli &amp; Admin/Kasir)</h2>
                <span class="text-[11px] text-slate-400">Live TPS</span>
              </div>
              <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                      <th class="py-2 pr-3 font-semibold">Invoice</th>
                      <th class="py-2 px-3 font-semibold">Pelaku / Peran</th>
                      <th class="py-2 px-3 font-semibold">Metode</th>
                      <th class="py-2 pl-3 font-semibold text-right">Grand Total</th>
                    </tr>
                  </thead>
                  <tbody id="managerSalesBody" class="divide-y divide-slate-100">
                    <tr><td colspan="4" class="py-4 text-center text-slate-400">Memuat data...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
              <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Antrean Tugas &amp; Dokumen OAS</h2>
                <span class="text-[11px] text-slate-400">Live OAS</span>
              </div>
              <div id="managerTasksList" class="space-y-2.5 text-xs">
                <p class="text-slate-400 py-4 text-center">Memuat tugas...</p>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 2: TPS (POS & TRANSAKSI) -->
        <section id="tab-tps" class="tab-panel hidden space-y-6">
          <div>
            <h1 class="text-xl font-extrabold text-slate-900">Transaction Processing System (TPS)</h1>
            <p class="text-xs text-slate-500">Proses transaksi kasir/pembeli dengan pengurangan stok atomik dan pemantauan riwayat transaksi.</p>
          </div>

          <div id="lowStockAlertContainer"></div>

          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Product Catalog -->
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
              <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-800">Katalog Produk</h2>
                <input type="text" id="productSearchInput" oninput="renderProducts()" placeholder="Cari produk atau SKU..."
                  class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500 w-48 sm:w-60" />
              </div>
              <div id="productCatalogGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-[520px] overflow-y-auto custom-scrollbar pr-1">
                <p class="text-xs text-slate-400 col-span-2 py-6 text-center">Memuat katalog produk...</p>
              </div>
            </div>

            <!-- Cart & Checkout -->
            <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4 flex flex-col justify-between">
              <div class="space-y-3">
                <div class="flex items-center justify-between">
                  <h2 class="text-sm font-bold text-slate-800">Keranjang Transaksi</h2>
                  <button type="button" onclick="clearCart()" class="text-xs font-semibold text-rose-600 hover:underline">Kosongkan</button>
                </div>
                <div id="cartItemsList" class="divide-y divide-slate-100 max-h-60 overflow-y-auto custom-scrollbar text-xs">
                  <p class="text-slate-400 py-6 text-center">Keranjang masih kosong.</p>
                </div>
              </div>

              <form id="checkoutForm" onsubmit="handleCheckoutSubmit(event)" class="pt-4 border-t border-slate-200 space-y-3 text-xs">
                <div class="flex justify-between text-slate-600">
                  <span>Subtotal</span>
                  <span id="cartSubtotalText" class="font-semibold">Rp 0</span>
                </div>
                <div class="flex items-center justify-between gap-2 text-slate-600">
                  <label for="checkoutDiscountInput">Diskon (Rp)</label>
                  <input type="number" id="checkoutDiscountInput" min="0" step="100" value="0" oninput="updateCartSummary()"
                    class="w-32 px-2.5 py-1 rounded-lg border border-slate-200 text-right font-semibold" />
                </div>
                <div class="flex justify-between text-slate-600">
                  <span>PPN (11%)</span>
                  <span id="cartTaxText" class="font-semibold">Rp 0</span>
                </div>
                <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-2 border-t border-slate-100">
                  <span>Grand Total</span>
                  <span id="cartGrandTotalText">Rp 0</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                  <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Metode Bayar</label>
                    <select id="paymentMethodSelect" class="w-full px-2.5 py-2 rounded-xl border border-slate-200 bg-white font-medium">
                      <option value="Tunai">Tunai</option>
                      <option value="Qris">Qris</option>
                      <option value="Transfer Bank">Transfer Bank</option>
                      <option value="Kartu Debit">Kartu Debit</option>
                      <option value="Kartu Kredit">Kartu Kredit</option>
                    </select>
                  </div>
                  <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Jumlah Bayar (Rp)</label>
                    <input type="number" id="paymentAmountInput" min="0" step="100" required oninput="updateCartSummary()"
                      class="w-full px-2.5 py-2 rounded-xl border border-slate-200 font-semibold" />
                  </div>
                </div>

                <div class="flex justify-between text-xs font-semibold text-emerald-700 bg-emerald-50 px-3 py-2 rounded-xl">
                  <span>Kembalian</span>
                  <span id="cartChangeText">Rp 0</span>
                </div>

                <button type="submit" id="btnSubmitCheckout"
                  class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow transition flex items-center justify-center gap-2">
                  <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                  <span>Proses Transaksi Sekarang</span>
                </button>
              </form>
            </div>
          </div>

          <!-- Full Sales History -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <h2 class="text-sm font-bold text-slate-800">Riwayat Seluruh Transaksi TPS</h2>
            <div class="overflow-x-auto custom-scrollbar">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 text-slate-500">
                    <th class="py-2.5 pr-3 font-semibold">No. Invoice</th>
                    <th class="py-2.5 px-3 font-semibold">Waktu</th>
                    <th class="py-2.5 px-3 font-semibold">Pengguna</th>
                    <th class="py-2.5 px-3 font-semibold">Pembayaran</th>
                    <th class="py-2.5 px-3 font-semibold text-right">Grand Total</th>
                    <th class="py-2.5 pl-3 font-semibold text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody id="fullSalesTableBody" class="divide-y divide-slate-100">
                  <tr><td colspan="6" class="py-4 text-center text-slate-400">Memuat riwayat transaksi...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- TAB 3: OAS (ARSIP & TUGAS) -->
        <section id="tab-oas" class="tab-panel hidden space-y-6">
          <div>
            <h1 class="text-xl font-extrabold text-slate-900">Office Automation System (OAS)</h1>
            <p class="text-xs text-slate-500">Pengarsipan dokumen resmi (termasuk laporan transaksi TPS) dan pengelolaan penugasan operasional.</p>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Form Arsip Dokumen -->
            <form onsubmit="handleCreateDocument(event)" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3 text-xs">
              <h2 class="text-sm font-bold text-slate-800">Arsipkan Dokumen Baru</h2>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Judul Dokumen</label>
                <input type="text" id="docTitleInput" required placeholder="Contoh: Rekap Penjualan Harian TPS"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Jenis Dokumen</label>
                  <select id="docTypeSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="Laporan TPS">Laporan TPS</option>
                    <option value="Nota Dinas">Nota Dinas</option>
                    <option value="Surat Masuk">Surat Masuk</option>
                    <option value="Surat Keluar">Surat Keluar</option>
                    <option value="SOP">SOP</option>
                    <option value="Lainnya">Lainnya</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Tautkan Transaksi (Opsional)</label>
                  <select id="docSaleSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="">-- Tidak terkait invoice --</option>
                  </select>
                </div>
              </div>
              <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                Simpan ke Arsip OAS
              </button>
            </form>

            <!-- Form Buat Tugas -->
            <form onsubmit="handleCreateTask(event)" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3 text-xs">
              <h2 class="text-sm font-bold text-slate-800">Buat Tugas Operasional</h2>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Judul Tugas</label>
                <input type="text" id="taskTitleInput" required placeholder="Contoh: Restock Barang &amp; Audit Rak"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Ditugaskan Kepada</label>
                  <select id="taskAssigneeSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Tenggat Waktu</label>
                  <input type="datetime-local" id="taskDeadlineInput" required
                    class="w-full px-3 py-2 rounded-xl border border-slate-200" />
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Deskripsi</label>
                <textarea id="taskDescInput" rows="2" placeholder="Instruksi pelaksanaan tugas..."
                  class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
              </div>
              <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold">
                Kirim Penugasan
              </button>
            </form>
          </div>

          <!-- Documents Table -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <h2 class="text-sm font-bold text-slate-800">Daftar Dokumen Terarsip</h2>
            <div class="overflow-x-auto custom-scrollbar">
              <table class="w-full text-left border-collapse text-xs">
                <thead>
                  <tr class="border-b border-slate-200 text-slate-500">
                    <th class="py-2 pr-3 font-semibold">Nomor</th>
                    <th class="py-2 px-3 font-semibold">Judul Dokumen</th>
                    <th class="py-2 px-3 font-semibold">Jenis</th>
                    <th class="py-2 px-3 font-semibold">Uploader</th>
                    <th class="py-2 pl-3 font-semibold">Status</th>
                    <th class="py-2 pl-3 font-semibold text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody id="oasDocumentsBody" class="divide-y divide-slate-100">
                  <tr><td colspan="5" class="py-4 text-center text-slate-400">Memuat dokumen...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- TAB 4: KMS (KNOWLEDGE MANAGEMENT SYSTEM) -->
        <section id="tab-kms" class="tab-panel hidden space-y-6">
          <div>
            <h1 class="text-xl font-extrabold text-slate-900">Knowledge Management System (KMS)</h1>
            <p class="text-xs text-slate-500">Repositori SOP, panduan produk TPS, dan verifikasi solusi lapangan.</p>
          </div>

          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Publish Article Form -->
            <form onsubmit="handleCreateArticle(event)" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3 text-xs">
              <h2 class="text-sm font-bold text-slate-800">Publikasikan Artikel Pengetahuan</h2>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Judul Artikel</label>
                <input type="text" id="kmsTitleInput" required placeholder="Contoh: SOP Penanganan Retur &amp; Pembayaran QRIS"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Tipe Pengetahuan</label>
                  <select id="kmsTypeSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="SOP">SOP</option>
                    <option value="Explicit">Explicit</option>
                    <option value="Tacit">Tacit</option>
                    <option value="FAQ">FAQ</option>
                  </select>
                </div>
                <div>
                  <label class="block font-semibold text-slate-600 mb-1">Terkait Produk (TPS)</label>
                  <select id="kmsProductSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="">-- Umum / Non-Produk --</option>
                  </select>
                </div>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Isi Pengetahuan</label>
                <textarea id="kmsContentInput" rows="4" required placeholder="Tuliskan langkah kerja, solusi kendala, atau panduan teknis..."
                  class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
              </div>
              <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                Terbitkan ke KMS
              </button>
            </form>

            <!-- Articles & Feedbacks -->
            <div class="lg:col-span-7 space-y-6">
              <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-800">Artikel Pengetahuan Aktif</h2>
                <div id="kmsArticlesList" class="space-y-3 text-xs max-h-80 overflow-y-auto custom-scrollbar pr-1">
                  <p class="text-slate-400 py-4 text-center">Memuat artikel KMS...</p>
                </div>
              </div>

              <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-800">Umpan Balik &amp; Validasi Solusi</h2>
                <div id="kmsFeedbacksList" class="space-y-2.5 text-xs">
                  <p class="text-slate-400 py-4 text-center">Memuat umpan balik...</p>
                </div>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 5: DSS (DECISION SUPPORT SYSTEM) -->
        <section id="tab-dss" class="tab-panel hidden space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h1 class="text-xl font-extrabold text-slate-900">Decision Support System (DSS)</h1>
              <p class="text-xs text-slate-500">Analisis skoring prioritas SAW, simulasi skenario stok/bobot, dan eksekusi keputusan menjadi tugas OAS.</p>
            </div>
            <button type="button" onclick="syncDssFromLaravel()"
              class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm">
              <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
              <span>Hitung Ulang DSS</span>
            </button>
          </div>

          <!-- DSS Health Strip -->
          <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <span class="text-[11px] font-semibold text-slate-500">Prioritas Restock Kritis/Tinggi</span>
              <p id="dssCriticalCount" class="mt-1.5 text-xl font-extrabold text-rose-600">0</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <span class="text-[11px] font-semibold text-slate-500">Tugas OAS Terbuka</span>
              <p id="dssOpenTasks" class="mt-1.5 text-xl font-extrabold text-slate-900">0</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <span class="text-[11px] font-semibold text-slate-500">Dokumen Menunggu Persetujuan</span>
              <p id="dssPendingDocs" class="mt-1.5 text-xl font-extrabold text-amber-600">0</p>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <span class="text-[11px] font-semibold text-slate-500">Umpan Balik KMS Belum Diverifikasi</span>
              <p id="dssUnverifiedFeedback" class="mt-1.5 text-xl font-extrabold text-indigo-700">0</p>
            </div>
          </div>

          <!-- Simulation Form -->
          <form onsubmit="handleDssSimulate(event)" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-800">Simulasi Skenario Bobot &amp; Batas Stok Aman (SAW)</h2>
              <span class="text-[11px] text-slate-400">POST /api/v1/dss/simulate</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Target Stok Aman</label>
                <input type="number" id="dssTargetStockInput" min="1" max="500" value="10"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Bobot Penjualan</label>
                <input type="number" id="dssWeightSalesInput" min="0" max="1" step="0.05" value="0.35"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Bobot Urgensi Stok</label>
                <input type="number" id="dssWeightStockInput" min="0" max="1" step="0.05" value="0.35"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Bobot Margin</label>
                <input type="number" id="dssWeightMarginInput" min="0" max="1" step="0.05" value="0.15"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Bobot Kesiapan KMS</label>
                <input type="number" id="dssWeightKmsInput" min="0" max="1" step="0.05" value="0.15"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
            </div>
            <div class="flex items-center justify-between pt-1">
              <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                <input type="checkbox" id="dssPersistCheckbox" checked class="rounded border-slate-300" />
                <span>Simpan snapshot rekomendasi ke <code class="text-slate-800">dss_recommendations</code></span>
              </label>
              <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">
                Jalankan Simulasi
              </button>
            </div>
          </form>

          <!-- Recommendations & Decision History -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Peringkat Rekomendasi Prioritas Restock</h2>
              <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                      <th class="py-2 pr-3 font-semibold">Produk</th>
                      <th class="py-2 px-2 font-semibold text-right">Stok</th>
                      <th class="py-2 px-2 font-semibold text-right">Skor SAW</th>
                      <th class="py-2 px-2 font-semibold">Prioritas</th>
                      <th class="py-2 pl-2 font-semibold text-right">Eksekusi</th>
                    </tr>
                  </thead>
                  <tbody id="dssAlternativesBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="py-4 text-center text-slate-400">Memuat rekomendasi DSS...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Riwayat Keputusan Manajer</h2>
              <div id="dssDecisionsList" class="space-y-2.5 text-xs max-h-96 overflow-y-auto custom-scrollbar pr-1">
                <p class="text-slate-400 py-4 text-center">Belum ada keputusan tercatat.</p>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 6: ES (EXPERT SYSTEM) -->
        <section id="tab-es" class="tab-panel hidden space-y-6">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <h1 class="text-xl font-extrabold text-slate-900">Expert System (ES) — Inferensi Pakar Terpadu</h1>
              <p class="text-xs text-slate-500">Mesin inferensi Forward Chaining &amp; Certainty Factor (CF) berbasis fakta real-time dari TPS, OAS, KMS, MIS, dan DSS.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <button type="button" onclick="toggleEsRuleForm()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm">
                <i data-lucide="plus-circle" class="w-4 h-4 text-indigo-600"></i>
                <span>Aturan Pakar Baru</span>
              </button>
              <button type="button" onclick="syncEsFromLaravel()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-sm">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                <span>Muat Ulang ES</span>
              </button>
            </div>
          </div>

          <!-- Working Memory Lintas Modul (5 Kartu) -->
          <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3">
            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-indigo-600 uppercase">Fakta TPS</span>
                <i data-lucide="shopping-bag" class="w-4 h-4 text-indigo-500"></i>
              </div>
              <p id="esWmTpsKritis" class="mt-2 text-lg font-extrabold text-rose-600">0 Kritis</p>
              <p id="esWmTpsSub" class="mt-0.5 text-[11px] text-slate-500">0 produk &bull; 0 transaksi</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-amber-600 uppercase">Fakta OAS</span>
                <i data-lucide="clipboard-list" class="w-4 h-4 text-amber-500"></i>
              </div>
              <p id="esWmOasOverdue" class="mt-2 text-lg font-extrabold text-slate-900">0 Overdue</p>
              <p id="esWmOasSub" class="mt-0.5 text-[11px] text-slate-500">0 dokumen menunggu</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-purple-600 uppercase">Fakta KMS</span>
                <i data-lucide="book-marked" class="w-4 h-4 text-purple-500"></i>
              </div>
              <p id="esWmKmsMissing" class="mt-2 text-lg font-extrabold text-slate-900">0 Tanpa SOP</p>
              <p id="esWmKmsSub" class="mt-0.5 text-[11px] text-slate-500">0 ulasan belum verifikasi</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-emerald-600 uppercase">Fakta MIS</span>
                <i data-lucide="trending-up" class="w-4 h-4 text-emerald-500"></i>
              </div>
              <p id="esWmMisMargin" class="mt-2 text-lg font-extrabold text-emerald-700">0%</p>
              <p id="esWmMisSub" class="mt-0.5 text-[11px] text-slate-500">Efisiensi tugas: 0%</p>
            </div>

            <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm col-span-2 sm:col-span-1">
              <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-sky-600 uppercase">Fakta DSS</span>
                <i data-lucide="compass" class="w-4 h-4 text-sky-500"></i>
              </div>
              <p id="esWmDssCrit" class="mt-2 text-lg font-extrabold text-slate-900">0 Prioritas</p>
              <p id="esWmDssSub" class="mt-0.5 text-[11px] text-slate-500">SAW Maks: 0.0000</p>
            </div>
          </div>

          <!-- Panel Konsultasi / Pemindaian Pakar -->
          <form onsubmit="handleEsDiagnose(event)" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h2 class="text-sm font-bold text-slate-800">Konsultasi &amp; Mesin Inferensi (Forward Chaining)</h2>
              <span id="esSummaryBadge" class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[11px]">
                0 Diagnosis Terpicu &bull; CF Maks: 0%
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Domain Modul Analisis</label>
                <select id="esDomainSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-medium">
                  <option value="ALL">Semua Modul (Terpadu)</option>
                  <option value="TPS">TPS (Transaksi &amp; Stok)</option>
                  <option value="OAS">OAS (Arsip &amp; Tugas)</option>
                  <option value="KMS">KMS (Pengetahuan &amp; SOP)</option>
                  <option value="MIS">MIS (Margin &amp; Kinerja)</option>
                  <option value="DSS">DSS (Skoring Prioritas)</option>
                  <option value="TERPADU">TERPADU (Lintas Modul)</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Tingkat Keyakinan Bukti (CF User)</label>
                <select id="esCfUserSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-medium">
                  <option value="1.0">1.0 — Pasti / Data Sistem (100%)</option>
                  <option value="0.8">0.8 — Sangat Yakin (80%)</option>
                  <option value="0.6">0.6 — Cukup Yakin (60%)</option>
                  <option value="0.4">0.4 — Kurang Yakin (40%)</option>
                </select>
              </div>
              <div class="flex items-center h-9">
                <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                  <input type="checkbox" id="esSaveHistoryCheckbox" checked class="rounded border-slate-300" />
                  <span>Simpan ke <code class="text-slate-800">es_consultations</code></span>
                </label>
              </div>
              <div>
                <button type="submit"
                  class="w-full py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-sm transition flex items-center justify-center gap-1.5">
                  <i data-lucide="zap" class="w-4 h-4"></i>
                  <span>Jalankan Diagnosis Pakar</span>
                </button>
              </div>
            </div>
          </form>

          <!-- Form Tambah Aturan Pakar Baru (Collapsible) -->
          <form id="newEsRuleFormPanel" onsubmit="handleCreateEsRule(event)"
            class="hidden bg-white rounded-2xl border border-indigo-200 shadow-sm p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-indigo-900">Tambah Aturan Baru ke Basis Pengetahuan Pakar (Knowledge Base)</h2>
              <button type="button" onclick="toggleEsRuleForm()" class="text-slate-400 hover:text-slate-600 font-semibold">Tutup</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Kode Rule *</label>
                <input type="text" id="esNewRuleCode" required placeholder="Contoh: R07"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono uppercase" />
              </div>
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 mb-1">Nama Aturan Pakar *</label>
                <input type="text" id="esNewRuleName" required placeholder="Contoh: Penumpukan Dokumen Tanpa Persetujuan"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Domain Modul *</label>
                <select id="esNewRuleDomain" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                  <option value="TERPADU">TERPADU</option>
                  <option value="TPS">TPS</option>
                  <option value="OAS">OAS</option>
                  <option value="KMS">KMS</option>
                  <option value="MIS">MIS</option>
                  <option value="DSS">DSS</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 mb-1">Kondisi Premis (IF Fakta) *</label>
                <select id="esNewRuleFact" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-mono text-[11px]">
                  <option value="tps.stok_kritis_count">tps.stok_kritis_count (Jumlah Produk Stok &le; 5)</option>
                  <option value="tps.total_transaksi">tps.total_transaksi (Total Transaksi Selesai)</option>
                  <option value="oas.open_tasks">oas.open_tasks (Tugas OAS Aktif)</option>
                  <option value="oas.tugas_overdue">oas.tugas_overdue (Tugas Melewati Tenggat)</option>
                  <option value="oas.dokumen_menunggu">oas.dokumen_menunggu (Dokumen Tertunda)</option>
                  <option value="kms.produk_tanpa_artikel">kms.produk_tanpa_artikel (Produk Tanpa SOP KMS)</option>
                  <option value="kms.feedback_belum_verifikasi">kms.feedback_belum_verifikasi (Ulasan Belum Verifikasi)</option>
                  <option value="mis.rata_rata_margin_persen">mis.rata_rata_margin_persen (Rata-rata Margin %)</option>
                  <option value="mis.rasio_penyelesaian_tugas">mis.rasio_penyelesaian_tugas (Rasio Tugas Selesai %)</option>
                  <option value="dss.prioritas_kritis_count">dss.prioritas_kritis_count (Item Kritis/Tinggi DSS)</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Operator *</label>
                <select id="esNewRuleOp" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-mono font-bold">
                  <option value=">">&gt; (Lebih besar)</option>
                  <option value=">=">&gt;= (Lebih besar sama dengan)</option>
                  <option value="<">&lt; (Lebih kecil)</option>
                  <option value="<=">&lt;= (Lebih kecil sama dengan)</option>
                  <option value="==">== (Sama dengan)</option>
                  <option value="!=">!= (Tidak sama dengan)</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Nilai Ambang *</label>
                <input type="number" id="esNewRuleVal" step="any" required value="0"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold" />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Hipotesis / Kesimpulan Diagnosis (THEN) *</label>
                <textarea id="esNewRuleHypothesis" rows="2" required placeholder="Jelaskan akar masalah yang terdeteksi..."
                  class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Rekomendasi Tindakan Pakar *</label>
                <textarea id="esNewRuleActionText" rows="2" required placeholder="Jelaskan langkah korektif yang disarankan..."
                  class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Aksi Otomatis Lintas Modul *</label>
                <select id="esNewRuleAutoType" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                  <option value="CREATE_OAS_TASK">Buat Tugas Operasional di OAS</option>
                  <option value="CREATE_OAS_MEMO">Kirim Memo Peringatan di OAS</option>
                  <option value="CREATE_KMS_DRAFT">Buat Draf Artikel SOP di KMS</option>
                  <option value="LOG_ALERT">Catat Peringatan Audit Log</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Bobot CF Pakar (0.10 – 1.00) *</label>
                <input type="number" id="esNewRuleCf" min="0.1" max="1" step="0.01" value="0.90" required
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold" />
              </div>
              <div>
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                  Simpan Aturan Pakar
                </button>
              </div>
            </div>
          </form>

          <!-- Hasil Diagnosis & Jejak Penalaran -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-800">Hasil Diagnosis &amp; Rekomendasi Tindakan Pakar</h2>
              <span class="text-[11px] text-slate-400">Urut berdasarkan Certainty Factor tertinggi</span>
            </div>
            <div id="esDiagnosesList" class="space-y-3 text-xs">
              <p class="text-slate-400 py-4 text-center">Memuat analisis sistem pakar...</p>
            </div>
          </div>

          <!-- Basis Aturan Pakar & Riwayat Konsultasi -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Basis Pengetahuan Aturan Pakar (<code>es_rules</code>)</h2>
              <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                      <th class="py-2 pr-2 font-semibold">Kode</th>
                      <th class="py-2 px-2 font-semibold">Domain</th>
                      <th class="py-2 px-2 font-semibold">Aturan &amp; Hipotesis</th>
                      <th class="py-2 px-2 font-semibold">Aksi Otomatis</th>
                      <th class="py-2 pl-2 font-semibold text-right">CF Pakar</th>
                    </tr>
                  </thead>
                  <tbody id="esRulesTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="py-4 text-center text-slate-400">Memuat basis aturan...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Riwayat Konsultasi Inferensi</h2>
              <div id="esConsultationsList" class="space-y-2.5 text-xs max-h-96 overflow-y-auto custom-scrollbar pr-1">
                <p class="text-slate-400 py-4 text-center">Belum ada riwayat konsultasi.</p>
              </div>
            </div>
          </div>
        </section>

        <!-- TAB 7: EIS (EXECUTIVE INFORMATION SYSTEM) -->
        <section id="tab-eis" class="tab-panel hidden space-y-6">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
              <h1 class="text-xl font-extrabold text-slate-900">Executive Information System (EIS) — Kokpit Strategis</h1>
              <p class="text-xs text-slate-500">Konsolidasi Balanced Scorecard, Enterprise Health Index, Drill-Down Lintas Modul, dan Arahan Eksekutif.</p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
              <select id="eisTrendDaysSelect" onchange="syncEisFromLaravel()"
                class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 shadow-sm">
                <option value="7">Tren 7 Hari</option>
                <option value="14">Tren 14 Hari</option>
                <option value="30">Tren 30 Hari</option>
              </select>
              <button type="button" onclick="toggleEisTargetForm()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-sm">
                <i data-lucide="target" class="w-4 h-4 text-amber-600"></i>
                <span>Atur Target BSC</span>
              </button>
              <button type="button" onclick="toggleEisDirectiveForm()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm">
                <i data-lucide="megaphone" class="w-4 h-4"></i>
                <span>Arahan Eksekutif</span>
              </button>
              <button type="button" onclick="syncEisFromLaravel()"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-sm">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i>
              </button>
            </div>
          </div>

          <!-- Executive Health & Financial Summary Cards -->
          <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-slate-900 text-white rounded-2xl p-5 shadow-sm flex flex-col justify-between">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-300">Enterprise Health Index</span>
                <span class="p-2 rounded-xl bg-indigo-500/20 text-indigo-300">
                  <i data-lucide="activity" class="w-4 h-4"></i>
                </span>
              </div>
              <div class="mt-3">
                <p id="eisHealthScore" class="text-3xl font-extrabold tracking-tight">0.0%</p>
                <span id="eisHealthPredicate" class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-500/20 text-indigo-200">
                  MEMUAT STATUS...
                </span>
              </div>
              <div class="mt-3 w-full bg-slate-800 rounded-full h-1.5 overflow-hidden">
                <div id="eisHealthBar" class="bg-emerald-400 h-1.5 rounded-full transition-all" style="width: 0%"></div>
              </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Total Pendapatan (TPS)</span>
                <span class="p-2 rounded-xl bg-indigo-50 text-indigo-600">
                  <i data-lucide="banknote" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="eisFinOmzet" class="mt-3 text-2xl font-extrabold text-slate-900">Rp 0</p>
              <p id="eisFinTransaksi" class="mt-1 text-[11px] text-slate-500">0 transaksi selesai</p>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Estimasi Laba Kotor (MIS)</span>
                <span class="p-2 rounded-xl bg-emerald-50 text-emerald-600">
                  <i data-lucide="trending-up" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="eisFinProfit" class="mt-3 text-2xl font-extrabold text-emerald-700">Rp 0</p>
              <p id="eisFinMargin" class="mt-1 text-[11px] text-slate-500">Rata-rata margin katalog: 0%</p>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm">
              <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Peringatan Risiko (ES + DSS)</span>
                <span class="p-2 rounded-xl bg-rose-50 text-rose-600">
                  <i data-lucide="shield-alert" class="w-4 h-4"></i>
                </span>
              </div>
              <p id="eisRiskCount" class="mt-3 text-2xl font-extrabold text-rose-600">0</p>
              <p id="eisRiskSub" class="mt-1 text-[11px] text-slate-500">Anomali lintas modul terdeteksi</p>
            </div>
          </div>

          <!-- Form Pengaturan Target KPI BSC (Collapsible) -->
          <form id="eisTargetFormPanel" onsubmit="handleUpdateEisTarget(event)"
            class="hidden bg-white rounded-2xl border border-amber-200 shadow-sm p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-900">Konfigurasi Target Strategis Balanced Scorecard (BSC)</h2>
              <button type="button" onclick="toggleEisTargetForm()" class="text-slate-400 hover:text-slate-600 font-semibold">Tutup</button>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 mb-1">Indikator KPI Strategis</label>
                <select id="eisTargetKpiSelect" onchange="prefillEisTargetFields()"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white font-semibold"></select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Target Optimal (%)</label>
                <input type="number" id="eisTargetValInput" step="0.1" min="0" required
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Ambang Waspada (%)</label>
                <input type="number" id="eisTargetWarnInput" step="0.1" min="0" required
                  class="w-full px-3 py-2 rounded-xl border border-slate-200 font-bold" />
              </div>
              <div>
                <button type="submit" class="w-full py-2 px-4 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold">
                  Simpan Target
                </button>
              </div>
            </div>
          </form>

          <!-- Form Arahan Eksekutif Top-Down (Collapsible) -->
          <form id="eisDirectiveFormPanel" onsubmit="handleCreateEisDirective(event)"
            class="hidden bg-white rounded-2xl border border-indigo-200 shadow-sm p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-indigo-950">Terbitkan Arahan Strategis Eksekutif (Otomatis ke Memo &amp; Tugas OAS)</h2>
              <button type="button" onclick="toggleEisDirectiveForm()" class="text-slate-400 hover:text-slate-600 font-semibold">Tutup</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 mb-1">Judul Arahan Strategis *</label>
                <input type="text" id="eisDirTitleInput" required placeholder="Contoh: Percepatan Restock &amp; Audit SOP Produk Utama"
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Perspektif BSC *</label>
                <select id="eisDirBscSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                  <option value="KEUANGAN">KEUANGAN</option>
                  <option value="PELANGGAN">PELANGGAN</option>
                  <option value="PROSES_INTERNAL">PROSES INTERNAL</option>
                  <option value="PEMBELAJARAN_KMS">PEMBELAJARAN &amp; KMS</option>
                </select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Tingkat Prioritas *</label>
                <select id="eisDirPrioritySelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                  <option value="Kritis">Kritis</option>
                  <option value="Tinggi" selected>Tinggi</option>
                  <option value="Normal">Normal</option>
                </select>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
              <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-600 mb-1">Instruksi Detail Eksekutif *</label>
                <textarea id="eisDirContentInput" rows="2" required placeholder="Tuliskan target capaian dan langkah strategis yang wajib dieksekusi..."
                  class="w-full px-3 py-2 rounded-xl border border-slate-200"></textarea>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Penanggung Jawab (OAS) *</label>
                <select id="eisDirAssigneeSelect" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white"></select>
              </div>
              <div>
                <label class="block font-semibold text-slate-600 mb-1">Target Selesai *</label>
                <input type="datetime-local" id="eisDirDeadlineInput" required
                  class="w-full px-3 py-2 rounded-xl border border-slate-200" />
              </div>
            </div>

            <div class="flex justify-end">
              <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow-sm">
                Kirim Arahan &amp; Disposisi ke OAS
              </button>
            </div>
          </form>

          <!-- Balanced Scorecard 4 Perspektif -->
          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-800">Balanced Scorecard Perusahaan (4 Perspektif Strategis)</h2>
              <span class="text-[11px] text-slate-400">Klik "Drill-Down" pada kartu untuk menelusuri data operasional</span>
            </div>
            <div id="eisScorecardGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
              <p class="text-xs text-slate-400 col-span-4 py-6 text-center bg-white rounded-2xl border border-slate-200">Memuat Balanced Scorecard...</p>
            </div>
          </div>

          <!-- Executive Drill-Down Explorer -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div>
                <h2 class="text-sm font-bold text-slate-800">Executive Drill-Down Explorer</h2>
                <p class="text-[11px] text-slate-500">Penelusuran mendalam dari ringkasan KPI eksekutif ke transaksi, tugas, dokumen, dan SOP.</p>
              </div>
              <div class="flex flex-wrap gap-1.5">
                <button type="button" data-dim="financial" onclick="fetchEisDrilldown('financial')"
                  class="eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 text-white">
                  Profitabilitas Produk
                </button>
                <button type="button" data-dim="operations" onclick="fetchEisDrilldown('operations')"
                  class="eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">
                  Hambatan OAS
                </button>
                <button type="button" data-dim="knowledge" onclick="fetchEisDrilldown('knowledge')"
                  class="eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">
                  Cakupan SOP KMS
                </button>
                <button type="button" data-dim="risks" onclick="fetchEisDrilldown('risks')"
                  class="eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200">
                  Radar Risiko
                </button>
              </div>
            </div>
            <div id="eisDrilldownContent" class="overflow-x-auto custom-scrollbar text-xs">
              <p class="text-slate-400 py-4 text-center">Memuat rincian drill-down...</p>
            </div>
          </div>

          <!-- Tren Penjualan & Radar Risiko -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
              <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Tren Omzet &amp; Aktivitas Transaksi Harian</h2>
                <span class="text-[11px] text-slate-400">Time-Series TPS</span>
              </div>
              <div id="eisTrendChartContainer" class="space-y-3 text-xs">
                <p class="text-slate-400 py-6 text-center">Memuat grafik tren...</p>
              </div>
            </div>

            <div class="xl:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Radar Risiko &amp; Exception Reporting</h2>
                <span class="text-[11px] text-slate-400">Sintesis ES + DSS</span>
              </div>
              <div id="eisRiskRadarList" class="space-y-2.5 text-xs max-h-80 overflow-y-auto custom-scrollbar pr-1">
                <p class="text-slate-400 py-4 text-center">Memuat radar risiko...</p>
              </div>
            </div>
          </div>

          <!-- Performa Organisasi & Pelacakan Arahan Eksekutif -->
          <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Kontribusi Kinerja Personel Lintas Modul</h2>
              <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left border-collapse text-xs">
                  <thead>
                    <tr class="border-b border-slate-200 text-slate-500">
                      <th class="py-2 pr-2 font-semibold">Personel</th>
                      <th class="py-2 px-2 font-semibold text-right">Omzet TPS</th>
                      <th class="py-2 px-2 font-semibold text-center">Tugas OAS</th>
                      <th class="py-2 px-2 font-semibold text-center">KMS</th>
                      <th class="py-2 pl-2 font-semibold text-right">Indeks</th>
                    </tr>
                  </thead>
                  <tbody id="eisOrgPerfBody" class="divide-y divide-slate-100">
                    <tr><td colspan="5" class="py-4 text-center text-slate-400">Memuat performa unit...</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="xl:col-span-6 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-3">
              <h2 class="text-sm font-bold text-slate-800">Pelacakan Arahan Strategis Eksekutif</h2>
              <div id="eisDirectivesList" class="space-y-2.5 text-xs max-h-96 overflow-y-auto custom-scrollbar pr-1">
                <p class="text-slate-400 py-4 text-center">Belum ada arahan eksekutif diterbitkan.</p>
              </div>
            </div>
          </div>
        </section>

      </main>
    </div>
  </div>

  @verbatim
  <script>
    const API_BASE = window.LARAVEL_CONFIG.apiBase;
    const CSRF_TOKEN = window.LARAVEL_CONFIG.csrfToken;

    let liveState = {
      kpi: {},
      data: {
        users: [],
        products: [],
        sales: [],
        sale_items: [],
        documents: [],
        tasks: [],
        memos: [],
        articles: [],
        feedbacks: []
      }
    };

    let cart = [];
    let activeUserId = Number(window.LARAVEL_CONFIG.authUser?.id_user) || 1;
    let activeTab = 'manager';

    let dssState = {
      health_indicators: {},
      alternatives: [],
      decisions: []
    };

    let esState = {
      working_memory: {},
      diagnoses: [],
      summary: {},
      rules: [],
      consultations: [],
      last_consultation_id: null
    };

    let eisState = {
      enterprise_health_index: 0,
      predikat_kesehatan: '-',
      ringkasan_finansial: {},
      scorecard: [],
      trends: [],
      organizational_performance: [],
      risk_radar: [],
      directives: [],
      active_drilldown: 'financial',
      drilldown_records: []
    };

    function apiHeaders(withJsonBody = false) {
      const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': CSRF_TOKEN,
        'X-User-Id': String(activeUserId)
      };
      if (withJsonBody) {
        headers['Content-Type'] = 'application/json';
      }
      return headers;
    }

    // ==================== DSS MODULE ====================
    function getDssParamsQuery() {
      const params = new URLSearchParams({
        target_stok_aman: document.getElementById('dssTargetStockInput')?.value || 10,
        w_sales: document.getElementById('dssWeightSalesInput')?.value || 0.35,
        w_stock_urgency: document.getElementById('dssWeightStockInput')?.value || 0.35,
        w_margin: document.getElementById('dssWeightMarginInput')?.value || 0.15,
        w_kms_readiness: document.getElementById('dssWeightKmsInput')?.value || 0.15
      });
      return params.toString();
    }

    async function syncDssFromLaravel() {
      try {
        const res = await fetch(`${API_BASE}/dss/overview?${getDssParamsQuery()}`, {
          headers: apiHeaders()
        });
        if (!res.ok) {
          if (res.status === 403 && activeTab === 'dss') {
            const err = await res.json().catch(() => ({}));
            showToast(err.message || 'Akses DSS hanya untuk peran Manajer.', 'error');
          }
          return;
        }
        const payload = await res.json();
        if (payload.status === 'success') {
          dssState = payload;
          renderDssView();
        }
      } catch (err) {
        console.warn('[DSS SYNC]', err);
      }
    }

    async function handleDssSimulate(event) {
      event.preventDefault();
      const body = {
        target_stok_aman: Number(document.getElementById('dssTargetStockInput')?.value) || 10,
        w_sales: Number(document.getElementById('dssWeightSalesInput')?.value) || 0,
        w_stock_urgency: Number(document.getElementById('dssWeightStockInput')?.value) || 0,
        w_margin: Number(document.getElementById('dssWeightMarginInput')?.value) || 0,
        w_kms_readiness: Number(document.getElementById('dssWeightKmsInput')?.value) || 0,
        persist: Boolean(document.getElementById('dssPersistCheckbox')?.checked)
      };

      const res = await fetch(`${API_BASE}/dss/simulate`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(body)
      });

      if (res.ok) {
        const result = await res.json();
        dssState.alternatives = result.alternatives || [];
        renderDssView();
        showToast('Simulasi DSS berhasil dihitung.', 'success');
      } else {
        const err = await res.json().catch(() => ({}));
        showToast(err.message || 'Gagal menjalankan simulasi DSS.', 'error');
      }
    }

    async function executeDssAlternative(productId, productName, suggestedQty, sawScore, priority) {
      const judul = `Restock ${productName} (+${suggestedQty} unit)`;
      const res = await fetch(`${API_BASE}/dss/execute`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify({
          id_user: activeUserId,
          id_produk: productId,
          ditugaskan_kepada: activeUserId,
          judul_keputusan: judul,
          catatan_manajer: `Disetujui dari DSS (Skor SAW: ${sawScore}, Prioritas: ${priority}).`,
          skor_saw: sawScore,
          tingkat_prioritas: priority,
          buat_tugas_oas: true
        })
      });

      if (res.ok) {
        showToast(`Keputusan "${judul}" dicatat & tugas OAS dibuat.`, 'success');
        await Promise.all([syncFromLaravel(), syncDssFromLaravel(), syncEsFromLaravel(), syncEisFromLaravel()]);
      } else {
        const err = await res.json().catch(() => ({}));
        showToast(err.message || 'Gagal mengeksekusi keputusan DSS.', 'error');
      }
    }

    function renderDssView() {
      const h = dssState.health_indicators || {};
      const elCrit = document.getElementById('dssCriticalCount');
      const elOpenTasks = document.getElementById('dssOpenTasks');
      const elPendingDocs = document.getElementById('dssPendingDocs');
      const elUnverFb = document.getElementById('dssUnverifiedFeedback');

      if (elCrit) elCrit.textContent = h.critical_restock_count ?? 0;
      if (elOpenTasks) elOpenTasks.textContent = h.open_oas_tasks ?? 0;
      if (elPendingDocs) elPendingDocs.textContent = h.pending_oas_documents ?? 0;
      if (elUnverFb) elUnverFb.textContent = h.unverified_kms_feedbacks ?? 0;

      const tbody = document.getElementById('dssAlternativesBody');
      const alternatives = dssState.alternatives || [];
      if (tbody) {
        if (alternatives.length === 0) {
          tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada data alternatif DSS.</td></tr>`;
        } else {
          tbody.innerHTML = alternatives.slice(0, 12).map((alt) => {
            const p = alt.tingkat_prioritas;
            const badgeClass = p === 'Kritis'
              ? 'bg-rose-100 text-rose-700'
              : p === 'Tinggi'
                ? 'bg-amber-100 text-amber-800'
                : 'bg-slate-100 text-slate-700';
            return `
              <tr class="hover:bg-slate-50">
                <td class="py-2.5 pr-3">
                  <div class="font-bold text-slate-800">${escapeHtml(alt.nama_produk)}</div>
                  <div class="text-[11px] text-slate-500">${escapeHtml(alt.rekomendasi_tindakan)}</div>
                </td>
                <td class="py-2.5 px-2 text-right font-semibold">${Number(alt.stok_saat_ini)}</td>
                <td class="py-2.5 px-2 text-right font-mono font-bold text-indigo-700">${Number(alt.skor_saw).toFixed(4)}</td>
                <td class="py-2.5 px-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badgeClass}">${escapeHtml(p)}</span></td>
                <td class="py-2.5 pl-2 text-right">
                  <button type="button" onclick="executeDssAlternative(${Number(alt.id_produk)}, '${escapeJs(alt.nama_produk)}', ${Number(alt.saran_qty_restock) || 10}, ${Number(alt.skor_saw)}, '${escapeJs(p)}')"
                    class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[10px]">
                    Tetapkan
                  </button>
                </td>
              </tr>
            `;
          }).join('');
        }
      }

      const decList = document.getElementById('dssDecisionsList');
      const decisions = dssState.decisions || [];
      if (decList) {
        if (decisions.length === 0) {
          decList.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada keputusan tercatat.</p>`;
        } else {
          decList.innerHTML = decisions.map((d) => `
            <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-1">
              <div class="flex items-center justify-between gap-2">
                <span class="font-bold text-slate-800">${escapeHtml(d.judul_keputusan)}</span>
                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">${escapeHtml(d.status_keputusan)}</span>
              </div>
              <p class="text-[11px] text-slate-500">Oleh: ${escapeHtml(d.pengambil_keputusan || 'Manajer')} &bull; ${escapeHtml(d.diputuskan_pada || '')}</p>
            </div>
          `).join('');
        }
      }
    }

    // ==================== EXPERT SYSTEM (ES) MODULE ====================
    function toggleEsRuleForm() {
      const panel = document.getElementById('newEsRuleFormPanel');
      if (panel) panel.classList.toggle('hidden');
    }

    async function syncEsFromLaravel() {
      try {
        const res = await fetch(`${API_BASE}/es/overview`, {
          headers: apiHeaders()
        });
        if (!res.ok) {
          if (res.status === 403 && activeTab === 'es') {
            const err = await res.json().catch(() => ({}));
            showToast(err.message || 'Modul Sistem Pakar membutuhkan minimal peran Staf.', 'error');
          }
          return;
        }
        const payload = await res.json();
        if (payload.status === 'success') {
          esState = {
            ...esState,
            working_memory: payload.working_memory || {},
            diagnoses: payload.diagnoses || [],
            summary: payload.summary || {},
            rules: payload.rules || [],
            consultations: payload.consultations || []
          };
          renderEsView();
        }
      } catch (err) {
        console.warn('[ES SYNC]', err);
      }
    }

    async function handleEsDiagnose(event) {
      event.preventDefault();
      const body = {
        domain: document.getElementById('esDomainSelect')?.value || 'ALL',
        cf_fakta: Number(document.getElementById('esCfUserSelect')?.value) || 1.0,
        simpan_riwayat: Boolean(document.getElementById('esSaveHistoryCheckbox')?.checked)
      };

      const res = await fetch(`${API_BASE}/es/diagnose`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(body)
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok && data.inference) {
        esState.working_memory = data.inference.working_memory || {};
        esState.diagnoses = data.inference.diagnoses || [];
        esState.last_consultation_id = data.id_consultation || null;
        esState.summary = {
          total_aturan: data.inference.total_aturan_dievaluasi,
          diagnosis_terpicu: data.inference.total_diagnosis_terpicu,
          cf_tertinggi: data.inference.cf_tertinggi
        };
        renderEsView();
        if (body.simpan_riwayat) {
          await syncEsFromLaravel();
        }
        showToast(`Inferensi selesai: ${esState.diagnoses.length} diagnosis terpicu.`, 'success');
      } else {
        showToast(data.message || 'Gagal menjalankan diagnosis Sistem Pakar.', 'error');
      }
    }

    async function handleCreateEsRule(event) {
      event.preventDefault();
      const payload = {
        kode_rule: document.getElementById('esNewRuleCode').value.trim().toUpperCase(),
        nama_rule: document.getElementById('esNewRuleName').value.trim(),
        domain_modul: document.getElementById('esNewRuleDomain').value,
        kondisi: [
          {
            fact: document.getElementById('esNewRuleFact').value,
            operator: document.getElementById('esNewRuleOp').value,
            value: Number(document.getElementById('esNewRuleVal').value)
          }
        ],
        hipotesis: document.getElementById('esNewRuleHypothesis').value.trim(),
        rekomendasi_aksi: document.getElementById('esNewRuleActionText').value.trim(),
        aksi_otomatis_tipe: document.getElementById('esNewRuleAutoType').value,
        cf_pakar: Number(document.getElementById('esNewRuleCf').value) || 0.85
      };

      const res = await fetch(`${API_BASE}/es/rules`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        document.getElementById('newEsRuleFormPanel').reset();
        toggleEsRuleForm();
        showToast(data.message || 'Aturan pakar baru berhasil ditambahkan.', 'success');
        await syncEsFromLaravel();
      } else {
        showToast(data.message || 'Gagal menyimpan aturan pakar (hanya Manajer).', 'error');
      }
    }

    async function executeEsPrescription(idRule, kodeRule) {
      const res = await fetch(`${API_BASE}/es/execute`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify({
          id_user: activeUserId,
          id_rule: idRule,
          ditugaskan_kepada: activeUserId,
          id_consultation: esState.last_consultation_id
        })
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast(data.message || `Tindakan pakar ${kodeRule} berhasil dieksekusi.`, 'success');
        await Promise.all([syncFromLaravel(), syncDssFromLaravel(), syncEsFromLaravel(), syncEisFromLaravel()]);
      } else {
        showToast(data.message || 'Gagal mengeksekusi tindakan pakar (hanya Manajer).', 'error');
      }
    }

    function renderEsView() {
      const wm = esState.working_memory || {};
      const tps = wm.tps || {};
      const oas = wm.oas || {};
      const kms = wm.kms || {};
      const mis = wm.mis || {};
      const dss = wm.dss || {};

      const setTxt = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
      };

      setTxt('esWmTpsKritis', `${tps.stok_kritis_count ?? 0} Kritis`);
      setTxt('esWmTpsSub', `${tps.total_produk ?? 0} produk • ${tps.total_transaksi ?? 0} transaksi`);
      setTxt('esWmOasOverdue', `${oas.tugas_overdue ?? 0} Overdue`);
      setTxt('esWmOasSub', `${oas.dokumen_menunggu ?? 0} dokumen menunggu`);
      setTxt('esWmKmsMissing', `${kms.produk_tanpa_artikel ?? 0} Tanpa SOP`);
      setTxt('esWmKmsSub', `${kms.feedback_belum_verifikasi ?? 0} ulasan belum verifikasi`);
      setTxt('esWmMisMargin', `${Number(mis.rata_rata_margin_persen ?? 0).toFixed(1)}%`);
      setTxt('esWmMisSub', `Efisiensi tugas: ${Number(mis.rasio_penyelesaian_tugas ?? 100).toFixed(0)}%`);
      setTxt('esWmDssCrit', `${dss.prioritas_kritis_count ?? 0} Prioritas`);
      setTxt('esWmDssSub', `SAW Maks: ${Number(dss.skor_saw_tertinggi ?? 0).toFixed(4)}`);

      const summary = esState.summary || {};
      const cfMaxPct = ((Number(summary.cf_tertinggi) || 0) * 100).toFixed(1);
      setTxt('esSummaryBadge', `${summary.diagnosis_terpicu ?? 0} Diagnosis Terpicu • CF Maks: ${cfMaxPct}%`);

      const diagList = document.getElementById('esDiagnosesList');
      const diagnoses = esState.diagnoses || [];
      if (diagList) {
        if (diagnoses.length === 0) {
          diagList.innerHTML = `
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-center">
              Tidak ada anomali atau aturan peringatan yang terpicu pada kondisi saat ini.
            </div>
          `;
        } else {
          diagList.innerHTML = diagnoses.map((d) => {
            const traces = (d.jejak_penalaran || []).map((t) =>
              `<span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] mr-1 mb-1">
                ${escapeHtml(t.fakta)} (${escapeHtml(t.nilai_aktual)} ${escapeHtml(t.operator)} ${escapeHtml(t.ambang_pakar)})
              </span>`
            ).join('');

            return `
              <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-mono font-bold text-[10px]">${escapeHtml(d.kode_rule)}</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-200 text-slate-700 font-bold text-[10px]">${escapeHtml(d.domain_modul)}</span>
                    <h3 class="font-bold text-slate-900">${escapeHtml(d.nama_rule)}</h3>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 font-extrabold text-[11px]">
                    Keyakinan CF: ${Number(d.persentase_keyakinan).toFixed(1)}% (${Number(d.cf_hasil).toFixed(3)})
                  </span>
                </div>
                <p class="text-slate-700"><strong>Hipotesis:</strong> ${escapeHtml(d.hipotesis)}</p>
                <p class="text-indigo-900 bg-indigo-50/80 px-3 py-2 rounded-lg border border-indigo-100">
                  <strong>Rekomendasi Pakar:</strong> ${escapeHtml(d.rekomendasi_aksi)}
                </p>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                  <div>${traces}</div>
                  <button type="button" onclick="executeEsPrescription(${Number(d.id_rule)}, '${escapeJs(d.kode_rule)}')"
                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shrink-0">
                    Eksekusi (${escapeHtml(d.aksi_otomatis_tipe)})
                  </button>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      const rulesBody = document.getElementById('esRulesTableBody');
      const rules = esState.rules || [];
      if (rulesBody) {
        if (rules.length === 0) {
          rulesBody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada aturan pakar.</td></tr>`;
        } else {
          rulesBody.innerHTML = rules.map((r) => `
            <tr class="hover:bg-slate-50">
              <td class="py-2.5 pr-2 font-mono font-bold text-indigo-700">${escapeHtml(r.kode_rule)}</td>
              <td class="py-2.5 px-2"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">${escapeHtml(r.domain_modul)}</span></td>
              <td class="py-2.5 px-2">
                <div class="font-bold text-slate-800">${escapeHtml(r.nama_rule)}</div>
                <div class="text-[11px] text-slate-500 line-clamp-1">${escapeHtml(r.hipotesis)}</div>
              </td>
              <td class="py-2.5 px-2 font-mono text-[10px] text-slate-600">${escapeHtml(r.aksi_otomatis_tipe)}</td>
              <td class="py-2.5 pl-2 text-right font-mono font-bold text-slate-800">${Number(r.cf_pakar).toFixed(2)}</td>
            </tr>
          `).join('');
        }
      }

      const consList = document.getElementById('esConsultationsList');
      const consultations = esState.consultations || [];
      if (consList) {
        if (consultations.length === 0) {
          consList.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada riwayat konsultasi.</p>`;
        } else {
          consList.innerHTML = consultations.map((c) => {
            const done = c.status_tindak_lanjut === 'Dieksekusi';
            return `
              <div class="p-3 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-1">
                <div class="flex items-center justify-between gap-2">
                  <span class="font-bold text-slate-800">#${c.id_consultation} &bull; ${escapeHtml(c.mode_inferensi)}</span>
                  <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${done ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'}">
                    ${escapeHtml(c.status_tindak_lanjut)}
                  </span>
                </div>
                <p class="text-[11px] text-slate-500">
                  Oleh: ${escapeHtml(c.konsultan || 'User')} &bull; CF Tertinggi: ${(Number(c.cf_tertinggi) * 100).toFixed(1)}%
                </p>
                <p class="text-[10px] text-slate-400 font-mono">${escapeHtml(c.waktu_konsultasi || '')}</p>
              </div>
            `;
          }).join('');
        }
      }
    }

    // ==================== EXECUTIVE INFORMATION SYSTEM (EIS) MODULE ====================
    function toggleEisTargetForm() {
      const panel = document.getElementById('eisTargetFormPanel');
      if (panel) {
        panel.classList.toggle('hidden');
        if (!panel.classList.contains('hidden')) {
          prefillEisTargetFields();
        }
      }
    }

    function toggleEisDirectiveForm() {
      const panel = document.getElementById('eisDirectiveFormPanel');
      if (panel) panel.classList.toggle('hidden');
    }

    function prefillEisTargetFields() {
      const select = document.getElementById('eisTargetKpiSelect');
      if (!select) return;
      const kpi = (eisState.scorecard || []).find((item) => item.kode_kpi === select.value);
      if (kpi) {
        document.getElementById('eisTargetValInput').value = Number(kpi.nilai_target);
        document.getElementById('eisTargetWarnInput').value = Number(kpi.ambang_waspada);
      }
    }

    async function syncEisFromLaravel() {
      try {
        const days = document.getElementById('eisTrendDaysSelect')?.value || 7;
        const res = await fetch(`${API_BASE}/eis/overview?days=${days}`, {
          headers: apiHeaders()
        });
        if (!res.ok) {
          if (res.status === 403 && activeTab === 'eis') {
            const err = await res.json().catch(() => ({}));
            showToast(err.message || 'Kokpit EIS hanya dapat diakses oleh peran Manajer/Eksekutif.', 'error');
          }
          return;
        }
        const payload = await res.json();
        if (payload.status === 'success') {
          eisState = {
            ...eisState,
            enterprise_health_index: payload.enterprise_health_index ?? 0,
            predikat_kesehatan: payload.predikat_kesehatan || '-',
            ringkasan_finansial: payload.ringkasan_finansial || {},
            scorecard: payload.scorecard || [],
            trends: payload.trends || [],
            organizational_performance: payload.organizational_performance || [],
            risk_radar: payload.risk_radar || [],
            directives: payload.directives || []
          };

          const kpiSelect = document.getElementById('eisTargetKpiSelect');
          if (kpiSelect && eisState.scorecard.length > 0) {
            const prev = kpiSelect.value;
            kpiSelect.innerHTML = eisState.scorecard
              .map((k) => `<option value="${escapeHtml(k.kode_kpi)}">${escapeHtml(k.kode_kpi)} — ${escapeHtml(k.nama_kpi)}</option>`)
              .join('');
            if (prev) kpiSelect.value = prev;
          }

          renderEisView();
          if (activeTab === 'eis') {
            await fetchEisDrilldown(eisState.active_drilldown || 'financial', true);
          }
        }
      } catch (err) {
        console.warn('[EIS SYNC]', err);
      }
    }

    async function fetchEisDrilldown(dimension, silent = false) {
      eisState.active_drilldown = dimension;
      document.querySelectorAll('.eis-dim-btn').forEach((btn) => {
        const isCurrent = btn.getAttribute('data-dim') === dimension;
        btn.className = isCurrent
          ? 'eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 text-white'
          : 'eis-dim-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200';
      });

      try {
        const res = await fetch(`${API_BASE}/eis/drilldown?dimension=${encodeURIComponent(dimension)}`, {
          headers: apiHeaders()
        });
        if (!res.ok) return;
        const data = await res.json();
        if (data.status === 'success') {
          eisState.drilldown_records = data.records || [];
          renderEisDrilldown();
        }
      } catch (err) {
        if (!silent) showToast('Gagal memuat rincian drill-down EIS.', 'error');
      }
    }

    async function handleUpdateEisTarget(event) {
      event.preventDefault();
      const payload = {
        kode_kpi: document.getElementById('eisTargetKpiSelect').value,
        nilai_target: Number(document.getElementById('eisTargetValInput').value),
        ambang_waspada: Number(document.getElementById('eisTargetWarnInput').value),
        periode: 'Bulanan'
      };

      const res = await fetch(`${API_BASE}/eis/targets`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        toggleEisTargetForm();
        showToast(data.message || 'Target KPI berhasil diperbarui.', 'success');
        await syncEisFromLaravel();
      } else {
        showToast(data.message || 'Gagal memperbarui target KPI.', 'error');
      }
    }

    async function handleCreateEisDirective(event) {
      event.preventDefault();
      const payload = {
        id_user: activeUserId,
        judul_arahan: document.getElementById('eisDirTitleInput').value.trim(),
        perspektif_bsc: document.getElementById('eisDirBscSelect').value,
        prioritas: document.getElementById('eisDirPrioritySelect').value,
        isi_arahan: document.getElementById('eisDirContentInput').value.trim(),
        ditugaskan_kepada: Number(document.getElementById('eisDirAssigneeSelect').value) || activeUserId,
        target_selesai: document.getElementById('eisDirDeadlineInput').value
      };

      const res = await fetch(`${API_BASE}/eis/directives`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        document.getElementById('eisDirTitleInput').value = '';
        document.getElementById('eisDirContentInput').value = '';
        toggleEisDirectiveForm();
        showToast(data.message || 'Arahan eksekutif diterbitkan ke OAS.', 'success');
        await Promise.all([syncFromLaravel(), syncEisFromLaravel(), syncEsFromLaravel()]);
      } else {
        showToast(data.message || 'Gagal menerbitkan arahan eksekutif.', 'error');
      }
    }

    async function updateEisDirectiveStatus(idDirective, newStatus) {
      const res = await fetch(`${API_BASE}/eis/directives/${idDirective}/status`, {
        method: 'PATCH',
        headers: apiHeaders(true),
        body: JSON.stringify({ status_arahan: newStatus })
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast(data.message || 'Status arahan diperbarui.', 'success');
        await syncEisFromLaravel();
      } else {
        showToast(data.message || 'Gagal memperbarui status arahan.', 'error');
      }
    }

    function renderEisView() {
      const setTxt = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val;
      };

      const health = Number(eisState.enterprise_health_index) || 0;
      setTxt('eisHealthScore', `${health.toFixed(1)}%`);
      setTxt('eisHealthPredicate', eisState.predikat_kesehatan || '-');
      const healthBar = document.getElementById('eisHealthBar');
      if (healthBar) {
        healthBar.style.width = `${Math.min(100, Math.max(0, health))}%`;
        healthBar.className = health >= 85
          ? 'bg-emerald-400 h-1.5 rounded-full transition-all'
          : health >= 65
            ? 'bg-amber-400 h-1.5 rounded-full transition-all'
            : 'bg-rose-400 h-1.5 rounded-full transition-all';
      }

      const fin = eisState.ringkasan_finansial || {};
      setTxt('eisFinOmzet', formatRupiah(fin.total_omzet || 0));
      setTxt('eisFinTransaksi', `${fin.total_transaksi || 0} transaksi selesai`);
      setTxt('eisFinProfit', formatRupiah(fin.estimasi_laba_kotor || 0));
      setTxt('eisFinMargin', `Rata-rata margin katalog: ${Number(fin.rata_rata_margin_persen || 0).toFixed(1)}%`);

      const risks = eisState.risk_radar || [];
      setTxt('eisRiskCount', risks.length);
      setTxt('eisRiskSub', risks.length > 0 ? `${risks.length} peringatan strategis aktif` : 'Operasional dalam batas aman');

      // Render Balanced Scorecard (4 Kartu)
      const bscGrid = document.getElementById('eisScorecardGrid');
      const scorecard = eisState.scorecard || [];
      const dimMapping = {
        KEUANGAN: 'financial',
        PELANGGAN: 'financial',
        PROSES_INTERNAL: 'operations',
        PEMBELAJARAN_KMS: 'knowledge'
      };

      if (bscGrid) {
        if (scorecard.length === 0) {
          bscGrid.innerHTML = `<p class="text-xs text-slate-400 col-span-4 py-6 text-center bg-white rounded-2xl border border-slate-200">Belum ada indikator Balanced Scorecard.</p>`;
        } else {
          bscGrid.innerHTML = scorecard.map((item) => {
            const rag = item.status_rag;
            const ragBadge = rag === 'HIJAU'
              ? 'bg-emerald-100 text-emerald-700'
              : rag === 'KUNING'
                ? 'bg-amber-100 text-amber-800'
                : 'bg-rose-100 text-rose-700';
            const barColor = rag === 'HIJAU'
              ? 'bg-emerald-500'
              : rag === 'KUNING'
                ? 'bg-amber-500'
                : 'bg-rose-500';
            const targetDim = dimMapping[item.perspektif_bsc] || 'financial';

            return `
              <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm flex flex-col justify-between gap-3">
                <div class="space-y-1.5">
                  <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">${escapeHtml(item.perspektif_bsc)}</span>
                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full ${ragBadge}">${escapeHtml(rag)}</span>
                  </div>
                  <h3 class="text-xs font-bold text-slate-900 leading-snug">${escapeHtml(item.nama_kpi)}</h3>
                </div>
                <div class="space-y-2">
                  <div class="flex items-baseline justify-between">
                    <span class="text-xl font-extrabold text-slate-900">${Number(item.nilai_aktual).toFixed(1)}${escapeHtml(item.satuan)}</span>
                    <span class="text-[11px] text-slate-500">Target: <strong>${Number(item.nilai_target).toFixed(0)}${escapeHtml(item.satuan)}</strong></span>
                  </div>
                  <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                    <div class="${barColor} h-2 rounded-full transition-all" style="width: ${Math.min(100, Number(item.capaian_persen))}%"></div>
                  </div>
                  <div class="flex items-center justify-between pt-1">
                    <span class="text-[10px] text-slate-400">Capaian: ${Number(item.capaian_persen).toFixed(1)}%</span>
                    <button type="button" onclick="fetchEisDrilldown('${targetDim}')"
                      class="text-[11px] font-bold text-indigo-600 hover:underline">
                      Drill-Down &rarr;
                    </button>
                  </div>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      // Render Tren Harian
      const trendContainer = document.getElementById('eisTrendChartContainer');
      const trends = eisState.trends || [];
      if (trendContainer) {
        if (trends.length === 0) {
          trendContainer.innerHTML = `<p class="text-slate-400 py-6 text-center">Belum ada data tren transaksi.</p>`;
        } else {
          const maxOmzet = Math.max(1, ...trends.map((t) => Number(t.total_omzet) || 0));
          trendContainer.innerHTML = trends.map((t) => {
            const val = Number(t.total_omzet) || 0;
            const pct = Math.round((val / maxOmzet) * 100);
            return `
              <div class="space-y-1">
                <div class="flex items-center justify-between text-[11px]">
                  <span class="font-semibold text-slate-700">${escapeHtml(t.label)} <span class="text-slate-400">(${t.jumlah_transaksi} trx)</span></span>
                  <span class="font-bold text-slate-900">${formatRupiah(val)}</span>
                </div>
                <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                  <div class="bg-indigo-600 h-2.5 rounded-full transition-all" style="width: ${pct}%"></div>
                </div>
              </div>
            `;
          }).join('');
        }
      }

      // Render Radar Risiko
      const riskList = document.getElementById('eisRiskRadarList');
      if (riskList) {
        if (risks.length === 0) {
          riskList.innerHTML = `<div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold text-center">Tidak ada risiko strategis yang terdeteksi.</div>`;
        } else {
          riskList.innerHTML = risks.map((r) => `
            <div class="p-3 rounded-xl border border-rose-200/80 bg-rose-50/40 space-y-1">
              <div class="flex items-center justify-between gap-2">
                <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-bold text-[10px]">${escapeHtml(r.sumber)}</span>
                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-extrabold text-[10px]">${escapeHtml(r.tingkat)} &bull; ${escapeHtml(r.skor)}</span>
              </div>
              <p class="font-bold text-slate-900">${escapeHtml(r.judul)}</p>
              <p class="text-[11px] text-slate-600">${escapeHtml(r.rekomendasi)}</p>
            </div>
          `).join('');
        }
      }

      // Render Performa Personel
      const orgBody = document.getElementById('eisOrgPerfBody');
      const orgList = eisState.organizational_performance || [];
      if (orgBody) {
        if (orgList.length === 0) {
          orgBody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada data kinerja personel.</td></tr>`;
        } else {
          orgBody.innerHTML = orgList.map((u) => `
            <tr class="hover:bg-slate-50">
              <td class="py-2.5 pr-2">
                <div class="font-bold text-slate-800">${escapeHtml(u.nama_lengkap)}</div>
                <div class="text-[10px] text-slate-400">${escapeHtml(u.nama_role)}</div>
              </td>
              <td class="py-2.5 px-2 text-right font-semibold text-slate-700">${formatRupiah(u.omzet_tps)}</td>
              <td class="py-2.5 px-2 text-center font-mono">${u.tugas_selesai}/${u.tugas_total}</td>
              <td class="py-2.5 px-2 text-center font-mono">${u.artikel_kms}</td>
              <td class="py-2.5 pl-2 text-right">
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-extrabold">${Number(u.skor_kinerja).toFixed(0)}</span>
              </td>
            </tr>
          `).join('');
        }
      }

      // Render Arahan Eksekutif
      const dirList = document.getElementById('eisDirectivesList');
      const directives = eisState.directives || [];
      if (dirList) {
        if (directives.length === 0) {
          dirList.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada arahan strategis diterbitkan.</p>`;
        } else {
          dirList.innerHTML = directives.map((d) => {
            const st = d.status_arahan;
            const stClass = st === 'Tercapai'
              ? 'bg-emerald-100 text-emerald-700'
              : st === 'Dalam Proses'
                ? 'bg-amber-100 text-amber-800'
                : 'bg-indigo-100 text-indigo-700';

            return `
              <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex items-center gap-1.5">
                    <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-bold text-[10px]">${escapeHtml(d.kode_arahan)}</span>
                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 font-bold text-[10px]">${escapeHtml(d.perspektif_bsc)}</span>
                  </div>
                  <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${stClass}">${escapeHtml(st)}</span>
                </div>
                <p class="font-bold text-slate-900">${escapeHtml(d.judul_arahan)}</p>
                <p class="text-[11px] text-slate-600">${escapeHtml(d.isi_arahan)}</p>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/60 text-[10px] text-slate-500">
                  <span>Oleh: ${escapeHtml(d.eksekutif || 'Eksekutif')} &bull; Target: ${escapeHtml(d.target_selesai || '-')}</span>
                  ${st !== 'Tercapai' ? `
                    <button type="button" onclick="updateEisDirectiveStatus(${Number(d.id_directive)}, 'Tercapai')"
                      class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">
                      Tandai Tercapai
                    </button>
                  ` : ''}
                </div>
              </div>
            `;
          }).join('');
        }
      }
    }

    function renderEisDrilldown() {
      const container = document.getElementById('eisDrilldownContent');
      if (!container) return;
      const dim = eisState.active_drilldown;
      const records = eisState.drilldown_records;

      if (dim === 'financial') {
        const list = Array.isArray(records) ? records : [];
        if (list.length === 0) {
          container.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada data produk.</p>`;
          return;
        }
        container.innerHTML = `
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500">
                <th class="py-2 pr-3 font-semibold">SKU &amp; Produk</th>
                <th class="py-2 px-2 font-semibold text-right">Harga Beli</th>
                <th class="py-2 px-2 font-semibold text-right">Harga Jual</th>
                <th class="py-2 px-2 font-semibold text-right">Margin</th>
                <th class="py-2 px-2 font-semibold text-right">Terjual</th>
                <th class="py-2 pl-2 font-semibold text-right">Total Pendapatan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              ${list.map((p) => `
                <tr class="hover:bg-slate-50">
                  <td class="py-2.5 pr-3">
                    <span class="font-mono text-[10px] text-slate-400 mr-1">${escapeHtml(p.kode_sku)}</span>
                    <span class="font-bold text-slate-800">${escapeHtml(p.nama_produk)}</span>
                  </td>
                  <td class="py-2.5 px-2 text-right text-slate-600">${formatRupiah(p.harga_beli)}</td>
                  <td class="py-2.5 px-2 text-right font-semibold text-slate-800">${formatRupiah(p.harga_jual)}</td>
                  <td class="py-2.5 px-2 text-right font-bold ${Number(p.margin_persen) < 20 ? 'text-rose-600' : 'text-emerald-700'}">${Number(p.margin_persen || 0).toFixed(1)}%</td>
                  <td class="py-2.5 px-2 text-right font-mono">${Number(p.total_terjual || 0)} unit</td>
                  <td class="py-2.5 pl-2 text-right font-extrabold text-indigo-700">${formatRupiah(p.total_pendapatan || 0)}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        `;
      } else if (dim === 'operations') {
        const tasks = records?.tugas_tertunda || [];
        const docs = records?.dokumen_menunggu || [];
        container.innerHTML = `
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
              <h3 class="font-bold text-slate-800">Tugas Operasional Tertunda (${tasks.length})</h3>
              ${tasks.length === 0 ? '<p class="text-slate-400">Semua tugas telah selesai.</p>' : tasks.map((t) => `
                <div class="p-2.5 rounded-lg bg-white border border-slate-200/80">
                  <p class="font-bold text-slate-800">${escapeHtml(t.judul_task)}</p>
                  <p class="text-[11px] text-slate-500">Pelaksana: ${escapeHtml(t.pelaksana || '-')} &bull; Status: ${escapeHtml(t.status_task)}</p>
                </div>
              `).join('')}
            </div>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
              <h3 class="font-bold text-slate-800">Dokumen Menunggu Persetujuan (${docs.length})</h3>
              ${docs.length === 0 ? '<p class="text-slate-400">Tidak ada dokumen tertunda.</p>' : docs.map((d) => `
                <div class="p-2.5 rounded-lg bg-white border border-slate-200/80">
                  <p class="font-bold text-slate-800">${escapeHtml(d.judul_dokumen)}</p>
                  <p class="text-[11px] text-slate-500">${escapeHtml(d.nomor_dokumen)} &bull; Status: ${escapeHtml(d.status_dokumen)}</p>
                </div>
              `).join('')}
            </div>
          </div>
        `;
      } else if (dim === 'knowledge') {
        const list = Array.isArray(records) ? records : [];
        container.innerHTML = `
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500">
                <th class="py-2 pr-3 font-semibold">SKU</th>
                <th class="py-2 px-3 font-semibold">Nama Produk</th>
                <th class="py-2 px-3 font-semibold text-center">Jumlah Artikel SOP KMS</th>
                <th class="py-2 pl-3 font-semibold text-right">Status Dokumentasi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              ${list.map((item) => {
                const count = Number(item.jumlah_artikel_sop) || 0;
                return `
                  <tr class="hover:bg-slate-50">
                    <td class="py-2.5 pr-3 font-mono font-semibold text-slate-600">${escapeHtml(item.kode_sku)}</td>
                    <td class="py-2.5 px-3 font-bold text-slate-800">${escapeHtml(item.nama_produk)}</td>
                    <td class="py-2.5 px-3 text-center font-mono font-bold">${count}</td>
                    <td class="py-2.5 pl-3 text-right">
                      <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold ${count > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'}">
                        ${count > 0 ? 'Terdokumentasi' : 'Belum Ada SOP'}
                      </span>
                    </td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        `;
      } else {
        const list = Array.isArray(records) ? records : [];
        container.innerHTML = list.length === 0
          ? `<p class="text-slate-400 py-4 text-center">Tidak ada anomali risiko.</p>`
          : `<div class="space-y-2">${list.map((r) => `
              <div class="p-3 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                <div>
                  <span class="font-mono text-[10px] font-bold text-indigo-600">${escapeHtml(r.sumber)}</span>
                  <p class="font-bold text-slate-800">${escapeHtml(r.judul)}</p>
                  <p class="text-[11px] text-slate-500">${escapeHtml(r.rekomendasi)}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px] shrink-0">${escapeHtml(r.skor)}</span>
              </div>
            `).join('')}</div>`;
      }
    }

    // ==================== CORE & SHARED UTILITIES ====================
    let pollingTimer = null;
    let isPollingActive = true;
    let isSyncing = false;

    function formatRupiah(amount) {
      const num = Number(amount) || 0;
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
      }).format(num);
    }

    function escapeHtml(value) {
      return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function escapeJs(value) {
      return String(value ?? '')
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"');
    }

    function showToast(message, type = 'info') {
      const banner = document.getElementById('toastBanner');
      const msgEl = document.getElementById('toastMessage');
      const iconEl = document.getElementById('toastIcon');
      if (!banner || !msgEl) return;

      banner.className = 'rounded-xl px-4 py-3 text-xs font-semibold border shadow-sm flex items-center justify-between gap-3';
      if (type === 'success') {
        banner.classList.add('bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
        iconEl.setAttribute('data-lucide', 'check-circle-2');
      } else if (type === 'error') {
        banner.classList.add('bg-rose-50', 'text-rose-800', 'border-rose-200');
        iconEl.setAttribute('data-lucide', 'alert-circle');
      } else {
        banner.classList.add('bg-indigo-50', 'text-indigo-800', 'border-indigo-200');
        iconEl.setAttribute('data-lucide', 'info');
      }

      msgEl.textContent = message;
      banner.classList.remove('hidden');
      if (window.lucide) lucide.createIcons({ root: banner });
    }

    function hideToast() {
      const banner = document.getElementById('toastBanner');
      if (banner) banner.classList.add('hidden');
    }

    function switchTab(tabName) {
      activeTab = tabName;
      document.querySelectorAll('.tab-panel').forEach((panel) => {
        panel.classList.toggle('hidden', panel.id !== `tab-${tabName}`);
      });
      document.querySelectorAll('.nav-btn').forEach((btn) => {
        const isSelected = btn.getAttribute('data-tab') === tabName;
        btn.className = isSelected
          ? 'nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-bold text-left transition bg-indigo-600 text-white shadow-sm'
          : 'nav-btn w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-xs font-semibold text-left transition text-slate-600 hover:bg-slate-100';
      });
      if (tabName === 'dss') syncDssFromLaravel();
      if (tabName === 'es') syncEsFromLaravel();
      if (tabName === 'eis') syncEisFromLaravel();
      renderActiveView();
    }

    function handleUserSwitch(userId) {
      activeUserId = Number(userId) || 1;
      showToast(`Peran aktif beralih ke User #${activeUserId}`, 'info');
      if (activeTab === 'dss') syncDssFromLaravel();
      if (activeTab === 'es') syncEsFromLaravel();
      if (activeTab === 'eis') syncEisFromLaravel();
    }

    function setSyncVisualState(state, label) {
      const dot = document.getElementById('syncDot');
      const text = document.getElementById('syncStatusText');
      if (!dot || !text) return;

      text.textContent = label;
      dot.className = 'w-2 h-2 rounded-full';
      if (state === 'live') {
        dot.classList.add('bg-emerald-400', 'animate-pulse');
      } else if (state === 'paused') {
        dot.classList.add('bg-amber-400');
      } else {
        dot.classList.add('bg-rose-400');
      }
    }

    async function syncFromLaravel() {
      if (isSyncing) return;
      isSyncing = true;

      const icon = document.getElementById('refreshIcon');
      if (icon) icon.classList.add('animate-spin');

      try {
        const response = await fetch(`${API_BASE}/state`, {
          headers: apiHeaders()
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const payload = await response.json();
        if (payload.status === 'success') {
          liveState = payload;
          const nowLabel = payload.server_time
            ? payload.server_time.split(' ')[1] || payload.server_time
            : new Date().toLocaleTimeString('id-ID');
          const timeEl = document.getElementById('lastSyncedTime');
          if (timeEl) timeEl.textContent = nowLabel;
          if (isPollingActive) {
            setSyncVisualState('live', 'Live Polling (10s)');
          }
          populateSelectOptions();
          renderActiveView();
        }
      } catch (err) {
        setSyncVisualState('error', 'Koneksi API Terputus');
      } finally {
        isSyncing = false;
        if (icon) icon.classList.remove('animate-spin');
      }
    }

    function forceSyncNow() {
      syncFromLaravel();
      if (activeTab === 'dss') syncDssFromLaravel();
      if (activeTab === 'es') syncEsFromLaravel();
      if (activeTab === 'eis') syncEisFromLaravel();
    }

    function togglePolling() {
      isPollingActive = !isPollingActive;
      const label = document.getElementById('pollLabel');
      const icon = document.getElementById('pollIcon');

      if (isPollingActive) {
        startPolling();
        if (label) label.textContent = 'Jeda';
        if (icon) icon.setAttribute('data-lucide', 'pause');
        setSyncVisualState('live', 'Live Polling (10s)');
      } else {
        stopPolling();
        if (label) label.textContent = 'Lanjut';
        if (icon) icon.setAttribute('data-lucide', 'play');
        setSyncVisualState('paused', 'Polling Dijeda');
      }
      const btnToggle = document.getElementById('btnTogglePoll');
      if (window.lucide && btnToggle) lucide.createIcons({ root: btnToggle });
    }

    function startPolling() {
      stopPolling();
      pollingTimer = setInterval(() => {
        if (isPollingActive && !document.hidden) {
          syncFromLaravel();
        }
      }, 10000);
    }

    function stopPolling() {
      if (pollingTimer) {
        clearInterval(pollingTimer);
        pollingTimer = null;
      }
    }

    function populateSelectOptions() {
      const users = liveState.data?.users || [];
      const sales = liveState.data?.sales || [];
      const products = liveState.data?.products || [];

      const userOptionsHtml = users
        .map((u) => `<option value="${u.id_user}">${escapeHtml(u.nama_lengkap)} (${escapeHtml(u.nama_role || 'Staf')})</option>`)
        .join('');

      const assigneeSelect = document.getElementById('taskAssigneeSelect');
      if (assigneeSelect && users.length > 0) {
        const currentVal = assigneeSelect.value;
        assigneeSelect.innerHTML = userOptionsHtml;
        if (currentVal) assigneeSelect.value = currentVal;
      }

      const eisAssigneeSelect = document.getElementById('eisDirAssigneeSelect');
      if (eisAssigneeSelect && users.length > 0) {
        const currentEisVal = eisAssigneeSelect.value;
        eisAssigneeSelect.innerHTML = userOptionsHtml;
        if (currentEisVal) eisAssigneeSelect.value = currentEisVal;
      }

      const saleSelect = document.getElementById('docSaleSelect');
      if (saleSelect) {
        const currentSale = saleSelect.value;
        saleSelect.innerHTML = `<option value="">-- Tidak terkait invoice --</option>` +
          sales.map((s) => `<option value="${s.id_sale}">${escapeHtml(s.no_invoice)} - ${formatRupiah(s.grand_total)}</option>`).join('');
        if (currentSale) saleSelect.value = currentSale;
      }

      const prodSelect = document.getElementById('kmsProductSelect');
      if (prodSelect) {
        const currentProd = prodSelect.value;
        prodSelect.innerHTML = `<option value="">-- Umum / Non-Produk --</option>` +
          products.map((p) => `<option value="${p.id_produk}">${escapeHtml(p.nama_produk)} (${escapeHtml(p.kode_sku)})</option>`).join('');
        if (currentProd) prodSelect.value = currentProd;
      }
    }

    function renderActiveView() {
      if (activeTab === 'manager') {
        renderManagerView();
      } else if (activeTab === 'tps') {
        renderLowStockBanner();
        renderProducts();
        renderCart();
        renderFullSalesTable();
      } else if (activeTab === 'oas') {
        renderOasDocuments();
      } else if (activeTab === 'kms') {
        renderKmsArticles();
        renderKmsFeedbacks();
      } else if (activeTab === 'dss') {
        renderDssView();
      } else if (activeTab === 'es') {
        renderEsView();
      } else if (activeTab === 'eis') {
        renderEisView();
      }

      const activePanel = document.getElementById(`tab-${activeTab}`);
      if (window.lucide && activePanel && activePanel.querySelector('[data-lucide]')) {
        lucide.createIcons({ root: activePanel });
      }
    }

    function renderManagerView() {
      const kpi = liveState.kpi || {};
      const sales = liveState.data?.sales || [];
      const tasks = liveState.data?.tasks || [];

      document.getElementById('kpiOmzet').textContent = formatRupiah(kpi.tps_total_omzet || 0);
      document.getElementById('kpiTransaksiCount').textContent = `${kpi.tps_total_transaksi || 0} transaksi selesai`;
      document.getElementById('kpiStokKritis').textContent = kpi.tps_stok_kritis || 0;
      document.getElementById('kpiOasSummary').textContent = `${kpi.oas_dokumen_disetujui || 0} / ${kpi.oas_total_dokumen || 0}`;
      document.getElementById('kpiTaskSummary').textContent = `Tugas selesai: ${kpi.oas_tugas_selesai || 0} / ${kpi.oas_total_tugas || 0}`;
      document.getElementById('kpiKmsPublished').textContent = kpi.kms_artikel_published || 0;
      document.getElementById('kpiKmsVerified').textContent = `${kpi.kms_solusi_terverifikasi || 0} solusi terverifikasi`;

      const salesBody = document.getElementById('managerSalesBody');
      if (salesBody) {
        if (sales.length === 0) {
          salesBody.innerHTML = `<tr><td colspan="4" class="py-4 text-center text-slate-400">Belum ada transaksi.</td></tr>`;
        } else {
          salesBody.innerHTML = sales.slice(0, 6).map((s) => `
            <tr class="hover:bg-slate-50">
              <td class="py-2.5 pr-3 font-mono font-semibold text-indigo-700">${escapeHtml(s.no_invoice)}</td>
              <td class="py-2.5 px-3">
                <div class="font-semibold text-slate-800">${escapeHtml(s.pelaku_transaksi || 'User #' + s.id_user)}</div>
                <div class="text-[10px] text-slate-400">${escapeHtml(s.peran_pelaku || 'Pengguna')}</div>
              </td>
              <td class="py-2.5 px-3 text-slate-600">${escapeHtml(s.metode_bayar || '-')}</td>
              <td class="py-2.5 pl-3 text-right font-bold text-slate-900">${formatRupiah(s.grand_total)}</td>
            </tr>
          `).join('');
        }
      }

      const tasksEl = document.getElementById('managerTasksList');
      if (tasksEl) {
        if (tasks.length === 0) {
          tasksEl.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada tugas OAS.</p>`;
        } else {
          tasksEl.innerHTML = tasks.slice(0, 6).map((t) => {
            const badgeColor = t.status_task === 'Selesai'
              ? 'bg-emerald-100 text-emerald-700'
              : 'bg-amber-100 text-amber-800';
            return `
              <div class="p-3 rounded-xl border border-slate-200/80 flex items-center justify-between gap-3 bg-slate-50/50">
                <div class="min-w-0">
                  <p class="font-bold text-slate-800 truncate">${escapeHtml(t.judul_task)}</p>
                  <p class="text-[11px] text-slate-500">Pelaksana: ${escapeHtml(t.pelaksana || 'Staf')} &bull; Tenggat: ${escapeHtml(t.tenggat_waktu || '-')}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 ${badgeColor}">${escapeHtml(t.status_task)}</span>
              </div>
            `;
          }).join('');
        }
      }
    }

    function renderLowStockBanner() {
      const container = document.getElementById('lowStockAlertContainer');
      if (!container) return;
      const products = liveState.data?.products || [];
      const lowStockProducts = products.filter((p) => Number(p.stok) <= 5);

      const lowStockHtml = lowStockProducts && lowStockProducts.length > 0
        ? `
          <div class="no-print mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-300 space-y-2">
            <p class="text-xs font-bold text-amber-900 flex items-center gap-1.5">
              <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
              <span>Otomatisasi TPS &rarr; OAS: Stok Menipis (&le; 5 unit)</span>
            </p>
            <p class="text-[11px] text-amber-800">
              Produk <strong>${lowStockProducts.map((p) => `${escapeHtml(p.nama_produk)} (sisa ${p.stok})`).join(', ')}</strong> mencapai batas minimum.
            </p>
            <button type="button" onclick="autoCreateRestockTasks([${lowStockProducts.map((p) => p.id_produk).join(',')}])" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">
              <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
              <span>Buat Tugas Restock di OAS</span>
            </button>
          </div>
        `
        : '';

      container.innerHTML = lowStockHtml;
    }

    async function autoCreateRestockTasks(productIds) {
      const products = liveState.data?.products || [];
      for (const pid of productIds) {
        const prod = products.find((p) => Number(p.id_produk) === Number(pid));
        if (!prod) continue;
        await fetch(`${API_BASE}/oas/tasks`, {
          method: 'POST',
          headers: apiHeaders(true),
          body: JSON.stringify({
            judul_task: `Restock Produk: ${prod.nama_produk}`,
            deskripsi: `Stok produk ${prod.kode_sku} tersisa ${prod.stok} unit.`,
            ditugaskan_oleh: activeUserId,
            ditugaskan_kepada: activeUserId,
            id_produk: prod.id_produk,
            tenggat_waktu: new Date(Date.now() + 86400000 * 2).toISOString().slice(0, 16)
          })
        });
      }
      showToast('Tugas restock berhasil dikirim ke modul OAS.', 'success');
      syncFromLaravel();
    }

    function renderProducts() {
      const grid = document.getElementById('productCatalogGrid');
      if (!grid) return;
      const query = (document.getElementById('productSearchInput')?.value || '').toLowerCase().trim();
      const products = (liveState.data?.products || []).filter((p) => {
        if (!query) return true;
        return (
          String(p.nama_produk || '').toLowerCase().includes(query) ||
          String(p.kode_sku || '').toLowerCase().includes(query)
        );
      });

      if (products.length === 0) {
        grid.innerHTML = `<p class="text-xs text-slate-400 col-span-2 py-6 text-center">Produk tidak ditemukan.</p>`;
        return;
      }

      grid.innerHTML = products.map((p) => {
        const outOfStock = Number(p.stok) <= 0;
        return `
          <div class="p-3.5 rounded-xl border border-slate-200 hover:border-indigo-300 transition flex flex-col justify-between gap-2.5 bg-white">
            <div>
              <div class="flex items-center justify-between gap-2">
                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600">${escapeHtml(p.kode_sku)}</span>
                <span class="text-[11px] font-semibold ${outOfStock ? 'text-rose-600' : 'text-slate-500'}">Stok: ${Number(p.stok)}</span>
              </div>
              <h3 class="mt-1.5 text-xs font-bold text-slate-900 line-clamp-1">${escapeHtml(p.nama_produk)}</h3>
              <p class="text-[11px] text-slate-400">${escapeHtml(p.nama_kategori || 'Umum')}</p>
            </div>
            <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-slate-100">
              <span class="text-xs font-extrabold text-indigo-700">${formatRupiah(p.harga_jual)}</span>
              <div class="flex items-center gap-1.5">
                <button type="button" onclick="promptRestockProduct(${p.id_produk}, '${escapeJs(p.nama_produk)}')"
                  class="px-2 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200">
                  + Stok
                </button>
                <button type="button" ${outOfStock ? 'disabled' : ''} onclick="addToCart(${p.id_produk})"
                  class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold ${outOfStock ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-indigo-600 hover:bg-indigo-700 text-white'}">
                  + Keranjang
                </button>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    async function promptRestockProduct(productId, productName) {
      const input = prompt(`Masukkan jumlah penambahan stok untuk "${productName}":`, '10');
      if (input === null) return;

      const jumlahTambah = parseInt(input, 10);
      if (isNaN(jumlahTambah) || jumlahTambah <= 0) {
        showToast('Jumlah penambahan stok harus berupa angka lebih dari 0.', 'error');
        return;
      }

      const res = await fetch(`${API_BASE}/tps/products/${productId}/restock`, {
        method: 'PATCH',
        headers: apiHeaders(true),
        body: JSON.stringify({
          id_user: activeUserId,
          jumlah_tambah: jumlahTambah
        })
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast(data.message || 'Stok berhasil ditambahkan.', 'success');
        await Promise.all([syncFromLaravel(), syncDssFromLaravel(), syncEsFromLaravel(), syncEisFromLaravel()]);
      } else {
        showToast(data.message || 'Gagal menambah stok produk.', 'error');
      }
    }

    function addToCart(productId) {
      const product = (liveState.data?.products || []).find((p) => Number(p.id_produk) === Number(productId));
      if (!product) return;

      const existing = cart.find((c) => Number(c.id_produk) === Number(productId));
      if (existing) {
        if (existing.kuantitas + 1 > Number(product.stok)) {
          showToast('Jumlah melebihi stok tersedia.', 'error');
          return;
        }
        existing.kuantitas += 1;
      } else {
        cart.push({
          id_produk: product.id_produk,
          nama_produk: product.nama_produk,
          harga_jual: Number(product.harga_jual),
          stok: Number(product.stok),
          kuantitas: 1
        });
      }
      renderCart();
    }

    function updateCartQty(productId, delta) {
      const idx = cart.findIndex((c) => Number(c.id_produk) === Number(productId));
      if (idx === -1) return;
      const nextQty = cart[idx].kuantitas + delta;
      if (nextQty <= 0) {
        cart.splice(idx, 1);
      } else if (nextQty <= cart[idx].stok) {
        cart[idx].kuantitas = nextQty;
      } else {
        showToast('Stok maksimal tercapai.', 'error');
      }
      renderCart();
    }

    function clearCart() {
      cart = [];
      renderCart();
    }

    function renderCart() {
      const listEl = document.getElementById('cartItemsList');
      if (!listEl) return;

      if (cart.length === 0) {
        listEl.innerHTML = `<p class="text-slate-400 py-6 text-center">Keranjang masih kosong.</p>`;
      } else {
        listEl.innerHTML = cart.map((item) => `
          <div class="py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <p class="font-bold text-slate-800 truncate">${escapeHtml(item.nama_produk)}</p>
              <p class="text-[11px] text-slate-500">${formatRupiah(item.harga_jual)} &times; ${item.kuantitas}</p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <button type="button" onclick="updateCartQty(${item.id_produk}, -1)" class="w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 font-bold">-</button>
              <span class="w-5 text-center font-bold">${item.kuantitas}</span>
              <button type="button" onclick="updateCartQty(${item.id_produk}, 1)" class="w-6 h-6 rounded bg-slate-100 hover:bg-slate-200 font-bold">+</button>
            </div>
          </div>
        `).join('');
      }
      updateCartSummary();
    }

    function updateCartSummary() {
      const subtotal = cart.reduce((sum, item) => sum + item.harga_jual * item.kuantitas, 0);
      const discount = Math.max(0, Number(document.getElementById('checkoutDiscountInput')?.value) || 0);
      const taxable = Math.max(0, subtotal - discount);
      const tax = Math.round(taxable * 0.11);
      const grandTotal = taxable + tax;

      const payInput = document.getElementById('paymentAmountInput');
      if (payInput && (!payInput.value || Number(payInput.value) === 0) && grandTotal > 0) {
        payInput.value = grandTotal;
      }
      const paid = Number(payInput?.value) || 0;
      const change = Math.max(0, paid - grandTotal);

      document.getElementById('cartSubtotalText').textContent = formatRupiah(subtotal);
      document.getElementById('cartTaxText').textContent = formatRupiah(tax);
      document.getElementById('cartGrandTotalText').textContent = formatRupiah(grandTotal);
      document.getElementById('cartChangeText').textContent = formatRupiah(change);
    }

    async function handleCheckoutSubmit(event) {
      event.preventDefault();
      if (cart.length === 0) {
        showToast('Pilih minimal satu produk sebelum checkout.', 'error');
        return;
      }

      const btn = document.getElementById('btnSubmitCheckout');
      if (btn) btn.disabled = true;

      try {
        const payload = {
          id_user: activeUserId,
          metode_bayar: document.getElementById('paymentMethodSelect').value,
          jumlah_bayar: Number(document.getElementById('paymentAmountInput').value) || 0,
          diskon: Number(document.getElementById('checkoutDiscountInput').value) || 0,
          items: cart.map((c) => ({
            id_produk: c.id_produk,
            kuantitas: c.kuantitas
          }))
        };

        const response = await fetch(`${API_BASE}/tps/checkout`, {
          method: 'POST',
          headers: apiHeaders(true),
          body: JSON.stringify(payload)
        });

        const result = await response.json();
        if (!response.ok) {
          throw new Error(result.message || 'Gagal memproses transaksi');
        }

        showToast(`Transaksi ${result.transaction.no_invoice} berhasil!`, 'success');
        cart = [];
        document.getElementById('paymentAmountInput').value = '';
        renderCart();
        await Promise.all([syncFromLaravel(), syncEisFromLaravel()]);
      } catch (err) {
        showToast(err.message, 'error');
      } finally {
        if (btn) btn.disabled = false;
      }
    }

    function renderFullSalesTable() {
      const tbody = document.getElementById('fullSalesTableBody');
      if (!tbody) return;
      const sales = liveState.data?.sales || [];

      if (sales.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="py-4 text-center text-slate-400">Belum ada riwayat transaksi.</td></tr>`;
        return;
      }

      tbody.innerHTML = sales.map((s) => `
        <tr class="hover:bg-slate-50">
          <td class="py-2.5 pr-3 font-mono font-bold text-indigo-700">${escapeHtml(s.no_invoice)}</td>
          <td class="py-2.5 px-3 text-slate-600">${escapeHtml(s.tanggal_transaksi)}</td>
          <td class="py-2.5 px-3 font-medium text-slate-800">${escapeHtml(s.pelaku_transaksi || 'User #' + s.id_user)}</td>
          <td class="py-2.5 px-3 text-slate-600">${escapeHtml(s.metode_bayar || '-')}</td>
          <td class="py-2.5 px-3 text-right font-extrabold text-slate-900">${formatRupiah(s.grand_total)}</td>
          <td class="py-2.5 pl-3 text-right">
            <button type="button" onclick="archiveSaleToOas(${s.id_sale}, '${escapeJs(s.no_invoice)}')"
              class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 font-semibold text-[11px]">
              Arsipkan OAS
            </button>
          </td>
        </tr>
      `).join('');
    }

    async function archiveSaleToOas(idSale, noInvoice) {
      const res = await fetch(`${API_BASE}/oas/documents`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify({
          judul_dokumen: `Laporan Transaksi ${noInvoice}`,
          jenis_dokumen: 'Laporan TPS',
          id_uploader: activeUserId,
          id_sale: idSale
        })
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast(`Invoice ${noInvoice} berhasil diarsipkan ke OAS.`, 'success');
        syncFromLaravel();
      } else {
        showToast(data.message || 'Gagal mengarsipkan transaksi ke OAS.', 'error');
      }
    }

    async function handleCreateDocument(event) {
      event.preventDefault();
      const payload = {
        judul_dokumen: document.getElementById('docTitleInput').value.trim(),
        jenis_dokumen: document.getElementById('docTypeSelect').value,
        id_uploader: activeUserId,
        id_sale: document.getElementById('docSaleSelect').value || null
      };

      const res = await fetch(`${API_BASE}/oas/documents`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      if (res.ok) {
        document.getElementById('docTitleInput').value = '';
        showToast('Dokumen OAS berhasil disimpan.', 'success');
        syncFromLaravel();
      } else {
        const err = await res.json().catch(() => ({}));
        showToast(err.message || 'Gagal menyimpan dokumen OAS.', 'error');
      }
    }

    async function handleCreateTask(event) {
      event.preventDefault();
      const payload = {
        judul_task: document.getElementById('taskTitleInput').value.trim(),
        deskripsi: document.getElementById('taskDescInput').value.trim(),
        ditugaskan_oleh: activeUserId,
        ditugaskan_kepada: Number(document.getElementById('taskAssigneeSelect').value) || activeUserId,
        tenggat_waktu: document.getElementById('taskDeadlineInput').value
      };

      const res = await fetch(`${API_BASE}/oas/tasks`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      if (res.ok) {
        document.getElementById('taskTitleInput').value = '';
        document.getElementById('taskDescInput').value = '';
        showToast('Tugas baru berhasil dibuat.', 'success');
        syncFromLaravel();
      } else {
        const err = await res.json().catch(() => ({}));
        showToast(err.message || 'Gagal membuat tugas.', 'error');
      }
    }

    function renderOasDocuments() {
      const tbody = document.getElementById('oasDocumentsBody');
      if (!tbody) return;
      const docs = liveState.data?.documents || [];
      const isManager = String(window.LARAVEL_CONFIG.authUser?.nama_role || '')
        .toLowerCase()
        .includes('manajer');

      if (docs.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="py-4 text-center text-slate-400">Belum ada dokumen terarsip.</td></tr>`;
        return;
      }

      tbody.innerHTML = docs.map((d) => {
        const docId = d.id_document ?? d.id_dokumen;
        const isPending = d.status_dokumen === 'Menunggu Persetujuan';
        const badgeClass = d.status_dokumen === 'Disetujui'
          ? 'bg-emerald-100 text-emerald-700'
          : d.status_dokumen === 'Ditolak'
            ? 'bg-rose-100 text-rose-700'
            : 'bg-indigo-50 text-indigo-700';

        let actionHtml = `<span class="text-[11px] text-slate-400">-</span>`;
        if (isPending && isManager) {
          actionHtml = `
            <div class="inline-flex items-center gap-1.5">
              <button type="button" onclick="updateOasDocumentStatus(${Number(docId)}, 'Disetujui')"
                class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">
                Setujui
              </button>
              <button type="button" onclick="updateOasDocumentStatus(${Number(docId)}, 'Ditolak')"
                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-[11px]">
                Tolak
              </button>
            </div>
          `;
        } else if (isPending && !isManager) {
          actionHtml = `<span class="text-[10px] italic text-slate-400">Butuh Approval Manajer</span>`;
        }

        return `
          <tr class="hover:bg-slate-50">
            <td class="py-2.5 pr-3 font-mono font-semibold text-indigo-700">${escapeHtml(d.nomor_dokumen)}</td>
            <td class="py-2.5 px-3 font-semibold text-slate-800">${escapeHtml(d.judul_dokumen)}</td>
            <td class="py-2.5 px-3 text-slate-600">${escapeHtml(d.jenis_dokumen)}</td>
            <td class="py-2.5 px-3 text-slate-600">${escapeHtml(d.uploader || 'User #' + d.id_uploader)}</td>
            <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${badgeClass}">${escapeHtml(d.status_dokumen)}</span></td>
            <td class="py-2.5 pl-3 text-right">${actionHtml}</td>
          </tr>
        `;
      }).join('');
    }

    async function updateOasDocumentStatus(docId, newStatus) {
      const res = await fetch(`${API_BASE}/oas/documents/${docId}/status`, {
        method: 'PATCH',
        headers: apiHeaders(true),
        body: JSON.stringify({ status_dokumen: newStatus })
      });

      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast(data.message || `Dokumen berhasil ${newStatus.toLowerCase()}.`, 'success');
        await Promise.all([syncFromLaravel(), syncDssFromLaravel(), syncEsFromLaravel(), syncEisFromLaravel()]);
      } else {
        showToast(data.message || 'Gagal memperbarui status dokumen.', 'error');
      }
    }

    async function handleCreateArticle(event) {
      event.preventDefault();
      const payload = {
        id_kms_category: 1,
        id_author: activeUserId,
        id_produk: document.getElementById('kmsProductSelect').value || null,
        judul_artikel: document.getElementById('kmsTitleInput').value.trim(),
        tipe_pengetahuan: document.getElementById('kmsTypeSelect').value,
        konten_pengetahuan: document.getElementById('kmsContentInput').value.trim()
      };

      const res = await fetch(`${API_BASE}/kms/articles`, {
        method: 'POST',
        headers: apiHeaders(true),
        body: JSON.stringify(payload)
      });

      if (res.ok) {
        document.getElementById('kmsTitleInput').value = '';
        document.getElementById('kmsContentInput').value = '';
        showToast('Artikel KMS berhasil diterbitkan.', 'success');
        syncFromLaravel();
      } else {
        const err = await res.json().catch(() => ({}));
        showToast(err.message || 'Gagal menerbitkan artikel KMS.', 'error');
      }
    }

    function renderKmsArticles() {
      const container = document.getElementById('kmsArticlesList');
      if (!container) return;
      const articles = liveState.data?.articles || [];

      if (articles.length === 0) {
        container.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada artikel KMS.</p>`;
        return;
      }

      container.innerHTML = articles.map((a) => `
        <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded bg-purple-100 text-purple-800">${escapeHtml(a.kode_artikel)} &bull; ${escapeHtml(a.tipe_pengetahuan)}</span>
            <span class="text-[10px] font-semibold text-slate-400">${escapeHtml(a.status_publikasi)}</span>
          </div>
          <h3 class="font-bold text-slate-900">${escapeHtml(a.judul_artikel)}</h3>
          <p class="text-slate-600 line-clamp-2">${escapeHtml(a.konten_pengetahuan)}</p>
          <p class="text-[11px] text-slate-400">Penulis: ${escapeHtml(a.penulis || 'Staf')} ${a.produk_terkait ? '&bull; Produk: ' + escapeHtml(a.produk_terkait) : ''}</p>
        </div>
      `).join('');
    }

    function renderKmsFeedbacks() {
      const container = document.getElementById('kmsFeedbacksList');
      if (!container) return;
      const feedbacks = liveState.data?.feedbacks || [];

      if (feedbacks.length === 0) {
        container.innerHTML = `<p class="text-slate-400 py-4 text-center">Belum ada umpan balik KMS.</p>`;
        return;
      }

      container.innerHTML = feedbacks.map((f) => {
        const verified = Number(f.is_verified_solution) === 1;
        return `
          <div class="p-3 rounded-xl border border-slate-200/80 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <p class="font-semibold text-slate-800">${escapeHtml(f.komentar)}</p>
              <p class="text-[11px] text-slate-400">Oleh ${escapeHtml(f.pemberi_ulasan || 'Pengguna')} &bull; Rating ${f.rating}/5</p>
            </div>
            ${verified
              ? `<span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px] shrink-0">Terverifikasi</span>`
              : `<button type="button" onclick="verifyFeedback(${f.id_feedback})" class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[10px] shrink-0">Verifikasi</button>`
            }
          </div>
        `;
      }).join('');
    }

    async function verifyFeedback(id) {
      const res = await fetch(`${API_BASE}/kms/feedbacks/${id}/verify`, {
        method: 'PATCH',
        headers: apiHeaders()
      });
      const data = await res.json().catch(() => ({}));
      if (res.ok) {
        showToast('Solusi berhasil diverifikasi.', 'success');
        syncFromLaravel();
      } else {
        showToast(data.message || 'Gagal memverifikasi solusi.', 'error');
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) lucide.createIcons();
      const deadlineInput = document.getElementById('taskDeadlineInput');
      if (deadlineInput && !deadlineInput.value) {
        deadlineInput.value = new Date(Date.now() + 86400000).toISOString().slice(0, 16);
      }
      const eisDeadlineInput = document.getElementById('eisDirDeadlineInput');
      if (eisDeadlineInput && !eisDeadlineInput.value) {
        eisDeadlineInput.value = new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 16);
      }

      syncFromLaravel();
      startPolling();

      if (window.Echo) {
        window.Echo.channel('sim-terpadu-live')
          .listen('.data.updated', (event) => {
            showToast(`[Live] ${event.message}`, 'info');
            syncFromLaravel();
          });
      }
    });

    function renderDaftarAnggota() {
      const tbody = document.getElementById('daftarAnggotaBody');
      if (!tbody) return;

      const users = liveState.data?.users || [];
      const sales = liveState.data?.sales || [];

      // Filter khusus role 'Pembeli' (gunakan `users` langsung jika ingin menampilkan semua user)
      const pembeliOnly = users.filter(
        (u) => String(u.nama_role || '').toLowerCase() === 'pembeli'
      );
      const daftarAnggota = pembeliOnly.length > 0 ? pembeliOnly : users;

      if (daftarAnggota.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada data anggota.</td></tr>`;
        return;
      }

      tbody.innerHTML = daftarAnggota.map((anggota) => {
        // Pencocokan: id_anggota (anggota.id_user) === id_pembeli (s.id_user)
        const transaksiPembeli = sales.filter(
          (s) => Number(s.id_user) === Number(anggota.id_user)
        );
        const totalBelanja = transaksiPembeli.reduce(
          (sum, s) => sum + (Number(s.grand_total) || 0),
          0
        );

        return `
          <tr class="hover:bg-slate-50">
            <td class="py-2.5 pr-3 font-mono font-bold text-indigo-700">#${Number(anggota.id_user)}</td>
            <td class="py-2.5 px-3 font-semibold text-slate-800">${escapeHtml(anggota.nama_lengkap)}</td>
            <td class="py-2.5 px-3 text-slate-600">${escapeHtml(anggota.nama_role || 'Pembeli')}</td>
            <td class="py-2.5 px-3 text-center font-mono">${transaksiPembeli.length} trx</td>
            <td class="py-2.5 pl-3 text-right font-bold text-slate-900">${formatRupiah(totalBelanja)}</td>
          </tr>
        `;
      }).join('');
    }
  </script>
  @endverbatim
</body>
</html>