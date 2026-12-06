<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Mengisi otomatis kolom NOT NULL yang tidak memiliki nilai default
     * agar proses seeding tidak gagal oleh error SQLSTATE 1364.
     */
    private function fillRequiredDefaults(string $table, array $data): array
    {
        $columns = DB::select("DESCRIBE `{$table}`");

        foreach ($columns as $col) {
            $field = $col->Field;
            $isNotNull = ($col->Null === 'NO');
            $hasNoDefault = ($col->Default === null);
            $isAutoInc = str_contains((string) $col->Extra, 'auto_increment');

            if (!$isNotNull || !$hasNoDefault || $isAutoInc || array_key_exists($field, $data)) {
                continue;
            }

            $type = strtolower((string) $col->Type);

            if (str_starts_with($type, 'enum(')) {
                preg_match("/enum\('([^']+)'/", (string) $col->Type, $matches);
                $data[$field] = $matches[1] ?? '';
            } elseif (preg_match('/(int|decimal|float|double)/', $type)) {
                $data[$field] = 1;
            } elseif (str_contains($type, 'datetime') || str_contains($type, 'timestamp')) {
                $data[$field] = now();
            } elseif ($type === 'date') {
                $data[$field] = now()->toDateString();
            } else {
                $data[$field] = strtoupper(substr($field, 0, 4)) . '-' . rand(100, 999);
            }
        }

        return $data;
    }

    private function upsertSafe(string $table, array $uniqueKey, array $values): void
    {
        $merged = $this->fillRequiredDefaults($table, array_merge($uniqueKey, $values));
        foreach (array_keys($uniqueKey) as $key) {
            unset($merged[$key]);
        }
        DB::table($table)->updateOrInsert($uniqueKey, $merged);
    }

    public function run(): void
    {
        // 1. Seed Roles
        if (Schema::hasTable('roles')) {
            $roles = [
                ['id_role' => 1, 'nama_role' => 'Manajer / Admin'],
                ['id_role' => 2, 'nama_role' => 'Kasir / Staf TPS'],
                ['id_role' => 3, 'nama_role' => 'Staf OAS'],
                ['id_role' => 4, 'nama_role' => 'Pembeli / User'],
            ];
            foreach ($roles as $role) {
                $this->upsertSafe('roles', ['id_role' => $role['id_role']], [
                    'nama_role' => $role['nama_role'],
                ]);
            }
        }

        // 2. Seed Departments (menyertakan kode_dept)
        if (Schema::hasTable('departments')) {
            $depts = [
                ['id_department' => 1, 'kode_dept' => 'DEPT-MGT', 'nama_dept' => 'Manajemen & Operasional'],
                ['id_department' => 2, 'kode_dept' => 'DEPT-TPS', 'nama_dept' => 'Penjualan & Kasir (TPS)'],
                ['id_department' => 3, 'kode_dept' => 'DEPT-OAS', 'nama_dept' => 'Administrasi & Arsip (OAS)'],
            ];
            foreach ($depts as $dept) {
                $this->upsertSafe('departments', ['id_department' => $dept['id_department']], [
                    'kode_dept' => $dept['kode_dept'],
                    'nama_dept' => $dept['nama_dept'],
                ]);
            }
        }

        // 3. Seed Users (#1 s.d. #4 sesuai Role Switcher di UI)
        if (Schema::hasTable('users')) {
            $users = [
                [
                    'id_user' => 1,
                    'id_role' => 1,
                    'id_department' => 1,
                    'username' => 'manajer',
                    'nama_lengkap' => 'Budi Santoso (Manajer)',
                    'email' => 'manajer@simterpadu.local',
                    'status_aktif' => 1,
                ],
                [
                    'id_user' => 2,
                    'id_role' => 2,
                    'id_department' => 2,
                    'username' => 'kasir_tps',
                    'nama_lengkap' => 'Siti Aminah (Kasir TPS)',
                    'email' => 'kasir@simterpadu.local',
                    'status_aktif' => 1,
                ],
                [
                    'id_user' => 3,
                    'id_role' => 3,
                    'id_department' => 3,
                    'username' => 'staf_oas',
                    'nama_lengkap' => 'Andi Pratama (Staf OAS)',
                    'email' => 'oas@simterpadu.local',
                    'status_aktif' => 1,
                ],
                [
                    'id_user' => 4,
                    'id_role' => 4,
                    'id_department' => 2,
                    'username' => 'pembeli',
                    'nama_lengkap' => 'Rina Wijaya (Pelanggan)',
                    'email' => 'pembeli@simterpadu.local',
                    'status_aktif' => 1,
                ],
            ];

            foreach ($users as $u) {
                $row = [
                    'username' => $u['username'],
                    'nama_lengkap' => $u['nama_lengkap'],
                    'email' => $u['email'],
                ];
                if (Schema::hasColumn('users', 'id_role')) {
                    $row['id_role'] = $u['id_role'];
                }
                if (Schema::hasColumn('users', 'id_department')) {
                    $row['id_department'] = $u['id_department'];
                }
                if (Schema::hasColumn('users', 'status_aktif')) {
                    $row['status_aktif'] = $u['status_aktif'];
                }
                if (Schema::hasColumn('users', 'password')) {
                    $row['password'] = Hash::make('password123');
                }
                if (Schema::hasColumn('users', 'password_hash')) {
                    $row['password_hash'] = Hash::make('password123');
                }

                $this->upsertSafe('users', ['id_user' => $u['id_user']], $row);
            }
        }

        // 4. Seed Categories & Brands
        if (Schema::hasTable('categories')) {
            $this->upsertSafe('categories', ['id_kategori' => 1], ['nama_kategori' => 'Elektronik & Komputer']);
            $this->upsertSafe('categories', ['id_kategori' => 2], ['nama_kategori' => 'Perlengkapan Kantor']);
        }

        if (Schema::hasTable('brands')) {
            $this->upsertSafe('brands', ['id_brand' => 1], ['nama_brand' => 'Logitech']);
            $this->upsertSafe('brands', ['id_brand' => 2], ['nama_brand' => 'Asus']);
            $this->upsertSafe('brands', ['id_brand' => 3], ['nama_brand' => 'PaperOne']);
        }

        // 5. Seed Sample Products
        if (Schema::hasTable('products')) {
            $sampleProducts = [
                [
                    'kode_sku' => 'SKU-ELK-001',
                    'nama_produk' => 'Mouse Wireless Logitech M331',
                    'id_kategori' => 1,
                    'id_brand' => 1,
                    'harga_beli' => 165000,
                    'harga_jual' => 225000,
                    'stok' => 18,
                ],
                [
                    'kode_sku' => 'SKU-ELK-002',
                    'nama_produk' => 'Laptop Asus Vivobook 14',
                    'id_kategori' => 1,
                    'id_brand' => 2,
                    'harga_beli' => 6800000,
                    'harga_jual' => 7650000,
                    'stok' => 4,
                ],
                [
                    'kode_sku' => 'SKU-ATK-001',
                    'nama_produk' => 'Kertas HVS A4 80gsm (1 Rim)',
                    'id_kategori' => 2,
                    'id_brand' => 3,
                    'harga_beli' => 42000,
                    'harga_jual' => 55000,
                    'stok' => 35,
                ],
            ];

            foreach ($sampleProducts as $p) {
                $row = [
                    'nama_produk' => $p['nama_produk'],
                    'harga_jual' => $p['harga_jual'],
                    'stok' => $p['stok'],
                ];
                if (Schema::hasColumn('products', 'id_kategori')) {
                    $row['id_kategori'] = $p['id_kategori'];
                }
                if (Schema::hasColumn('products', 'id_brand')) {
                    $row['id_brand'] = $p['id_brand'];
                }
                if (Schema::hasColumn('products', 'harga_beli')) {
                    $row['harga_beli'] = $p['harga_beli'];
                }
                if (Schema::hasColumn('products', 'stok_minimum')) {
                    $row['stok_minimum'] = 5;
                }
                if (Schema::hasColumn('products', 'satuan')) {
                    $row['satuan'] = 'Unit';
                }

                $this->upsertSafe('products', ['kode_sku' => $p['kode_sku']], $row);
            }
        }

        // 6. Seed Kategori KMS
        if (Schema::hasTable('knowledge_categories')) {
            $this->upsertSafe('knowledge_categories', ['id_kms_category' => 1], [
                'nama_kategori' => 'SOP & Panduan Operasional',
            ]);
        }
    }
}