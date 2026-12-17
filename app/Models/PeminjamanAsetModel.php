<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

class PeminjamanAsetModel extends Model
{
    protected $table            = 'peminjaman_aset';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'barang_id',
        'peminjam_id',
        'jumlah',
        'tgl_pinjam',
        'sudah_balik',
        'validated_by',
        'tgl_balik',
        'catatan',
        'created_by',
    ];

    public function getSummary(): array
    {
        $row = $this->db->table('peminjaman_aset')
            ->select('
                SUM(CASE WHEN sudah_balik = "T" THEN 1 ELSE 0 END) AS belum_balik,
                SUM(CASE WHEN sudah_balik = "Y" THEN 1 ELSE 0 END) AS sudah_balik,
                SUM(CASE WHEN sudah_balik = "T" THEN jumlah ELSE 0 END) AS total_unit_keluar
            ')
            ->get()
            ->getRowArray();

        $totalJenisBarang = $this->db->table('barang')->countAllResults();

        return [
            'belum_balik'        => (int) ($row['belum_balik'] ?? 0),
            'sudah_balik'        => (int) ($row['sudah_balik'] ?? 0),
            'total_unit_keluar'  => (int) ($row['total_unit_keluar'] ?? 0),
            'total_jenis_barang' => (int) $totalJenisBarang,
        ];
    }

    public function getPaginatedWithRelations(string $search = '', string $status = 'all', int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $countBuilder = $this->db->table('peminjaman_aset pa')
            ->join('barang b', 'b.id = pa.barang_id', 'inner')
            ->join('peminjam pm', 'pm.id = pa.peminjam_id', 'inner');

        if ($search !== '') {
            $countBuilder->groupStart()
                ->like('b.nama_barang', $search)
                ->orLike('pm.nama', $search)
                ->orLike('pa.catatan', $search)
                ->groupEnd();
        }

        if (in_array($status, ['T', 'Y'], true)) {
            $countBuilder->where('pa.sudah_balik', $status);
        }

        $total      = (int) $countBuilder->countAllResults();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $builder = $this->db->table('peminjaman_aset pa')
            ->select('
                pa.id,
                pa.barang_id,
                b.nama_barang,
                pa.peminjam_id,
                pm.nama AS nama_peminjam,
                pa.jumlah,
                pa.tgl_pinjam,
                pa.sudah_balik,
                u.name AS validator_name,
                pa.tgl_balik,
                pa.catatan
            ')
            ->join('barang b', 'b.id = pa.barang_id', 'inner')
            ->join('peminjam pm', 'pm.id = pa.peminjam_id', 'inner')
            ->join('users u', 'u.id = pa.validated_by', 'left');

        if ($search !== '') {
            $builder->groupStart()
                ->like('b.nama_barang', $search)
                ->orLike('pm.nama', $search)
                ->orLike('pa.catatan', $search)
                ->groupEnd();
        }

        if (in_array($status, ['T', 'Y'], true)) {
            $builder->where('pa.sudah_balik', $status);
        }

        $items = $builder
            ->orderBy('pa.sudah_balik', 'ASC')
            ->orderBy('pa.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return [
            'items'      => $items,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
                'from'        => $total > 0 ? $offset + 1 : 0,
                'to'          => $total > 0 ? $offset + count($items) : 0,
            ],
        ];
    }

    public function getListWithRelations(string $search = '', string $status = 'all'): array
    {
        return $this->getPaginatedWithRelations($search, $status, 1, 100)['items'];
    }

    public function createWithStock(array $payload): int
    {
        $this->db->transBegin();

        try {
            $barang = $this->db->query(
                'SELECT id, nama_barang, stok_tersedia FROM barang WHERE id = ? FOR UPDATE',
                [(int) $payload['barang_id']]
            )->getRowArray();

            if (! $barang) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $jumlah = (int) $payload['jumlah'];
            if ($jumlah < 1) {
                throw new RuntimeException('Jumlah pinjam minimal 1.');
            }

            if ((int) $barang['stok_tersedia'] < $jumlah) {
                throw new RuntimeException(
                    "Stok tersedia untuk {$barang['nama_barang']} hanya {$barang['stok_tersedia']} unit."
                );
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('peminjaman_aset')->insert([
                'barang_id'    => (int) $payload['barang_id'],
                'peminjam_id'  => (int) $payload['peminjam_id'],
                'jumlah'       => $jumlah,
                'tgl_pinjam'   => $payload['tgl_pinjam'] ?: null,
                'sudah_balik'  => 'T',
                'validated_by' => null,
                'tgl_balik'    => null,
                'catatan'      => $payload['catatan'] ?: null,
                'created_by'   => (int) $payload['created_by'],
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $insertId = (int) $this->db->insertID();

            $this->db->table('barang')
                ->where('id', (int) $payload['barang_id'])
                ->set('stok_tersedia', 'stok_tersedia - ' . $jumlah, false)
                ->set('updated_at', $now)
                ->update();

            $this->db->transCommit();
            return $insertId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function updateWithStock(int $id, array $payload): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT * FROM peminjaman_aset WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Data peminjaman tidak ditemukan.');
            }

            $newBarangId = (int) $payload['barang_id'];
            $newJumlah   = (int) $payload['jumlah'];
            $now         = date('Y-m-d H:i:s');

            if ($newJumlah < 1) {
                throw new RuntimeException('Jumlah pinjam minimal 1.');
            }

            if ($existing['sudah_balik'] === 'Y') {
                // Transaksi sudah selesai: jaga integritas stok dengan melarang ubah barang/jumlah
                if ($newBarangId !== (int) $existing['barang_id'] || $newJumlah !== (int) $existing['jumlah']) {
                    throw new RuntimeException(
                        'Barang dan jumlah tidak bisa diubah karena sudah divalidasi balik. Batalkan validasi terlebih dahulu jika ingin mengubahnya.'
                    );
                }

                $newTglPinjam = (string) ($payload['tgl_pinjam'] ?? '');
                if ($newTglPinjam !== '' && ! empty($existing['tgl_balik']) && $newTglPinjam > (string) $existing['tgl_balik']) {
                    throw new RuntimeException(
                        'Tanggal pinjam tidak boleh lebih lambat dari tanggal balik.'
                    );
                }
            } else {
                $oldBarangId = (int) $existing['barang_id'];
                $lockIds     = array_values(array_unique([$oldBarangId, $newBarangId]));
                sort($lockIds, SORT_NUMERIC);

                $lockedRows = [];
                foreach ($lockIds as $lockId) {
                    $row = $this->db->query(
                        'SELECT id, nama_barang, stok_total, stok_tersedia FROM barang WHERE id = ? FOR UPDATE',
                        [$lockId]
                    )->getRowArray();
                    if ($row) {
                        $lockedRows[$lockId] = $row;
                    }
                }

                if (! isset($lockedRows[$newBarangId])) {
                    throw new RuntimeException('Barang tujuan tidak ditemukan.');
                }

                // Kembalikan stok lama terlebih dahulu (terbatas oleh stok_total)
                $this->db->table('barang')
                    ->where('id', $oldBarangId)
                    ->set('stok_tersedia', 'LEAST(stok_total, stok_tersedia + ' . (int) $existing['jumlah'] . ')', false)
                    ->set('updated_at', $now)
                    ->update();

                // Hitung ketersediaan aktual barang target setelah pengembalian stok lama
                $targetBarang = $this->db->query(
                    'SELECT id, nama_barang, stok_tersedia FROM barang WHERE id = ? FOR UPDATE',
                    [$newBarangId]
                )->getRowArray();

                if ((int) $targetBarang['stok_tersedia'] < $newJumlah) {
                    throw new RuntimeException(
                        "Stok tersedia untuk {$targetBarang['nama_barang']} hanya {$targetBarang['stok_tersedia']} unit."
                    );
                }

                $this->db->table('barang')
                    ->where('id', $newBarangId)
                    ->set('stok_tersedia', 'stok_tersedia - ' . $newJumlah, false)
                    ->set('updated_at', $now)
                    ->update();
            }

            $this->db->table('peminjaman_aset')
                ->where('id', $id)
                ->update([
                    'barang_id'   => $newBarangId,
                    'peminjam_id' => (int) $payload['peminjam_id'],
                    'jumlah'      => $newJumlah,
                    'tgl_pinjam'  => $payload['tgl_pinjam'] ?: null,
                    'catatan'     => $payload['catatan'] ?: null,
                    'updated_at'  => $now,
                ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function validateReturn(int $id, int $validatorId, string $tglBalik, ?string $catatan): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT * FROM peminjaman_aset WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Data peminjaman tidak ditemukan.');
            }

            if ($existing['sudah_balik'] === 'Y') {
                throw new RuntimeException('Transaksi ini sudah divalidasi balik sebelumnya.');
            }

            if (! empty($existing['tgl_pinjam']) && $tglBalik < (string) $existing['tgl_pinjam']) {
                throw new RuntimeException('Tanggal balik tidak boleh lebih awal dari tanggal pinjam.');
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('peminjaman_aset')
                ->where('id', $id)
                ->update([
                    'sudah_balik'  => 'Y',
                    'validated_by' => $validatorId,
                    'tgl_balik'    => $tglBalik,
                    'catatan'      => $catatan !== '' ? $catatan : $existing['catatan'],
                    'updated_at'   => $now,
                ]);

            $this->db->table('barang')
                ->where('id', (int) $existing['barang_id'])
                ->set('stok_tersedia', 'LEAST(stok_total, stok_tersedia + ' . (int) $existing['jumlah'] . ')', false)
                ->set('updated_at', $now)
                ->update();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function cancelReturn(int $id): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT * FROM peminjaman_aset WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Data peminjaman tidak ditemukan.');
            }

            if ($existing['sudah_balik'] !== 'Y') {
                throw new RuntimeException('Transaksi ini memang berstatus Belum Balik.');
            }

            $barang = $this->db->query(
                'SELECT id, nama_barang, stok_tersedia FROM barang WHERE id = ? FOR UPDATE',
                [(int) $existing['barang_id']]
            )->getRowArray();

            if (! $barang || (int) $barang['stok_tersedia'] < (int) $existing['jumlah']) {
                throw new RuntimeException(
                    'Stok tersedia saat ini tidak mencukupi untuk membatalkan validasi balik.'
                );
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('peminjaman_aset')
                ->where('id', $id)
                ->update([
                    'sudah_balik'  => 'T',
                    'validated_by' => null,
                    'tgl_balik'    => null,
                    'updated_at'   => $now,
                ]);

            $this->db->table('barang')
                ->where('id', (int) $existing['barang_id'])
                ->set('stok_tersedia', 'stok_tersedia - ' . (int) $existing['jumlah'], false)
                ->set('updated_at', $now)
                ->update();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function deleteWithStock(int $id): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT * FROM peminjaman_aset WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Data peminjaman tidak ditemukan.');
            }

            if ($existing['sudah_balik'] === 'T') {
                $this->db->table('barang')
                    ->where('id', (int) $existing['barang_id'])
                    ->set('stok_tersedia', 'LEAST(stok_total, stok_tersedia + ' . (int) $existing['jumlah'] . ')', false)
                    ->set('updated_at', date('Y-m-d H:i:s'))
                    ->update();
            }

            $this->db->table('peminjaman_aset')->where('id', $id)->delete();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
