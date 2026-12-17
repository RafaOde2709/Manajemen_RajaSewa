<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    /**
     * Root entry point: renders login directly (HTTP 200) for guests to avoid
     * an unnecessary 302 redirect chain, or forwards authenticated staff to /dashboard.
     */
    public function entry()
    {
        return $this->loginForm();
    }

    public function loginForm()
    {
        if (session()->get('user')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login', [
            'title' => 'Masuk Dashboard - RajaSewa Samata',
        ]);
    }

    public function login()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $rules = [
            'username' => 'required|min_length[2]|max_length[50]',
            'password' => 'required|min_length[4]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->with('old_username', $username)
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Periksa kembali username dan password.');
        }

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($username));

        if ($throttler->check($throttleKey, 5, 15 * MINUTE) === false) {
            log_message('warning', 'Login rate limit exceeded for IP {ip} and username {username}', [
                'ip'       => $this->request->getIPAddress(),
                'username' => $username,
            ]);

            return redirect()->back()
                ->with('old_username', $username)
                ->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi dalam beberapa menit.');
        }

        $userModel = new UserModel();
        $user      = $userModel->findByUsername($username);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()
                ->with('old_username', $username)
                ->with('error', 'Username atau password salah.');
        }

        $throttler->remove($throttleKey);

        session()->regenerate(true);
        session()->set('user', [
            'id'       => (int) $user['id'],
            'name'     => $user['name'],
            'username' => $user['username'],
            'role'     => (string) ($user['role'] ?? 'admin'),
        ]);

        return redirect()->to('/dashboard')->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    public function logout()
    {
        session()->remove('user');
        session()->destroy();

        return redirect()->to('/login');
    }
}
