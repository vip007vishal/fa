<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class CustomerAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session    = session();
        $customerId = (int) $session->get('customer_user_id');
        $valid      = (bool) $session->get('customer_logged_in') && $customerId > 0 && ! $session->get('admin_logged_in');

        if ($valid) {
            $user = Database::connect()->table('users')
                ->select('id, is_admin, status, deleted_at')
                ->where('id', $customerId)
                ->get()
                ->getRowArray();

            $valid = $user
                && $user['status'] === 'active'
                && (int) $user['is_admin'] === 0
                && $user['deleted_at'] === null;
        }

        if (! $valid) {
            $session->remove(['customer_logged_in', 'customer_user_id', 'customer_name']);

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'success'   => false,
                        'message'   => 'Please sign in to your FOX APPARELS account.',
                        'csrf_hash' => csrf_hash(),
                    ]);
            }
            $reqPath = trim($request->getUri()->getPath(), '/');
            if ($reqPath === 'checkout' || $reqPath === 'checkout/submit') {
                $session->set('after_login_redirect', '/checkout');
                return redirect()->to('/account/login')->with('error', 'Please sign in to submit your order.');
            }
            return redirect()->to('/account/login')->with('error', 'Please sign in to continue.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
