<?php

namespace App\Models;

use CodeIgniter\Model;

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
}
