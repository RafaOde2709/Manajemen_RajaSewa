<?php

namespace App\Controllers;

use App\Models\BarangModel;

class BarangController extends BaseController
{
    public function index()
    {
        $search   = trim((string) $this->request->getGet('search'));
        $kondisi  = (string) ($this->request->getGet('kondisi') ?? 'all');
        $kategori = trim((string) ($this->request->getGet('kategori') ?? 'all'));

        if (! in_array($kondisi, ['all', 'baik', 'rusak_ringan', 'perbaikan'], true)) {
            $kondisi = 'all';
        }
        if ($kategori === '') {
            $kategori = 'all';
        }

        $barangModel = new BarangModel();
        $allBarang   = $barangModel->getAllOrdered();

        $kategoriMap = [];
        foreach ($allBarang as $row) {
            $kat = trim((string) ($row['kategori'] ?? ''));
            if ($kat !== '') {
                $kategoriMap[$kat] = true;
            }
        }
        $kategoriOptions = array_keys($kategoriMap);
        sort($kategoriOptions, SORT_NATURAL | SORT_FLAG_CASE);

        return view('barang/index', [
            'title'            => 'Master Barang - RajaSewa',
            'user'             => session()->get('user'),
            'filters'          => [
                'search'   => $search,
                'kondisi'  => $kondisi,
                'kategori' => $kategori,
            ],
            'kategori_options' => $kategoriOptions,
            'barang_list'      => $allBarang,
        ]);
    }

    public function store()
    {
        $rules = [
            'kode_barang' => 'permit_empty|max_length[30]|is_unique[barang.kode_barang]',
            'nama_barang' => 'required|max_length[150]',
            'kategori'    => 'permit_empty|max_length[80]',
            'stok_total'  => 'required|integer|greater_than_equal_to[1]',
            'kondisi'     => 'required|in_list[baik,rusak_ringan,perbaikan]',
            'catatan'     => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-barang-create')
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal menambah barang. Periksa isian form.');
        }

        $kode      = trim((string) $this->request->getPost('kode_barang'));
        $stokTotal = (int) $this->request->getPost('stok_total');

        $barangModel = new BarangModel();
        $barangModel->insert([
            'kode_barang'   => $kode !== '' ? strtoupper($kode) : null,
            'nama_barang'   => strtoupper(trim((string) $this->request->getPost('nama_barang'))),
            'kategori'      => trim((string) $this->request->getPost('kategori')) ?: null,
            'stok_total'    => $stokTotal,
            'stok_tersedia' => $stokTotal,
            'kondisi'       => (string) $this->request->getPost('kondisi'),
            'catatan'       => trim((string) $this->request->getPost('catatan')) ?: null,
        ]);

        return redirect()->to('/barang')->with('success', 'Barang baru berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $barangModel = new BarangModel();
        $existing    = $barangModel->find($id);

        if (! $existing) {
            return redirect()->to('/barang')->with('error', 'Barang tidak ditemukan.');
        }

        $rules = [
            'kode_barang' => "permit_empty|max_length[30]|is_unique[barang.kode_barang,id,{$id}]",
            'nama_barang' => 'required|max_length[150]',
            'kategori'    => 'permit_empty|max_length[80]',
            'stok_total'  => 'required|integer|greater_than_equal_to[1]',
            'kondisi'     => 'required|in_list[baik,rusak_ringan,perbaikan]',
            'catatan'     => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-barang-edit')
                ->with('modal_action', base_url('barang/update/' . $id))
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal memperbarui barang. Periksa isian form.');
        }

        $newStokTotal  = (int) $this->request->getPost('stok_total');
        $sedangDipinjam = $barangModel->getActiveBorrowedQty($id);

        if ($newStokTotal < $sedangDipinjam) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-barang-edit')
                ->with('modal_action', base_url('barang/update/' . $id))
                ->with('errors', ['stok_total' => "Minimal {$sedangDipinjam} unit karena sedang dipinjam."])
                ->with('error', "Stok total tidak boleh kurang dari jumlah yang sedang dipinjam ({$sedangDipinjam} unit).");
        }

        $kode = trim((string) $this->request->getPost('kode_barang'));

        $barangModel->update($id, [
            'kode_barang'   => $kode !== '' ? strtoupper($kode) : null,
            'nama_barang'   => strtoupper(trim((string) $this->request->getPost('nama_barang'))),
            'kategori'      => trim((string) $this->request->getPost('kategori')) ?: null,
            'stok_total'    => $newStokTotal,
            'stok_tersedia' => $newStokTotal - $sedangDipinjam,
            'kondisi'       => (string) $this->request->getPost('kondisi'),
            'catatan'       => trim((string) $this->request->getPost('catatan')) ?: null,
        ]);

        return redirect()->to('/barang')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $barangModel = new BarangModel();
        $existing    = $barangModel->find($id);

        if (! $existing) {
            return redirect()->to('/barang')->with('error', 'Barang tidak ditemukan.');
        }

        if ($barangModel->getActiveBorrowedQty($id) > 0) {
            return redirect()->to('/barang')
                ->with('error', 'Barang tidak dapat dihapus karena masih sedang dipinjam (status Belum Balik).');
        }

        if ($barangModel->hasAnyLoanHistory($id)) {
            return redirect()->to('/barang')
                ->with('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi peminjaman.');
        }

        $barangModel->delete($id);

        return redirect()->to('/barang')->with('success', 'Barang berhasil dihapus.');
    }
}
