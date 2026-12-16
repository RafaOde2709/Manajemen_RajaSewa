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
        $rules = [
            'username' => 'required|min_length[2]|max_length[50]',
            'password' => 'required|min_length[4]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors())
                ->with('error', 'Periksa kembali username dan password.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $userModel = new UserModel();
        $user      = $userModel->findByUsername($username);

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username atau password salah.');
        }

        session()->regenerate(true);
        session()->set('user', [
            'id'       => (int) $user['id'],
            'name'     => $user['name'],
            'username' => $user['username'],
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
