<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $adminId = (int) $session->get('admin_user_id');
        $valid   = (bool) $session->get('admin_logged_in') && $adminId > 0;

        if ($valid) {
            $user = Database::connect()->table('users')
                ->select('id, is_admin, status, deleted_at')
                ->where('id', $adminId)
                ->get()
                ->getRowArray();

            $valid = $user
                && $user['status'] === 'active'
                && (int) $user['is_admin'] === 1
                && $user['deleted_at'] === null;
        }

        if (! $valid) {
            $session->remove(['admin_logged_in', 'admin_user_id', 'admin_name', 'admin_email']);

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'success'   => false,
                        'message'   => 'Administrator authentication required.',
                        'csrf_hash' => csrf_hash(),
                    ]);
            }
            return redirect()->to('/admin/login')->with('error', 'Please sign in to access the administration panel.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
