<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login (auth/login.blade.php).
     */
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('auth_user')) {
            return redirect()->route('dashboard');
        }

        $sampleUsers = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->select('users.*', 'roles.nama_role')
            ->orderBy('users.id_user')
            ->limit(6)
            ->get();

        return view('auth.login', [
            'sampleUsers' => $sampleUsers,
        ]);
    }

    /**
     * Memproses login multi-user dan menyimpan level/role ke session.
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($validated['username']);
        $plainPassword = $validated['password'];

        $hasUsername = Schema::hasColumn('users', 'username');
        $hasEmail = Schema::hasColumn('users', 'email');

        $user = DB::table('users')
            ->leftJoin('roles', 'users.id_role', '=', 'roles.id_role')
            ->select('users.*', 'roles.nama_role')
            ->where(function ($query) use ($loginInput, $hasUsername, $hasEmail) {
                if ($hasUsername) {
                    $query->where('users.username', $loginInput);
                }
                if ($hasEmail) {
                    $hasUsername
                        ? $query->orWhere('users.email', $loginInput)
                        : $query->where('users.email', $loginInput);
                }
            })
            ->first();

        if (!$user || !$this->verifyPassword($plainPassword, (string) ($user->password ?? ''))) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username dan Password tidak sesuai!');
        }

        $request->session()->regenerate();
        $request->session()->put('auth_user', [
            'id_user' => (int) $user->id_user,
            'nama_lengkap' => $user->nama_lengkap ?? $user->username ?? 'Pengguna',
            'username' => $user->username ?? $user->email ?? '',
            'id_role' => (int) ($user->id_role ?? 4),
            'nama_role' => $user->nama_role ?? 'User',
        ]);

        if (Schema::hasTable('logs')) {
            DB::table('logs')->insert([
                'id_user' => (int) $user->id_user,
                'aksi' => 'USER_LOGIN',
                'keterangan' => "Login berhasil sebagai {$user->nama_lengkap} ({$user->nama_role}).",
                'waktu_log' => now(),
            ]);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Menghapus session dan mengarahkan kembali ke halaman login.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('auth_user');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil logout dari sistem.');
    }

    /**
     * Mendukung pengecekan password Bcrypt/Argon2, MD5, maupun plain text seeder.
     */
    private function verifyPassword(string $plain, string $stored): bool
    {
        if ($stored === '') {
            return false;
        }

        if (
            str_starts_with($stored, '$2y$') ||
            str_starts_with($stored, '$2a$') ||
            str_starts_with($stored, '$argon2')
        ) {
            return Hash::check($plain, $stored);
        }

        return hash_equals($stored, $plain) || hash_equals($stored, md5($plain));
    }
}