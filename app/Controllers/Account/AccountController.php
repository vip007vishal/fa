<?php

namespace App\Controllers\Account;

use App\Controllers\Store\BaseStoreController;

class AccountController extends BaseStoreController
{
    public function loginForm()
    {
        if ($this->getCustomerId()) {
            return redirect()->to('/account');
        }
        return view('account/login', $this->storeViewData(['pageTitle' => 'Client Sign In — FOX APPARELS']));
    }

    public function loginPost()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $user = $this->db->table('users')
            ->where('email', $email)
            ->where('status', 'active')
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Invalid email or password.');
        }

        session()->regenerate();
        session()->set([
            'customer_logged_in' => true,
            'customer_user_id'   => (int) $user['id'],
            'customer_name'      => $user['name'],
        ]);

        $this->db->table('users')->where('id', $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        // Merge guest cart into user cart
        $this->cartService->getOrCreateCart((int) $user['id'], $this->getSessionKey());

        return redirect()->to('/account')->with('success', 'Welcome back, ' . $user['name'] . '.');
    }

    public function registerForm()
    {
        if ($this->getCustomerId()) {
            return redirect()->to('/account');
        }
        return view('account/register', $this->storeViewData(['pageTitle' => 'Create Account — FOX APPARELS']));
    }

    public function registerPost()
    {
        $rules = [
            'name'     => 'required|min_length[2]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'required|min_length[8]|max_length[20]',
            'password' => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $now = date('Y-m-d H:i:s');
        $uuid = sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff),
            random_int(0, 0x0fff) | 0x4000, random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff), random_int(0, 0xffff), random_int(0, 0xffff)
        );

        $this->db->table('users')->insert([
            'uuid'          => $uuid,
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'         => trim((string) $this->request->getPost('phone')),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_BCRYPT),
            'status'        => 'active',
            'is_admin'      => 0,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $userId = (int) $this->db->insertID();

        $custRole = $this->db->table('roles')->where('slug', 'customer')->get()->getRow();
        if ($custRole) {
            $this->db->table('user_roles')->insert(['user_id' => $userId, 'role_id' => $custRole->id]);
        }

        session()->regenerate();
        session()->set([
            'customer_logged_in' => true,
            'customer_user_id'   => $userId,
            'customer_name'      => trim((string) $this->request->getPost('name')),
        ]);

        return redirect()->to('/account')->with('success', 'Your FOX APPARELS account has been created.');
    }

    public function logout()
    {
        session()->remove(['customer_logged_in', 'customer_user_id', 'customer_name']);
        return redirect()->to('/')->with('success', 'You have been signed out.');
    }

    public function dashboard(): string
    {
        $userId = $this->getCustomerId();
        $orders = $this->db->table('orders')->where('user_id', $userId)->orderBy('created_at', 'DESC')->limit(5)->get()->getResultArray();
        $looks  = $this->db->table('saved_looks')->where('user_id', $userId)->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray();
        $addresses = $this->db->table('user_addresses')->where('user_id', $userId)->get()->getResultArray();
        $looks = array_map(fn (array $look): array => $look + ['pieces' => $this->lookPieces($look)], $looks);

        return view('account/dashboard', $this->storeViewData([
            'pageTitle' => 'My Account — FOX APPARELS',
            'orders'    => $orders,
            'looks'     => $looks,
            'addresses' => $addresses,
        ]));
    }

    /** Product name, image and saved size for each slot of a saved look. */
    private function lookPieces(array $look): array
    {
        $pieces = [];
        foreach (['top', 'bottom', 'footwear'] as $slot) {
            $row = $this->db->table('style_studio_items s')
                ->select('p.name, COALESCE(NULLIF(s.webp_image_path, ""), s.transparent_image_path) AS image', false)
                ->join('products p', 'p.id = s.product_id')
                ->where('s.id', (int) $look[$slot . '_item_id'])
                ->get()
                ->getRowArray();
            if (! $row) {
                continue;
            }
            $size = empty($look[$slot . '_variant_id']) ? null : $this->db->table('product_variants pv')
                ->select('ps.name')
                ->join('product_sizes ps', 'ps.id = pv.size_id')
                ->where('pv.id', (int) $look[$slot . '_variant_id'])
                ->get()
                ->getRowArray();
            $pieces[] = $row + ['size' => $size['name'] ?? ''];
        }
        return $pieces;
    }

    public function orders(): string
    {
        $orders = $this->db->table('orders')->where('user_id', $this->getCustomerId())->orderBy('created_at', 'DESC')->get()->getResultArray();
        return view('account/orders', $this->storeViewData([
            'pageTitle' => 'My Orders — FOX APPARELS',
            'orders'    => $orders,
        ]));
    }

    public function orderDetail(string $orderReference): string
    {
        $order = $this->db->table('orders')
            ->where('order_reference', $orderReference)
            ->where('user_id', $this->getCustomerId())
            ->get()
            ->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $items   = $this->db->table('order_items')->where('order_id', $order['id'])->get()->getResultArray();
        $history = $this->db->table('order_status_history')->where('order_id', $order['id'])->orderBy('created_at', 'ASC')->get()->getResultArray();

        return view('account/order_detail', $this->storeViewData([
            'pageTitle' => 'Order ' . $order['order_reference'] . ' — FOX APPARELS',
            'order'     => $order,
            'items'     => $items,
            'history'   => $history,
        ]));
    }

    public function profilePost()
    {
        $userId = $this->getCustomerId();
        $name   = trim((string) $this->request->getPost('name'));
        $phone  = trim((string) $this->request->getPost('phone'));
        if ($name !== '') {
            $this->db->table('users')->where('id', $userId)->update([
                'name'       => $name,
                'phone'      => $phone,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            session()->set('customer_name', $name);
        }
        return redirect()->to('/account')->with('success', 'Profile updated.');
    }

    public function addressPost()
    {
        $userId = $this->getCustomerId();
        $this->db->table('user_addresses')->insert([
            'user_id'       => $userId,
            'label'         => trim((string) ($this->request->getPost('label') ?: 'Home')),
            'full_name'     => trim((string) $this->request->getPost('full_name')),
            'phone'         => trim((string) $this->request->getPost('phone')),
            'address_line1' => trim((string) $this->request->getPost('address_line1')),
            'address_line2' => trim((string) ($this->request->getPost('address_line2') ?: '')),
            'city'          => trim((string) $this->request->getPost('city')),
            'state'         => trim((string) $this->request->getPost('state')),
            'pin_code'      => trim((string) $this->request->getPost('pin_code')),
            'country'       => 'India',
            'is_default'    => 1,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        return redirect()->to('/account')->with('success', 'Address saved.');
    }
}
