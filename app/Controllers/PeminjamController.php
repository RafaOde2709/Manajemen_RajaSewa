<?php

namespace App\Controllers;

use App\Models\PeminjamModel;

class PeminjamController extends BaseController
{
    public function index()
    {
        $search        = trim((string) $this->request->getGet('search'));
        $peminjamModel = new PeminjamModel();

        return view('peminjam/index', [
            'title'         => 'Master Peminjam - RajaSewa',
            'user'          => session()->get('user'),
            'filters'       => [
                'search' => $search,
            ],
            'peminjam_list' => $peminjamModel->getFilteredWithLoanCount($search),
        ]);
    }

    public function store()
    {
        $rules = [
            'nama'       => 'required|max_length[100]',
            'no_hp'      => 'permit_empty|max_length[25]',
            'keterangan' => 'permit_empty|max_length[150]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-peminjam-create')
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal menambah peminjam. Periksa isian form.');
        }

        $peminjamModel = new PeminjamModel();
        $peminjamModel->insert([
            'nama'       => strtoupper(trim((string) $this->request->getPost('nama'))),
            'no_hp'      => trim((string) $this->request->getPost('no_hp')) ?: null,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
        ]);

        return redirect()->to('/peminjam')->with('success', 'Data peminjam berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $peminjamModel = new PeminjamModel();
        $existing      = $peminjamModel->find($id);

        if (! $existing) {
            return redirect()->to('/peminjam')->with('error', 'Data peminjam tidak ditemukan.');
        }

        $rules = [
            'nama'       => 'required|max_length[100]',
            'no_hp'      => 'permit_empty|max_length[25]',
            'keterangan' => 'permit_empty|max_length[150]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-peminjam-edit')
                ->with('modal_action', base_url('peminjam/update/' . $id))
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal memperbarui peminjam. Periksa isian form.');
        }

        $peminjamModel->update($id, [
            'nama'       => strtoupper(trim((string) $this->request->getPost('nama'))),
            'no_hp'      => trim((string) $this->request->getPost('no_hp')) ?: null,
            'keterangan' => trim((string) $this->request->getPost('keterangan')) ?: null,
        ]);

        return redirect()->to('/peminjam')->with('success', 'Data peminjam berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $peminjamModel = new PeminjamModel();
        $existing      = $peminjamModel->find($id);

        if (! $existing) {
            return redirect()->to('/peminjam')->with('error', 'Data peminjam tidak ditemukan.');
        }

        if ($peminjamModel->getActiveLoanCount($id) > 0) {
            return redirect()->to('/peminjam')
                ->with('error', 'Peminjam tidak dapat dihapus karena masih memiliki aset berstatus Belum Balik.');
        }

        if ($peminjamModel->hasAnyLoanHistory($id)) {
            return redirect()->to('/peminjam')
                ->with('error', 'Peminjam tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        }

        $peminjamModel->delete($id);

        return redirect()->to('/peminjam')->with('success', 'Data peminjam berhasil dihapus.');
    }
}
