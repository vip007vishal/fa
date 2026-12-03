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
        $customers = $db->table('users u')
            ->select('u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders_count')
            ->where('u.is_admin', 0)
            ->orderBy('u.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/customers/index', [
            'pageTitle' => 'Customers — FOX APPARELS Admin',
            'activeNav' => 'customers',
            'customers' => $customers,
        ]);
    }
}
