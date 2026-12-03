<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\OrderService;
use Config\Database;

class OrderAdminController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();
        $statusFilter = $this->request->getGet('status');
        $q = trim((string) $this->request->getGet('q'));

        $builder = $db->table('orders')->orderBy('created_at', 'DESC');
        if ($statusFilter) {
            $builder->where('status', $statusFilter);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('order_reference', $q)
                ->orLike('customer_name', $q)
                ->orLike('customer_email', $q)
                ->orLike('customer_phone', $q)
            ->groupEnd();
        }

        return view('admin/orders/index', [
            'pageTitle'    => 'Orders — FOX APPARELS Admin',
            'activeNav'    => 'orders',
            'orders'       => $builder->get()->getResultArray(),
            'statusFilter' => $statusFilter,
            'searchQuery'  => $q,
            'statusLabels' => OrderService::STATUS_LABELS,
        ]);
    }

    public function detail(int $id): string
    {
        $db = Database::connect();
        $order = $db->table('orders')->where('id', $id)->get()->getRowArray();
        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $items   = $db->table('order_items')->where('order_id', $id)->get()->getResultArray();
        $history = $db->table('order_status_history')->where('order_id', $id)->orderBy('created_at', 'ASC')->get()->getResultArray();

        return view('admin/orders/detail', [
            'pageTitle'    => 'Order ' . $order['order_reference'] . ' — Admin',
            'activeNav'    => 'orders',
            'order'        => $order,
            'items'        => $items,
            'history'      => $history,
            'statusLabels' => OrderService::STATUS_LABELS,
        ]);
    }

    public function updateStatus(int $id)
    {
        $orderService = new OrderService();
        $res = $orderService->updateStatus(
            $id,
            (string) $this->request->getPost('status'),
            trim((string) $this->request->getPost('note')),
            (int) session()->get('admin_user_id'),
            [
                'courier_name'    => $this->request->getPost('courier_name'),
                'tracking_number' => $this->request->getPost('tracking_number'),
                'tracking_url'    => $this->request->getPost('tracking_url'),
            ]
        );

        return redirect()->to('/admin/orders/' . $id)->with($res['success'] ? 'success' : 'error', $res['message']);
    }

    public function customers(): string
    {
        $db = Database::connect();
        $q  = trim((string) $this->request->getGet('q'));

        $builder = $db->table('users u')
            ->select('u.id, u.name, u.email, u.phone, u.status, u.created_at, u.last_login_at')
            ->select('(SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders_count', false)
            ->select('(SELECT COUNT(*) FROM wishlists w JOIN wishlist_items wi ON wi.wishlist_id = w.id WHERE w.user_id = u.id) AS wishlist_count', false)
            ->where('u.is_admin', 0)
            ->where('u.deleted_at IS NULL', null, false);

        if ($q !== '') {
            $builder->groupStart()
                ->like('u.name', $q)
                ->orLike('u.email', $q)
                ->orLike('u.phone', $q)
            ->groupEnd();
        }

        return view('admin/customers/index', [
            'pageTitle'   => 'Customers — FOX APPARELS Admin',
            'activeNav'   => 'customers',
            'customers'   => $builder->orderBy('u.created_at', 'DESC')->get()->getResultArray(),
            'searchQuery' => $q,
        ]);
    }

    public function customerDetail(int $id): string
    {
        $db = Database::connect();
        $customer = $db->table('users')
            ->select('id, name, email, phone, status, created_at, last_login_at')
            ->where('id', $id)
            ->where('is_admin', 0)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $customer) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $orders = $db->table('orders')->where('user_id', $id)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $wlCount = (int) $db->table('wishlists w')
            ->join('wishlist_items wi', 'wi.wishlist_id = w.id')
            ->where('w.user_id', $id)
            ->countAllResults();

        return view('admin/customers/detail', [
            'pageTitle'     => esc($customer['name']) . ' — Customer Profile',
            'activeNav'     => 'customers',
            'customer'      => $customer,
            'orders'        => $orders,
            'wishlistCount' => $wlCount,
        ]);
    }

    public function toggleCustomerStatus(int $id)
    {
        $db = Database::connect();
        $customer = $db->table('users')
            ->select('id, name, status')
            ->where('id', $id)
            ->where('is_admin', 0)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $customer) {
            return redirect()->to('/admin/customers')->with('error', 'Customer not found.');
        }

        $newStatus = $customer['status'] === 'active' ? 'inactive' : 'active';
        $db->table('users')->where('id', $id)->update([
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        \App\Services\AdminLogService::log('customer_status_' . $newStatus, 'user', $id, $customer['name'], $db);

        return redirect()->back()->with('success', 'Customer account "' . $customer['name'] . '" is now ' . $newStatus . '.');
    }
}
