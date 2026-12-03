<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class AdminAuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('admin_logged_in')) {
            return redirect()->to('/admin');
        }
        return view('admin/login', ['pageTitle' => 'Admin Sign In — FOX APPARELS']);
    }

    public function loginPost()
    {
        $db       = Database::connect();
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $user = $db->table('users')
            ->where('email', $email)
            ->where('is_admin', 1)
            ->where('status', 'active')
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid administrator credentials.');
        }

        session()->remove(['customer_logged_in', 'customer_user_id', 'customer_name']);
        session()->regenerate();
        session()->set([
            'admin_logged_in' => true,
            'admin_user_id'   => (int) $user['id'],
            'admin_name'      => $user['name'],
            'admin_email'     => $user['email'],
        ]);

        $now = date('Y-m-d H:i:s');
        $db->table('users')->where('id', $user['id'])->update(['last_login_at' => $now]);
        $db->table('admin_activity_logs')->insert([
            'user_id'     => (int) $user['id'],
            'action'      => 'admin_login',
            'entity_type' => 'user',
            'entity_id'   => (int) $user['id'],
            'ip_address'  => $this->request->getIPAddress(),
            'created_at'  => $now,
        ]);

        return redirect()->to('/admin');
    }

    public function logout()
    {
        session()->remove([
            'admin_logged_in',
            'admin_user_id',
            'admin_name',
            'admin_email',
            'customer_logged_in',
            'customer_user_id',
            'customer_name',
        ]);
        session()->regenerate(true);
        session()->set('fox_guest_key', bin2hex(random_bytes(16)));
        return redirect()->to('/admin/login')->with('success', 'Signed out of administration.');
    }
}
