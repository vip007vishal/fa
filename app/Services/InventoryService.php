<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class InventoryService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Get available stock (stock_on_hand - reserved_stock) for a variant.
     */
    public function getAvailableStock(int $variantId): int
    {
        $row = $this->db->table('product_variants')
            ->select('stock_on_hand, reserved_stock, is_active')
            ->where('id', $variantId)
            ->get()
            ->getRowArray();

        if (! $row || ! (int) $row['is_active']) {
            return 0;
        }

        return max(0, (int) $row['stock_on_hand'] - (int) $row['reserved_stock']);
    }

    /**
     * Lock variant row FOR UPDATE and reserve stock for a new order.
     * Must be called inside an active database transaction.
     */
    public function reserveForOrder(int $variantId, int $quantity, int $orderId): array
    {
        if ($quantity <= 0) {
            return ['success' => false, 'message' => 'Quantity must be at least 1.'];
        }

        $row = $this->db->query(
            'SELECT pv.*, p.name AS product_name, p.is_published, pc.name AS colour_name, ps.name AS size_name
             FROM product_variants pv
             JOIN products p ON p.id = pv.product_id
             JOIN product_colours pc ON pc.id = pv.colour_id
             JOIN product_sizes ps ON ps.id = pv.size_id
             WHERE pv.id = ? FOR UPDATE',
            [$variantId]
        )->getRowArray();

        if (! $row || ! (int) $row['is_active'] || ! (int) $row['is_published']) {
            return ['success' => false, 'message' => 'Selected product variant is no longer available.'];
        }

        $available = (int) $row['stock_on_hand'] - (int) $row['reserved_stock'];
        if ($available < $quantity) {
            return [
                'success' => false,
                'message' => sprintf(
                    'Insufficient stock for %s (%s / %s). Available: %d.',
                    $row['product_name'],
                    $row['colour_name'],
                    $row['size_name'],
                    max(0, $available)
                ),
            ];
        }

        $newReserved = (int) $row['reserved_stock'] + $quantity;
        $this->db->table('product_variants')
            ->where('id', $variantId)
            ->update([
                'reserved_stock' => $newReserved,
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

        $this->db->table('inventory_reservations')->insert([
            'variant_id' => $variantId,
            'order_id'   => $orderId,
            'quantity'   => $quantity,
            'status'     => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('inventory_movements')->insert([
            'variant_id'      => $variantId,
            'movement_type'   => 'order_reserve',
            'quantity_change' => -$quantity,
            'previous_stock'  => $available,
            'new_stock'       => $available - $quantity,
            'reason'          => 'Reserved for order #' . $orderId,
            'reference_type'  => 'order',
            'reference_id'    => $orderId,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return ['success' => true, 'variant' => $row];
    }

    /**
     * Commit reserved stock when an order is confirmed/dispatched (deducts stock_on_hand & reserved_stock).
     */
    public function commitOrderReservations(int $orderId, ?int $adminUserId = null): void
    {
        $reservations = $this->db->table('inventory_reservations')
            ->where('order_id', $orderId)
            ->where('status', 'active')
            ->get()
            ->getResultArray();

        foreach ($reservations as $res) {
            $variant = $this->db->query('SELECT * FROM product_variants WHERE id = ? FOR UPDATE', [$res['variant_id']])->getRowArray();
            if (! $variant) {
                continue;
            }

            $qty = (int) $res['quantity'];
            $prevOnHand = (int) $variant['stock_on_hand'];
            $newOnHand  = max(0, $prevOnHand - $qty);
            $newReserved = max(0, (int) $variant['reserved_stock'] - $qty);

            $this->db->table('product_variants')->where('id', $variant['id'])->update([
                'stock_on_hand'  => $newOnHand,
                'reserved_stock' => $newReserved,
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('inventory_reservations')->where('id', $res['id'])->update([
                'status'     => 'committed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->db->table('inventory_movements')->insert([
                'variant_id'      => $variant['id'],
                'movement_type'   => 'order_deduct',
                'quantity_change' => -$qty,
                'previous_stock'  => $prevOnHand,
                'new_stock'       => $newOnHand,
                'reason'          => 'Committed for order #' . $orderId,
                'reference_type'  => 'order',
                'reference_id'    => $orderId,
                'admin_user_id'   => $adminUserId,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Release reserved stock (or restock committed stock) when an order is cancelled/rejected.
     */
    public function releaseOrderReservations(int $orderId, ?int $adminUserId = null): void
    {
        $reservations = $this->db->table('inventory_reservations')
            ->where('order_id', $orderId)
            ->whereIn('status', ['active', 'committed'])
            ->get()
            ->getResultArray();

        foreach ($reservations as $res) {
            $variant = $this->db->query('SELECT * FROM product_variants WHERE id = ? FOR UPDATE', [$res['variant_id']])->getRowArray();
            if (! $variant) {
                continue;
            }

            $qty = (int) $res['quantity'];
            if ($res['status'] === 'active') {
                $prevAvail = max(0, (int) $variant['stock_on_hand'] - (int) $variant['reserved_stock']);
                $newReserved = max(0, (int) $variant['reserved_stock'] - $qty);
                $this->db->table('product_variants')->where('id', $variant['id'])->update([
                    'reserved_stock' => $newReserved,
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
                $this->db->table('inventory_movements')->insert([
                    'variant_id'      => $variant['id'],
                    'movement_type'   => 'order_release',
                    'quantity_change' => $qty,
                    'previous_stock'  => $prevAvail,
                    'new_stock'       => $prevAvail + $qty,
                    'reason'          => 'Released from cancelled/rejected order #' . $orderId,
                    'reference_type'  => 'order',
                    'reference_id'    => $orderId,
                    'admin_user_id'   => $adminUserId,
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            } else {
                $prevOnHand = (int) $variant['stock_on_hand'];
                $newOnHand  = $prevOnHand + $qty;
                $this->db->table('product_variants')->where('id', $variant['id'])->update([
                    'stock_on_hand' => $newOnHand,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
                $this->db->table('inventory_movements')->insert([
                    'variant_id'      => $variant['id'],
                    'movement_type'   => 'return_restock',
                    'quantity_change' => $qty,
                    'previous_stock'  => $prevOnHand,
                    'new_stock'       => $newOnHand,
                    'reason'          => 'Restocked from cancelled order #' . $orderId,
                    'reference_type'  => 'order',
                    'reference_id'    => $orderId,
                    'admin_user_id'   => $adminUserId,
                    'created_at'      => date('Y-m-d H:i:s'),
                ]);
            }

            $this->db->table('inventory_reservations')->where('id', $res['id'])->update([
                'status'     => 'released',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /** Movement types an administrator may record by hand. */
    public const MANUAL_TYPES = ['addition', 'reduction', 'correction', 'return_restock'];

    /**
     * Admin manual stock adjustment with movement history.
     */
    public function adjustStock(int $variantId, string $movementType, int $quantity, string $reason, ?int $adminUserId = null): array
    {
        if (! in_array($movementType, self::MANUAL_TYPES, true)) {
            return ['success' => false, 'message' => 'Unknown stock movement type.'];
        }
        if ($quantity < 0 || $quantity > 100000 || ($quantity === 0 && $movementType !== 'correction')) {
            return ['success' => false, 'message' => 'Enter a quantity from 1 to 100000 (0 is only valid when setting an exact figure).'];
        }
        $reason = mb_substr($reason, 0, 255);

        $this->db->transStart();

        $variant = $this->db->query('SELECT * FROM product_variants WHERE id = ? FOR UPDATE', [$variantId])->getRowArray();
        if (! $variant) {
            $this->db->transRollback();
            return ['success' => false, 'message' => 'Variant not found.'];
        }

        $prev = (int) $variant['stock_on_hand'];
        if ($movementType === 'addition' || $movementType === 'return_restock') {
            $new = $prev + $quantity;
            $delta = $quantity;
        } elseif ($movementType === 'reduction') {
            $delta = -abs($quantity);
            $new = max((int) $variant['reserved_stock'], $prev + $delta);
            $delta = $new - $prev;
        } else {
            // correction (set exact)
            $new = max((int) $variant['reserved_stock'], $quantity);
            $delta = $new - $prev;
        }

        $this->db->table('product_variants')->where('id', $variantId)->update([
            'stock_on_hand' => $new,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->db->table('inventory_movements')->insert([
            'variant_id'      => $variantId,
            'movement_type'   => $movementType,
            'quantity_change' => $delta,
            'previous_stock'  => $prev,
            'new_stock'       => $new,
            'reason'          => $reason ?: 'Manual adjustment',
            'reference_type'  => 'admin_adjustment',
            'admin_user_id'   => $adminUserId,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Failed to update stock.'];
        }

        $clamped = $movementType !== 'addition' && $movementType !== 'return_restock'
            && ($movementType === 'correction' ? $quantity : $prev - $quantity) < (int) $variant['reserved_stock'];

        return [
            'success'       => true,
            'message'       => $clamped
                ? 'Stock set to ' . $new . ': ' . (int) $variant['reserved_stock'] . ' units are reserved for orders and cannot be removed.'
                : 'Stock updated to ' . $new . ' on hand.',
            'previous'      => $prev,
            'stock_on_hand' => $new,
            'available'     => max(0, $new - (int) $variant['reserved_stock']),
        ];
    }

    /**
     * Bring every active variant of a product to zero available stock. Units reserved
     * for existing orders stay on hand.
     */
    public function markProductOutOfStock(int $productId, ?int $adminUserId = null): array
    {
        $this->db->transBegin();
        $variants = $this->db->query('SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 FOR UPDATE', [$productId])->getResultArray();
        if (! $variants) {
            $this->db->transRollback();
            return ['success' => false, 'message' => 'This product has no active variants.'];
        }

        $changed = 0;
        $reserved = 0;
        foreach ($variants as $variant) {
            $prev = (int) $variant['stock_on_hand'];
            $new = (int) $variant['reserved_stock'];
            $reserved += $new;
            if ($prev <= $new) {
                continue;
            }
            $this->db->table('product_variants')->where('id', $variant['id'])->update(['stock_on_hand' => $new, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->db->table('inventory_movements')->insert([
                'variant_id'      => $variant['id'],
                'movement_type'   => 'correction',
                'quantity_change' => $new - $prev,
                'previous_stock'  => $prev,
                'new_stock'       => $new,
                'reason'          => 'Marked out of stock',
                'reference_type'  => 'admin_adjustment',
                'admin_user_id'   => $adminUserId,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
            $changed++;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return ['success' => false, 'message' => 'Stock could not be updated.'];
        }
        $this->db->transCommit();

        return [
            'success' => true,
            'message' => ($changed ? "Marked out of stock ({$changed} variants updated)." : 'Already out of stock.')
                . ($reserved ? " {$reserved} reserved units are kept for existing orders." : ''),
        ];
    }

    /**
     * Add stock to several variants of one product at once, all or nothing.
     *
     * @param array<int, int> $quantities variant id => units to add
     */
    public function restock(int $productId, array $quantities, string $movementType, string $reason, ?int $adminUserId = null): array
    {
        $quantities = array_filter($quantities, static fn ($q) => $q !== 0);
        if (! $quantities) {
            return ['success' => false, 'message' => 'Enter a quantity for at least one variant.'];
        }
        if (! in_array($movementType, ['addition', 'return_restock'], true)) {
            return ['success' => false, 'message' => 'Unknown stock movement type.'];
        }

        $owned = array_map('intval', array_column($this->db->table('product_variants')->select('id')->where('product_id', $productId)->get()->getResultArray(), 'id'));

        // every row is checked before the first one is written
        foreach ($quantities as $variantId => $quantity) {
            if (! in_array((int) $variantId, $owned, true)) {
                return ['success' => false, 'message' => 'A variant does not belong to this product.'];
            }
            if ($quantity < 0 || $quantity > 100000) {
                return ['success' => false, 'message' => 'Quantities must be between 0 and 100000.'];
            }
        }

        $this->db->transBegin();
        foreach ($quantities as $variantId => $quantity) {
            $result = $this->adjustStock((int) $variantId, $movementType, (int) $quantity, $reason ?: 'Restock', $adminUserId);
            if (! $result['success']) {
                $this->db->transRollback();
                return $result;
            }
        }
        $this->db->transCommit();

        return ['success' => true, 'message' => array_sum($quantities) . ' units added across ' . count($quantities) . ' variants.'];
    }
}
