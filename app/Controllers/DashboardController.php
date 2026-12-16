<?php

namespace App\Controllers;

use App\Models\BarangModel;
use App\Models\PeminjamanAsetModel;
use App\Models\PeminjamModel;

class DashboardController extends BaseController
{
    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));
        $status = (string) ($this->request->getGet('status') ?? 'all');
        if (! in_array($status, ['all', 'T', 'Y'], true)) {
            $status = 'all';
        }
        $page = max(1, (int) ($this->request->getGet('page') ?? 1));

        $peminjamanModel = new PeminjamanAsetModel();
        $barangModel     = new BarangModel();
        $peminjamModel   = new PeminjamModel();

        $paginated = $peminjamanModel->getPaginatedWithRelations($search, $status, $page, 20);

        return view('dashboard/index', [
            'title'            => 'Dashboard Aset Keluar - RajaSewa',
            'user'             => session()->get('user'),
            'summary'          => $peminjamanModel->getSummary(),
            'filters'          => [
                'search' => $search,
                'status' => $status,
            ],
            'items'            => $paginated['items'],
            'pagination'       => $paginated['pagination'],
            'barang_options'   => $barangModel->getOptions(),
            'peminjam_options' => $peminjamModel->getOptions(),
            'stok_habis'       => $barangModel->getOutOfStock(),
            'peminjam_aktif'   => $peminjamModel->getActiveHolders(),
        ]);
    }
}
