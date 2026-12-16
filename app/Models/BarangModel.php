<?php

namespace App\Models;

use CodeIgniter\Model;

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
}
