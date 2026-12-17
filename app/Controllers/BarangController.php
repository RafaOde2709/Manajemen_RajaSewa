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
            'stok_total'  => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[100000]',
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
            'stok_total'  => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[100000]',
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

        $newStokTotal = (int) $this->request->getPost('stok_total');
        $kode         = trim((string) $this->request->getPost('kode_barang'));

        try {
            $barangModel->updateWithStockLock($id, [
                'kode_barang' => $kode !== '' ? strtoupper($kode) : null,
                'nama_barang' => strtoupper(trim((string) $this->request->getPost('nama_barang'))),
                'kategori'    => trim((string) $this->request->getPost('kategori')) ?: null,
                'stok_total'  => $newStokTotal,
                'kondisi'     => (string) $this->request->getPost('kondisi'),
                'catatan'     => trim((string) $this->request->getPost('catatan')) ?: null,
            ]);
        } catch (\RuntimeException $e) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-barang-edit')
                ->with('modal_action', base_url('barang/update/' . $id))
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'BarangController::update failed: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-barang-edit')
                ->with('modal_action', base_url('barang/update/' . $id))
                ->with('error', 'Terjadi kesalahan sistem saat memperbarui barang.');
        }

        return redirect()->to('/barang')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        try {
            $barangModel = new BarangModel();
            $barangModel->deleteSafe($id);
        } catch (\RuntimeException $e) {
            return redirect()->to('/barang')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'BarangController::delete failed: {msg}', ['msg' => $e->getMessage()]);

            return redirect()->to('/barang')->with('error', 'Terjadi kesalahan sistem saat menghapus barang.');
        }

        return redirect()->to('/barang')->with('success', 'Barang berhasil dihapus.');
    }
}
