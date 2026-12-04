<?php

namespace App\Controllers\Account;

use App\Controllers\Store\BaseStoreController;
use App\Services\AddressService;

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

        if ((int) ($user['is_admin'] ?? 0) === 1) {
            return redirect()->to('/admin/login')->with('error', 'Administrator accounts must sign in through the administration portal.');
        }

        $guestKey = $this->getSessionKey();
        session()->remove(['admin_logged_in', 'admin_user_id', 'admin_name', 'admin_email']);
        session()->regenerate();
        session()->set([
            'customer_logged_in' => true,
            'customer_user_id'   => (int) $user['id'],
            'customer_name'      => $user['name'],
        ]);

        $this->db->table('users')->where('id', $user['id'])->update(['last_login_at' => date('Y-m-d H:i:s')]);
        $mergeRes = $this->cartService->mergeGuestIntoCustomer($guestKey, (int) $user['id']);
        $this->wishlistService->mergeGuestIntoCustomer($guestKey, (int) $user['id']);
        $this->rotateGuestSessionKey();

        $welcome = 'Welcome back, ' . $user['name'] . '.';
        if (! empty($mergeRes['notices'])) {
            $welcome .= ' ' . implode(' ', $mergeRes['notices']);
        }

        $redirect = (string) session()->get('after_login_redirect');
        session()->remove('after_login_redirect');
        if ($redirect === '' || ! str_starts_with($redirect, '/')) {
            $redirect = '/account';
        }

        return redirect()->to($redirect)->with('success', $welcome);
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

        $guestKey = $this->getSessionKey();
        session()->remove(['admin_logged_in', 'admin_user_id', 'admin_name', 'admin_email']);
        session()->regenerate();
        session()->set([
            'customer_logged_in' => true,
            'customer_user_id'   => $userId,
            'customer_name'      => trim((string) $this->request->getPost('name')),
        ]);

        $this->cartService->mergeGuestIntoCustomer($guestKey, $userId);
        $this->wishlistService->mergeGuestIntoCustomer($guestKey, $userId);
        $this->rotateGuestSessionKey();

        $redirect = (string) session()->get('after_login_redirect');
        session()->remove('after_login_redirect');
        if ($redirect === '' || ! str_starts_with($redirect, '/')) {
            $redirect = '/account';
        }

        return redirect()->to($redirect)->with('success', 'Your FOX APPARELS account has been created.');
    }

    public function logout()
    {
        $userId      = $this->getCustomerId();
        $oldGuestKey = session()->get('fox_guest_key');

        $this->cartService->detachUserCartSession($userId, $oldGuestKey);
        $this->wishlistService->detachUserWishlistSession($userId, $oldGuestKey);

        session()->remove(['customer_logged_in', 'customer_user_id', 'customer_name']);
        session()->regenerate(true);
        $this->rotateGuestSessionKey();

        return redirect()->to('/')
            ->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->with('success', 'You have been signed out.');
    }

    private function accountView(string $view, string $section, string $title, array $data = []): string
    {
        return view('account/' . $view, $this->storeViewData($data + [
            'pageTitle'      => $title . ' — FOX APPARELS',
            'accountSection' => $section,
        ]));
    }

    private function user(): array
    {
        return $this->db->table('users')->select('id, name, email, phone, status, email_verified_at, created_at')
            ->where('id', $this->getCustomerId())->get()->getRowArray();
    }

    private function orderList(?int $limit = null): array
    {
        return $this->db->table('orders o')
            ->select('o.*')
            ->select('(SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count', false)
            ->where('o.user_id', $this->getCustomerId())
            ->orderBy('o.created_at', 'DESC')->orderBy('o.id', 'DESC')
            ->get($limit)->getResultArray();
    }

    private function lookList(?int $limit = null): array
    {
        $looks = $this->db->table('saved_looks')->where('user_id', $this->getCustomerId())
            ->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get($limit)->getResultArray();

        return array_map(fn (array $look): array => $look + ['pieces' => $this->lookPieces($look)], $looks);
    }

    public function dashboard(): string
    {
        $addresses = (new AddressService($this->db))->all((int) $this->getCustomerId());
        $user = $this->user();

        return $this->accountView('dashboard', 'overview', 'My Account', [
            'user'           => $user,
            'orders'         => $this->orderList(3),
            'orderCount'     => $this->db->table('orders')->where('user_id', $this->getCustomerId())->countAllResults(),
            'looks'          => $this->lookList(3),
            'lookCount'      => $this->db->table('saved_looks')->where('user_id', $this->getCustomerId())->countAllResults(),
            'defaultAddress' => $addresses[0] ?? null,
            'addressCount'   => count($addresses),
            'completion'     => [
                ['Your name', trim((string) $user['name']) !== '', '/account/profile'],
                ['A phone number', trim((string) $user['phone']) !== '', '/account/profile'],
                ['A delivery address', $addresses !== [], '/account/addresses'],
            ],
        ]);
    }

    public function profile(): string
    {
        return $this->accountView('profile', 'profile', 'My Profile', ['user' => $this->user()]);
    }

    public function addresses(): string
    {
        $service = new AddressService($this->db);
        $userId = (int) $this->getCustomerId();
        $editId = (int) $this->request->getGet('edit');

        return $this->accountView('addresses', 'addresses', 'My Addresses', [
            'addresses' => $service->all($userId),
            'editing'   => $editId ? $service->find($userId, $editId) : null,
        ]);
    }

    public function looks(): string
    {
        return $this->accountView('looks', 'looks', 'Saved Looks', ['looks' => $this->lookList()]);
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
        return $this->accountView('orders', 'orders', 'My Orders', ['orders' => $this->orderList()]);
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
        $whatsappUrl = (new \App\Services\OrderService($this->db))->buildWhatsAppUrl($order, $items);

        return $this->accountView('order_detail', 'orders', 'Order ' . $order['order_reference'], [
            'order'       => $order,
            'items'       => $items,
            'history'     => $history,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }

    public function profilePost()
    {
        $rules = [
            'name'  => ['label' => 'Full name', 'rules' => 'required|min_length[2]|max_length[120]'],
            'phone' => ['label' => 'Phone', 'rules' => 'required|regex_match[/^\+?[0-9 ()\-]{8,20}$/]'],
        ];
        $input = [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => trim((string) $this->request->getPost('phone')),
        ];
        if (! $this->validateData($input, $rules)) {
            return redirect()->to('/account/profile')->withInput()->with('errors', $this->validator->getErrors());
        }

        // the email address is deliberately not editable: there is no verification flow yet
        $this->db->table('users')->where('id', $this->getCustomerId())->update($input + ['updated_at' => date('Y-m-d H:i:s')]);
        session()->set('customer_name', $input['name']);

        return redirect()->to('/account/profile')->with('success', 'Profile updated.');
    }

    public function passwordPost()
    {
        $current = (string) $this->request->getPost('current_password');
        $new     = (string) $this->request->getPost('new_password');
        $confirm = (string) $this->request->getPost('confirm_password');
        $user    = $this->db->table('users')->where('id', $this->getCustomerId())->get()->getRowArray();

        $errors = [];
        if (! password_verify($current, $user['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        }
        // bcrypt ignores anything past 72 bytes
        if (mb_strlen($new) < 8 || strlen($new) > 72) {
            $errors[] = 'The new password must be 8 to 72 characters long.';
        } elseif ($new === $current) {
            $errors[] = 'Choose a password that differs from the current one.';
        }
        if ($new !== $confirm) {
            $errors[] = 'The new password and its confirmation do not match.';
        }
        if ($errors) {
            // never flashed back with input: passwords are not kept in the session
            return redirect()->to('/account/profile#password')->with('passwordErrors', $errors);
        }

        $this->db->table('users')->where('id', $user['id'])->update([
            'password_hash' => password_hash($new, PASSWORD_BCRYPT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        session()->regenerate();

        return redirect()->to('/account/profile')->with('success', 'Your password has been changed.');
    }

    public function addressSave(?int $id = null)
    {
        $result = (new AddressService($this->db))->save((int) $this->getCustomerId(), $this->request->getPost(), $id);
        if ($result['success']) {
            return redirect()->to('/account/addresses')->with('success', 'Address saved.');
        }

        return redirect()->to('/account/addresses' . ($id ? '?edit=' . $id : '') . '#address-form')
            ->withInput()->with('errors', $result['errors']);
    }

    public function addressDefault(int $id)
    {
        return $this->addressDone((new AddressService($this->db))->setDefault((int) $this->getCustomerId(), $id), 'Default address updated.');
    }

    public function addressDelete(int $id)
    {
        return $this->addressDone((new AddressService($this->db))->delete((int) $this->getCustomerId(), $id), 'Address deleted.');
    }

    private function addressDone(bool $ok, string $message)
    {
        // a missing row and another customer's row look the same from outside
        return redirect()->to('/account/addresses')->with($ok ? 'success' : 'error', $ok ? $message : 'That address was not found.');
    }
}
