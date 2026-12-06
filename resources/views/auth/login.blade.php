<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>Login Multi-User — SIM-TERPADU</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
    body {
      font-family: 'Inter', sans-serif;
    }
  </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased flex items-center justify-center p-4 selection:bg-indigo-600 selection:text-white">
  <div class="w-full max-w-md space-y-5">
    <!-- Brand Header -->
    <div class="text-center space-y-2">
      <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center mx-auto shadow-md shadow-indigo-600/20">
        <i data-lucide="layers" class="w-6 h-6"></i>
      </div>
      <div>
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900">SIM-TERPADU</h1>
        <p class="text-xs text-slate-500">TPS &bull; OAS &bull; KMS &bull; DSS &bull; ES &bull; EIS</p>
      </div>
    </div>

    <!-- Login Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-7 space-y-5">
      <div class="space-y-1">
        <h2 class="text-base font-bold text-slate-900">Masuk ke Sistem</h2>
        <p class="text-xs text-slate-500">Gunakan akun sesuai level akses (Manajer/Admin, Staf TPS, Staf OAS, atau Pembeli).</p>
      </div>

      <!-- Alert Gagal / Validasi / Logout -->
      @if (session('error'))
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center gap-2">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
          <span>{{ session('error') }}</span>
        </div>
      @endif

      @if (session('success'))
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold flex items-center gap-2">
          <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
          <span>{{ session('success') }}</span>
        </div>
      @endif

      @if ($errors->any())
        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold space-y-1">
          @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
          @endforeach
        </div>
      @endif

      <!-- Form Login -->
      <form action="{{ route('login.post') }}" method="POST" class="space-y-4 text-xs">
        @csrf

        <div>
          <label for="username" class="block font-semibold text-slate-700 mb-1.5">Username atau Email</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
              <i data-lucide="user" class="w-4 h-4"></i>
            </span>
            <input
              type="text"
              id="username"
              name="username"
              value="{{ old('username') }}"
              required
              autofocus
              placeholder="Masukkan username..."
              class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-medium text-slate-900"
            />
          </div>
        </div>

        <div>
          <label for="password" class="block font-semibold text-slate-700 mb-1.5">Password</label>
          <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
              <i data-lucide="lock" class="w-4 h-4"></i>
            </span>
            <input
              type="password"
              id="password"
              name="password"
              required
              placeholder="Masukkan password..."
              class="w-full pl-9 pr-10 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 font-medium text-slate-900"
            />
            <button
              type="button"
              onclick="togglePassword()"
              title="Tampilkan/Sembunyikan Password"
              class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600"
            >
              <i id="eyeIcon" data-lucide="eye" class="w-4 h-4"></i>
            </button>
          </div>
        </div>

        <button
          type="submit"
          class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition flex items-center justify-center gap-2"
        >
          <i data-lucide="log-in" class="w-4 h-4"></i>
          <span>LOGIN</span>
        </button>
      </form>

      <!-- Referensi Akun Multi-User dari Database -->
      @if (isset($sampleUsers) && count($sampleUsers) > 0)
        <div class="pt-4 border-t border-slate-100 space-y-2">
          <p class="text-[11px] font-semibold text-slate-500">Klik akun terdaftar untuk isi otomatis username:</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
            @foreach ($sampleUsers as $u)
              <button
                type="button"
                onclick="fillUsername('{{ $u->username ?? $u->email }}')"
                class="text-left px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-indigo-50 border border-slate-200/80 hover:border-indigo-200 transition"
              >
                <div class="text-[11px] font-bold text-slate-800 truncate">{{ $u->nama_lengkap }}</div>
                <div class="text-[10px] text-indigo-600 font-mono">
                  {{ $u->username ?? $u->email }} &bull; {{ $u->nama_role ?? 'User' }}
                </div>
              </button>
            @endforeach
          </div>
        </div>
      @endif
    </div>

    <p class="text-center text-[11px] text-slate-400">
      Autentikasi Multi-User Terpadu &bull; <code class="text-slate-600">db_tps_oas_kms</code>
    </p>
  </div>

  <script>
    if (window.lucide) lucide.createIcons();

    function togglePassword() {
      const input = document.getElementById('password');
      const icon = document.getElementById('eyeIcon');
      if (!input || !icon) return;

      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      icon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
      if (window.lucide) lucide.createIcons();
    }

    function fillUsername(username) {
      const userField = document.getElementById('username');
      const passField = document.getElementById('password');
      if (userField) userField.value = username;
      if (passField) passField.focus();
    }
  </script>
</body>
</html>