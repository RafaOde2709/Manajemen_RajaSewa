<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // Skip seeding if users already exist
        if ($this->db->table('users')->countAll() > 0) {
            return;
        }

        $ownerPassword = (string) env('SEED_OWNER_PASSWORD', '');
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', '');
        if ($ownerPassword === '' || $adminPassword === '') {
            throw new \RuntimeException(
                'SEED_OWNER_PASSWORD dan SEED_ADMIN_PASSWORD wajib diisi di environment sebelum menjalankan DatabaseSeeder.'
            );
        }

        // 1. Seed Users (Owner & Admin)
        $this->db->table('users')->insertBatch([
            [
                'id'            => 1,
                'name'          => 'AHYAR',
                'username'      => 'ahyar',
                'role'          => 'owner',
                'password_hash' => password_hash($ownerPassword, PASSWORD_DEFAULT),
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 2,
                'name'          => 'ADMIN RAJASEWA',
                'username'      => 'admin',
                'role'          => 'admin',
                'password_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // 2. Seed Master Barang (sampel dari daftar aset Samata)
        $this->db->table('barang')->insertBatch([
            [
                'id'            => 1,
                'kode_barang'   => 'RS-001',
                'nama_barang'   => 'SCAFFHOLDING',
                'kategori'      => 'Event / Perkakas',
                'stok_total'    => 2,
                'stok_tersedia' => 0, // 2 unit sedang dipinjam (T)
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 2,
                'kode_barang'   => 'RS-002',
                'nama_barang'   => 'TNW',
                'kategori'      => 'Aksesori',
                'stok_total'    => 2,
                'stok_tersedia' => 2,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 3,
                'kode_barang'   => 'RS-003',
                'nama_barang'   => 'DRONE FIMI',
                'kategori'      => 'Drone',
                'stok_total'    => 1,
                'stok_tersedia' => 1,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 4,
                'kode_barang'   => 'RS-004',
                'nama_barang'   => 'SONY A7 MARK 2',
                'kategori'      => 'Kamera',
                'stok_total'    => 1,
                'stok_tersedia' => 1,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 5,
                'kode_barang'   => 'RS-005',
                'nama_barang'   => 'GO PRO',
                'kategori'      => 'Kamera',
                'stok_total'    => 2,
                'stok_tersedia' => 2,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 6,
                'kode_barang'   => 'RS-006',
                'nama_barang'   => 'BAOFENG',
                'kategori'      => 'Komunikasi',
                'stok_total'    => 6,
                'stok_tersedia' => 6,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'id'            => 7,
                'kode_barang'   => 'RS-007',
                'nama_barang'   => 'CHARGER GO PRO',
                'kategori'      => 'Aksesori',
                'stok_total'    => 2,
                'stok_tersedia' => 2,
                'kondisi'       => 'baik',
                'catatan'       => null,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // 3. Seed Master Peminjam (sampel dari daftar aset Samata)
        $this->db->table('peminjam')->insertBatch([
            [
                'id'         => 1,
                'nama'       => 'TAUFIQ',
                'no_hp'      => null,
                'keterangan' => 'Kru Lapangan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id'         => 2,
                'nama'       => 'PANJI',
                'no_hp'      => null,
                'keterangan' => 'Kru Lapangan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id'         => 3,
                'nama'       => 'KASMIR',
                'no_hp'      => null,
                'keterangan' => 'Kru Lapangan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id'         => 4,
                'nama'       => 'AHYAR (PACE)',
                'no_hp'      => null,
                'keterangan' => 'Tim Samata',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // 4. Seed Transaksi Peminjaman Aset (8 baris sampel Samata)
        $this->db->table('peminjaman_aset')->insertBatch([
            [
                'barang_id'    => 1, // SCAFFHOLDING
                'peminjam_id'  => 1, // TAUFIQ
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'T',
                'validated_by' => null,
                'tgl_balik'    => null,
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 2, // TNW
                'peminjam_id'  => 2, // PANJI
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2024-12-20',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 3, // DRONE FIMI
                'peminjam_id'  => 2, // PANJI
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2024-12-20',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 4, // SONY A7 MARK 2
                'peminjam_id'  => 2, // PANJI
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2024-07-29',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 5, // GO PRO
                'peminjam_id'  => 3, // KASMIR
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2025-07-29',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 6, // BAOFENG
                'peminjam_id'  => 3, // KASMIR
                'jumlah'       => 4,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2025-07-09',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 7, // CHARGER GO PRO
                'peminjam_id'  => 3, // KASMIR
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'Y',
                'validated_by' => 1, // AHYAR
                'tgl_balik'    => '2024-12-29',
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'barang_id'    => 1, // SCAFFHOLDING
                'peminjam_id'  => 4, // AHYAR (PACE)
                'jumlah'       => 1,
                'tgl_pinjam'   => null,
                'sudah_balik'  => 'T',
                'validated_by' => null,
                'tgl_balik'    => null,
                'catatan'      => null,
                'created_by'   => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);
    }
}
