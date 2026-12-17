<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $sessionUser = session()->get('user');
        if (! is_array($sessionUser) || empty($sessionUser['id'])) {
            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $userModel = new UserModel();
        $activeUser = $userModel->find((int) $sessionUser['id']);
        if (! $activeUser) {
            session()->remove('user');
            session()->destroy();

            return redirect()->to('/login')->with('error', 'Sesi tidak valid. Silakan login kembali.');
        }

        $currentRole = (string) ($activeUser['role'] ?? 'admin');
        if (($sessionUser['role'] ?? null) !== $currentRole || ($sessionUser['name'] ?? null) !== $activeUser['name']) {
            session()->set('user', [
                'id'       => (int) $activeUser['id'],
                'name'     => $activeUser['name'],
                'username' => $activeUser['username'],
                'role'     => $currentRole,
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No action required after response
    }
}
