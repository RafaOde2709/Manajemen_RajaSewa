<?php

namespace App\Controllers;

use App\Models\PeminjamanAsetModel;

class PeminjamanController extends BaseController
{
    public function store()
    {
        $rules = [
            'barang_id'   => 'required|integer|is_not_unique[barang.id]',
            'peminjam_id' => 'required|integer|is_not_unique[peminjam.id]',
            'jumlah'      => 'required|integer|greater_than_equal_to[1]',
            'tgl_pinjam'  => 'permit_empty|valid_date[Y-m-d]',
            'catatan'     => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-pinjam-create')
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal mencatat aset keluar. Periksa isian form.');
        }

        $user = session()->get('user');

        try {
            $model = new PeminjamanAsetModel();
            $newId = $model->createWithStock([
                'barang_id'   => (int) $this->request->getPost('barang_id'),
                'peminjam_id' => (int) $this->request->getPost('peminjam_id'),
                'jumlah'      => (int) $this->request->getPost('jumlah'),
                'tgl_pinjam'  => trim((string) $this->request->getPost('tgl_pinjam')),
                'catatan'     => trim((string) $this->request->getPost('catatan')),
                'created_by'  => (int) $user['id'],
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-pinjam-create')
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/dashboard')
            ->with('highlight_id', $newId)
            ->with('success', 'Aset keluar berhasil dicatat dan stok diperbarui.');
    }

    public function update(int $id)
    {
        $rules = [
            'barang_id'   => 'required|integer|is_not_unique[barang.id]',
            'peminjam_id' => 'required|integer|is_not_unique[peminjam.id]',
            'jumlah'      => 'required|integer|greater_than_equal_to[1]',
            'tgl_pinjam'  => 'permit_empty|valid_date[Y-m-d]',
            'catatan'     => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-pinjam-edit')
                ->with('modal_action', base_url('peminjaman/update/' . $id))
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Gagal memperbarui data peminjaman.');
        }

        try {
            $model = new PeminjamanAsetModel();
            $model->updateWithStock($id, [
                'barang_id'   => (int) $this->request->getPost('barang_id'),
                'peminjam_id' => (int) $this->request->getPost('peminjam_id'),
                'jumlah'      => (int) $this->request->getPost('jumlah'),
                'tgl_pinjam'  => trim((string) $this->request->getPost('tgl_pinjam')),
                'catatan'     => trim((string) $this->request->getPost('catatan')),
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-pinjam-edit')
                ->with('modal_action', base_url('peminjaman/update/' . $id))
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/dashboard')
            ->with('highlight_id', $id)
            ->with('success', 'Data peminjaman berhasil diperbarui.');
    }

    public function validasi(int $id)
    {
        $rules = [
            'tgl_balik' => 'required|valid_date[Y-m-d]',
            'catatan'   => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-validasi')
                ->with('modal_action', base_url('peminjaman/validasi/' . $id))
                ->with('modal_item_id', $id)
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Tanggal balik wajib diisi dengan format yang benar.');
        }

        $user = session()->get('user');

        try {
            $model = new PeminjamanAsetModel();
            $model->validateReturn(
                $id,
                (int) $user['id'],
                (string) $this->request->getPost('tgl_balik'),
                trim((string) $this->request->getPost('catatan'))
            );
        } catch (\Throwable $e) {
            return redirect()->back()
                ->withInput()
                ->with('modal', 'modal-validasi')
                ->with('modal_action', base_url('peminjaman/validasi/' . $id))
                ->with('modal_item_id', $id)
                ->with('error', $e->getMessage());
        }

        return redirect()->to('/dashboard')
            ->with('highlight_id', $id)
            ->with('success', 'Validasi balik berhasil dicatat dan stok dikembalikan.');
    }

    public function batalValidasi(int $id)
    {
        try {
            $model = new PeminjamanAsetModel();
            $model->cancelReturn($id);
        } catch (\Throwable $e) {
            return redirect()->to('/dashboard')->with('error', $e->getMessage());
        }

        return redirect()->to('/dashboard')
            ->with('highlight_id', $id)
            ->with('success', 'Validasi balik dibatalkan. Status kembali ke Belum Balik.');
    }

    public function delete(int $id)
    {
        try {
            $model = new PeminjamanAsetModel();
            $model->deleteWithStock($id);
        } catch (\Throwable $e) {
            return redirect()->to('/dashboard')->with('error', $e->getMessage());
        }

        return redirect()->to('/dashboard')->with('success', 'Data peminjaman berhasil dihapus.');
    }
}
