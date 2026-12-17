<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');
        if (! is_array($user)) {
            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles === []) {
            return null;
        }

        $currentRole = (string) ($user['role'] ?? 'admin');
        if (! in_array($currentRole, $allowedRoles, true)) {
            return redirect()->to('/dashboard')
                ->with('error', 'Akses ditolak. Aksi ini hanya diizinkan untuk Owner.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No action required after response
    }
}
