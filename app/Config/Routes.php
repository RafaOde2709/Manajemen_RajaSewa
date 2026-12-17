<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'AuthController::entry');
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::login');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::index');

    // Peminjaman / Aset Keluar
    $routes->post('peminjaman/store', 'PeminjamanController::store');
    $routes->post('peminjaman/update/(:num)', 'PeminjamanController::update/$1');
    $routes->post('peminjaman/validasi/(:num)', 'PeminjamanController::validasi/$1');
    $routes->post('peminjaman/batal-validasi/(:num)', 'PeminjamanController::batalValidasi/$1', ['filter' => 'role:owner']);
    $routes->post('peminjaman/delete/(:num)', 'PeminjamanController::delete/$1', ['filter' => 'role:owner']);

    // Master Barang
    $routes->get('barang', 'BarangController::index');
    $routes->post('barang/store', 'BarangController::store');
    $routes->post('barang/update/(:num)', 'BarangController::update/$1');
    $routes->post('barang/delete/(:num)', 'BarangController::delete/$1', ['filter' => 'role:owner']);

    // Master Peminjam
    $routes->get('peminjam', 'PeminjamController::index');
    $routes->post('peminjam/store', 'PeminjamController::store');
    $routes->post('peminjam/update/(:num)', 'PeminjamController::update/$1');
    $routes->post('peminjam/delete/(:num)', 'PeminjamController::delete/$1', ['filter' => 'role:owner']);
});
