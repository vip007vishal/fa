<?php

namespace App\Controllers\Orders;

use App\Controllers\Store\BaseStoreController;
use App\Services\OrderService;

class CheckoutController extends BaseStoreController
{
    public function index()
    {
        $data = $this->storeViewData([
            'pageTitle' => 'Submit Order — FOX APPARELS',
        ]);

        if (empty($data['cartSummary']['items'])) {
            return redirect()->to('/cart')->with('error', 'Your shopping bag is empty.');
        }

        if ($this->getCustomerId()) {
            $data['defaultAddress'] = $this->db->table('user_addresses')
                ->where('user_id', $this->getCustomerId())
                ->orderBy('is_default', 'DESC')
                ->get()
                ->getRowArray();
        }

        return view('orders/checkout', $data);
    }

    public function submit()
    {
        $rules = [
            'customer_name'          => 'required|min_length[2]|max_length[120]',
            'customer_email'         => 'required|valid_email',
            'customer_phone'         => 'required|min_length[8]|max_length[20]',
            'shipping_address_line1' => 'required|min_length[5]|max_length[255]',
            'shipping_city'          => 'required|min_length[2]|max_length[100]',
            'shipping_state'         => 'required|min_length[2]|max_length[100]',
            'shipping_pin_code'      => 'required|min_length[4]|max_length[12]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $orderService = new OrderService($this->db);
        $res = $orderService->submitOrder($this->getCustomerId(), $this->getSessionKey(), $this->request->getPost());

        if (! $res['success']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        session()->set('last_order_reference', $res['order_reference']);
        return redirect()->to('/order-confirmation/' . $res['order_reference']);
    }

    public function confirmation(string $orderReference)
    {
        $order = $this->db->table('orders')->where('order_reference', $orderReference)->get()->getRowArray();
        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        // Security check: allow only matching user_id or matching session last_order_reference
        $userId = $this->getCustomerId();
        $isOwner = ($userId && (int) $order['user_id'] === $userId)
            || (session()->get('last_order_reference') === $orderReference);

        if (! $isOwner) {
            return redirect()->to('/track-order')->with('error', 'Please verify your order details to view this order.');
        }

        $items = $this->db->table('order_items')->where('order_id', $order['id'])->get()->getResultArray();

        return view('orders/confirmation', $this->storeViewData([
            'pageTitle' => 'Order Received — ' . $order['order_reference'],
            'order'     => $order,
            'items'     => $items,
        ]));
    }

    public function track()
    {
        $ref     = strtoupper(trim((string) ($this->request->getGet('ref') ?? $this->request->getPost('order_reference'))));
        $contact = strtolower(trim((string) ($this->request->getGet('contact') ?? $this->request->getPost('contact'))));

        $order   = null;
        $items   = [];
        $history = [];
        $error   = null;

        if ($ref !== '' && $contact !== '') {
            $order = $this->db->table('orders')
                ->where('order_reference', $ref)
                ->groupStart()
                    ->where('LOWER(customer_email)', $contact)
                    ->orWhere('customer_phone', $contact)
                ->groupEnd()
                ->get()
                ->getRowArray();

            if ($order) {
                $items   = $this->db->table('order_items')->where('order_id', $order['id'])->get()->getResultArray();
                $history = $this->db->table('order_status_history')->where('order_id', $order['id'])->orderBy('created_at', 'ASC')->get()->getResultArray();
            } else {
                $error = 'No matching order found. Please check your Order Reference and Email/Phone.';
            }
        }

        return view('orders/track', $this->storeViewData([
            'pageTitle' => 'Track Order — FOX APPARELS',
            'order'     => $order,
            'items'     => $items,
            'history'   => $history,
            'errorMsg'  => $error,
            'refInput'  => $ref,
        ]));
    }
}
