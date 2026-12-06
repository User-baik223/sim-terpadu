<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class CheckRoleLevel
{
    private function resolveLevel(string $roleName): int
    {
        $r = strtolower(trim($roleName));

        if (str_contains($r, 'manajer') || str_contains($r, 'manager') || str_contains($r, 'admin')) {
            return 3;
        }

        if (str_contains($r, 'staf') || str_contains($r, 'staff') || str_contains($r, 'kasir') || str_contains($r, 'karyawan')) {
            return 2;
        }

        return 1;
    }

    public function handle(Request $request, Closure $next, string $minRole = 'user'): Response
    {
        $requiredLevel = $this->resolveLevel($minRole);

        $userId = $request->user()?->id_user
            ?? $request->user()?->id
            ?? $request->header('X-User-Id')
            ?? $request->input('id_user')
            ?? $request->input('id_uploader')
            ?? $request->input('ditugaskan_oleh')
            ?? $request->input('id_author');

        $roleName = $request->user()?->nama_role
            ?? $request->user()?->role
            ?? $request->header('X-User-Role')
            ?? $request->input('role');

        if (!$roleName && $userId && Schema::hasTable('users')) {
            $idCol = Schema::hasColumn('users', 'id_user') ? 'id_user' : 'id';
            $query = DB::table('users')->where("users.{$idCol}", $userId);

            if (Schema::hasTable('roles') && Schema::hasColumn('users', 'id_role')) {
                $roleIdCol = Schema::hasColumn('roles', 'id_role') ? 'id_role' : 'id';
                $query->leftJoin('roles', 'users.id_role', '=', "roles.{$roleIdCol}")
                      ->select('users.*', 'roles.nama_role as resolved_role');
            }

            $user = $query->first();

            if (!$user) {
                return response()->json([
                    'message' => "User dengan ID #{$userId} tidak ditemukan di tabel users.",
                ], 403);
            }

            $roleName = $user->resolved_role ?? $user->nama_role ?? $user->role ?? 'user';
        }

        // Jika frontend belum mengirim identitas user, izinkan akses default
        if (!$roleName) {
            return $next($request);
        }

        $currentLevel = $this->resolveLevel((string) $roleName);

        if ($currentLevel < $requiredLevel) {
            return response()->json([
                'message' => "Akses ditolak. Dibutuhkan minimal '{$minRole}', peran aktif Anda '{$roleName}'.",
            ], 403);
        }

        return $next($request);
    }
}