<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class OrderService
{
    protected BaseConnection $db;
    protected InventoryService $inventory;
    protected CartService $cartService;

    public const STATUS_LABELS = [
        'pending_confirmation' => 'Pending Confirmation',
        'confirmed'            => 'Confirmed',
        'processing'           => 'Processing',
        'packed'               => 'Packed',
        'shipped'              => 'Shipped',
        'out_for_delivery'     => 'Out for Delivery',
        'delivered'            => 'Delivered',
        'cancelled'            => 'Cancelled',
        'rejected'             => 'Rejected',
        'return_requested'     => 'Return Requested',
        'return_approved'      => 'Return Approved',
        'exchanged'            => 'Exchanged',
    ];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db          = $db ?? Database::connect();
        $this->inventory   = new InventoryService($this->db);
        $this->cartService = new CartService($this->db);
    }

    /**
     * Submit an order from the current cart with atomic stock reservation (no payment).
     */
    public function submitOrder(?int $userId, string $sessionId, array $input): array
    {
        $summary = $this->cartService->getCartSummary($userId, $sessionId);
        if (empty($summary['items'])) {
            return ['success' => false, 'message' => 'Your bag is empty.'];
        }

        $this->db->transBegin();

        try {
            $now = date('Y-m-d H:i:s');
            $reference = $this->generateOrderReference();

            $this->db->table('orders')->insert([
                'order_reference'        => $reference,
                'user_id'                => $userId,
                'customer_name'          => trim($input['customer_name']),
                'customer_email'         => strtolower(trim($input['customer_email'])),
                'customer_phone'         => trim($input['customer_phone']),
                'shipping_address_line1' => trim($input['shipping_address_line1']),
                'shipping_address_line2' => trim($input['shipping_address_line2'] ?? ''),
                'shipping_city'          => trim($input['shipping_city']),
                'shipping_state'         => trim($input['shipping_state']),
                'shipping_pin_code'      => trim($input['shipping_pin_code']),
                'shipping_country'       => trim($input['shipping_country'] ?? 'India'),
                'customer_note'          => trim($input['customer_note'] ?? ''),
                'coupon_code'            => $summary['coupon_code'],
                'subtotal'               => $summary['subtotal'],
                'discount_amount'        => $summary['discount'],
                'shipping_amount'        => $summary['shipping'],
                'total_amount'           => $summary['total'],
                'status'                 => 'pending_confirmation',
                'created_at'             => $now,
                'updated_at'             => $now,
            ]);

            $orderId = (int) $this->db->insertID();

            foreach ($summary['items'] as $item) {
                $res = $this->inventory->reserveForOrder((int) $item['variant_id'], (int) $item['quantity'], $orderId);
                if (! $res['success']) {
                    $this->db->transRollback();
                    return ['success' => false, 'message' => $res['message']];
                }

                $this->db->table('order_items')->insert([
                    'order_id'        => $orderId,
                    'product_id'      => $item['product_id'],
                    'variant_id'      => $item['variant_id'],
                    'product_name'    => $item['product_name'],
                    'sku'             => $item['sku'],
                    'image_path'      => $item['image_path'],
                    'colour_name'     => $item['colour_name'],
                    'size_name'       => $item['size_name'],
                    'unit_price'      => $item['unit_price'],
                    'quantity'        => $item['quantity'],
                    'discount_amount' => 0.00,
                    'line_total'      => $item['line_total'],
                    'created_at'      => $now,
                ]);
            }

            // Increment coupon usage if applied
            if ($summary['coupon_code']) {
                $this->db->query(
                    'UPDATE coupons SET used_count = used_count + 1 WHERE code = ?',
                    [$summary['coupon_code']]
                );
            }

            $this->db->table('order_status_history')->insert([
                'order_id'           => $orderId,
                'from_status'        => null,
                'to_status'          => 'pending_confirmation',
                'note'               => 'Order submitted by customer. Awaiting confirmation.',
                'changed_by_user_id' => $userId,
                'created_at'         => $now,
            ]);

            $this->cartService->clearCart((int) $summary['cart_id']);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Unable to submit order. Please try again.'];
            }

            $this->db->transCommit();

            return [
                'success'         => true,
                'order_id'        => $orderId,
                'order_reference' => $reference,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Order submission failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An unexpected error occurred while submitting your order.'];
        }
    }

    /**
     * Update order status from Admin with inventory commit/release and audit history.
     */
    public function updateStatus(int $orderId, string $newStatus, ?string $note = null, ?int $adminUserId = null, array $courier = []): array
    {
        if (! array_key_exists($newStatus, self::STATUS_LABELS)) {
            return ['success' => false, 'message' => 'Invalid order status.'];
        }

        $this->db->transStart();

        $order = $this->db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId])->getRowArray();
        if (! $order) {
            $this->db->transRollback();
            return ['success' => false, 'message' => 'Order not found.'];
        }

        $oldStatus = $order['status'];
        $now = date('Y-m-d H:i:s');

        $updateData = [
            'status'     => $newStatus,
            'updated_at' => $now,
        ];

        if ($newStatus === 'confirmed' && ! $order['confirmed_at']) {
            $updateData['confirmed_at'] = $now;
            $this->inventory->commitOrderReservations($orderId, $adminUserId);
            // Increment sales_count on products
            $items = $this->db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
            foreach ($items as $it) {
                if ($it['product_id']) {
                    $this->db->query('UPDATE products SET sales_count = sales_count + ? WHERE id = ?', [(int) $it['quantity'], (int) $it['product_id']]);
                }
            }
        } elseif (in_array($newStatus, ['processing', 'packed', 'shipped', 'out_for_delivery', 'delivered'], true)) {
            // Ensure reservations are committed if admin skipped 'confirmed'
            $this->inventory->commitOrderReservations($orderId, $adminUserId);
            if ($newStatus === 'shipped' && ! $order['shipped_at']) {
                $updateData['shipped_at'] = $now;
            }
            if ($newStatus === 'delivered' && ! $order['delivered_at']) {
                $updateData['delivered_at'] = $now;
            }
        } elseif (in_array($newStatus, ['cancelled', 'rejected'], true)) {
            if (! $order['cancelled_at']) {
                $updateData['cancelled_at'] = $now;
            }
            $this->inventory->releaseOrderReservations($orderId, $adminUserId);
        }

        if (! empty($courier['courier_name'])) {
            $updateData['courier_name'] = trim($courier['courier_name']);
        }
        if (! empty($courier['tracking_number'])) {
            $updateData['tracking_number'] = trim($courier['tracking_number']);
        }
        if (! empty($courier['tracking_url'])) {
            $updateData['tracking_url'] = trim($courier['tracking_url']);
        }

        $this->db->table('orders')->where('id', $orderId)->update($updateData);

        $this->db->table('order_status_history')->insert([
            'order_id'           => $orderId,
            'from_status'        => $oldStatus,
            'to_status'          => $newStatus,
            'note'               => $note ?: ('Status updated to ' . self::STATUS_LABELS[$newStatus]),
            'changed_by_user_id' => $adminUserId,
            'created_at'         => $now,
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Failed to update order status.'];
        }

        return ['success' => true, 'message' => 'Order status updated to ' . self::STATUS_LABELS[$newStatus]];
    }

    protected function generateOrderReference(): string
    {
        $prefix = 'FOX-' . date('Ymd') . '-';
        do {
            $code = $prefix . strtoupper(bin2hex(random_bytes(3)));
            $exists = $this->db->table('orders')->where('order_reference', $code)->countAllResults() > 0;
        } while ($exists);

        return $code;
    }
}
