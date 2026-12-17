<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

class PeminjamModel extends Model
{
    protected $table            = 'peminjam';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = ['nama', 'no_hp', 'keterangan'];

    public function getFilteredWithLoanCount(string $search = ''): array
    {
        $builder = $this->db->table('peminjam p')
            ->select('p.*, COALESCE(SUM(CASE WHEN pa.sudah_balik = "T" THEN 1 ELSE 0 END), 0) AS sedang_pinjam_count')
            ->join('peminjaman_aset pa', 'pa.peminjam_id = p.id', 'left')
            ->groupBy('p.id');

        if ($search !== '') {
            $builder->groupStart()
                ->like('p.nama', $search)
                ->orLike('p.no_hp', $search)
                ->orLike('p.keterangan', $search)
                ->groupEnd();
        }

        return $builder->orderBy('p.nama', 'ASC')->get()->getResultArray();
    }

    public function getOptions(): array
    {
        return $this->select('id, nama')
            ->orderBy('nama', 'ASC')
            ->findAll();
    }

    public function getActiveLoanCount(int $peminjamId): int
    {
        return $this->db->table('peminjaman_aset')
            ->where('peminjam_id', $peminjamId)
            ->where('sudah_balik', 'T')
            ->countAllResults();
    }

    public function hasAnyLoanHistory(int $peminjamId): bool
    {
        return $this->db->table('peminjaman_aset')
            ->where('peminjam_id', $peminjamId)
            ->countAllResults() > 0;
    }

    public function getActiveHolders(): array
    {
        return $this->db->table('peminjam p')
            ->select('p.id, p.nama, COUNT(pa.id) AS active_tx, SUM(pa.jumlah) AS total_unit')
            ->join('peminjaman_aset pa', 'pa.peminjam_id = p.id', 'inner')
            ->where('pa.sudah_balik', 'T')
            ->groupBy('p.id')
            ->orderBy('total_unit', 'DESC')
            ->orderBy('p.nama', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function deleteSafe(int $id): void
    {
        $this->db->transBegin();

        try {
            $existing = $this->db->query(
                'SELECT id FROM peminjam WHERE id = ? FOR UPDATE',
                [$id]
            )->getRowArray();

            if (! $existing) {
                throw new RuntimeException('Data peminjam tidak ditemukan.');
            }

            $activeCount = (int) $this->db->table('peminjaman_aset')
                ->where('peminjam_id', $id)
                ->where('sudah_balik', 'T')
                ->countAllResults();

            if ($activeCount > 0) {
                throw new RuntimeException('Peminjam tidak dapat dihapus karena masih memiliki aset berstatus Belum Balik.');
            }

            $historyCount = (int) $this->db->table('peminjaman_aset')
                ->where('peminjam_id', $id)
                ->countAllResults();

            if ($historyCount > 0) {
                throw new RuntimeException('Peminjam tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
            }

            $this->db->table('peminjam')->where('id', $id)->delete();
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
