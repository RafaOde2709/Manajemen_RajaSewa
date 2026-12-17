<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

class BarangModel extends Model
{
    protected $table            = 'barang';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'kode_barang',
        'nama_barang',
        'kategori',
        'stok_total',
        'stok_tersedia',
        'kondisi',
        'catatan',
    ];

    public function getAllOrdered(): array
    {
        return $this->builder()
            ->orderBy('nama_barang', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getFiltered(string $search = '', string $kondisi = 'all', string $kategori = 'all'): array
    {
        $builder = $this->builder();

        if ($search !== '') {
            $builder->groupStart()
                ->like('nama_barang', $search)
                ->orLike('kode_barang', $search)
                ->orLike('kategori', $search)
                ->groupEnd();
        }

        if (in_array($kondisi, ['baik', 'rusak_ringan', 'perbaikan'], true)) {
            $builder->where('kondisi', $kondisi);
        }

        if ($kategori !== '' && $kategori !== 'all') {
            $builder->where('kategori', $kategori);
        }

        return $builder->orderBy('nama_barang', 'ASC')->get()->getResultArray();
    }

    public function getOptions(): array
    {
        return $this->select('id, nama_barang, stok_tersedia, stok_total')
            ->orderBy('nama_barang', 'ASC')
            ->findAll();
    }

    public function getActiveBorrowedQty(int $barangId): int
    {
        $row = $this->db->table('peminjaman_aset')
            ->selectSum('jumlah', 'total')
            ->where('barang_id', $barangId)
            ->where('sudah_balik', 'T')
            ->get()
            ->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    public function hasAnyLoanHistory(int $barangId): bool
    {
        return $this->db->table('peminjaman_aset')
            ->where('barang_id', $barangId)
            ->countAllResults() > 0;
    }

    public function getOutOfStock(): array
    {
        return $this->select('id, kode_barang, nama_barang, stok_total')
            ->where('stok_tersedia', 0)
            ->orderBy('nama_barang', 'ASC')
            ->findAll();
    }

    public function updateWithStockLock(int $id, array $payload): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT id FROM barang WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $activeRow = $this->db->query(
                'SELECT COALESCE(SUM(jumlah), 0) AS total FROM peminjaman_aset WHERE barang_id = ? AND sudah_balik = "T"',
                [$id]
            )->getRowArray();
            $sedangDipinjam = (int) ($activeRow['total'] ?? 0);

            $newStokTotal = (int) $payload['stok_total'];
            if ($newStokTotal < $sedangDipinjam) {
                throw new RuntimeException(
                    "Stok total tidak boleh kurang dari jumlah yang sedang dipinjam ({$sedangDipinjam} unit)."
                );
            }

            $this->db->table('barang')
                ->where('id', $id)
                ->update([
                    'kode_barang'   => $payload['kode_barang'],
                    'nama_barang'   => $payload['nama_barang'],
                    'kategori'      => $payload['kategori'],
                    'stok_total'    => $newStokTotal,
                    'stok_tersedia' => $newStokTotal - $sedangDipinjam,
                    'kondisi'       => $payload['kondisi'],
                    'catatan'       => $payload['catatan'],
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function deleteSafe(int $id): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT id FROM barang WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            $activeCount = (int) $this->db->table('peminjaman_aset')
                ->where('barang_id', $id)
                ->where('sudah_balik', 'T')
                ->countAllResults();

            if ($activeCount > 0) {
                throw new RuntimeException('Barang tidak dapat dihapus karena masih sedang dipinjam (status Belum Balik).');
            }

            $historyCount = (int) $this->db->table('peminjaman_aset')
                ->where('barang_id', $id)
                ->countAllResults();

            if ($historyCount > 0) {
                throw new RuntimeException('Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi peminjaman.');
            }

            $this->db->table('barang')->where('id', $id)->delete();
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
