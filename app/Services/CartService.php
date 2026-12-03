<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class CartService
{
    protected BaseConnection $db;
    protected InventoryService $inventory;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db        = $db ?? Database::connect();
        $this->inventory = new InventoryService($this->db);
    }

    /**
     * Resolve or create the active cart strictly by ownership.
     * Authenticated customers resolve by user_id only; guests resolve by session_id + user_id IS NULL.
     */
    public function getOrCreateCart(?int $userId, string $sessionId): array
    {
        if ($userId) {
            $cart = $this->db->table('carts')->where('user_id', $userId)->get()->getRowArray();
            if ($cart) {
                return $cart;
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('carts')->insert([
                'user_id'    => $userId,
                'session_id' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $this->db->table('carts')->where('id', $this->db->insertID())->get()->getRowArray();
        }

        $cart = $this->db->table('carts')
            ->where('session_id', $sessionId)
            ->where('user_id IS NULL', null, false)
            ->get()
            ->getRowArray();
        if ($cart) {
            return $cart;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('carts')->insert([
            'user_id'    => null,
            'session_id' => $sessionId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->db->table('carts')->where('id', $this->db->insertID())->get()->getRowArray();
    }

    /**
     * Transactionally merge an anonymous guest cart into a customer's persistent cart.
     */
    public function mergeGuestIntoCustomer(string $guestSessionId, int $userId): array
    {
        if ($guestSessionId === '' || $userId <= 0) {
            return ['merged' => 0, 'skipped' => 0, 'notices' => []];
        }

        $this->db->transStart();

        $guestCart = $this->db->table('carts')
            ->where('session_id', $guestSessionId)
            ->where('user_id IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $guestCart) {
            $this->db->transComplete();
            return ['merged' => 0, 'skipped' => 0, 'notices' => []];
        }

        $customerCart = $this->db->table('carts')->where('user_id', $userId)->get()->getRowArray();
        $now          = date('Y-m-d H:i:s');
        $merged       = 0;
        $skipped      = 0;
        $notices      = [];

        if (! $customerCart) {
            // Claim the guest cart and detach the guest session_id, then validate its items against live stock.
            $this->db->table('carts')->where('id', (int) $guestCart['id'])->update([
                'user_id'    => $userId,
                'session_id' => null,
                'updated_at' => $now,
            ]);
            $customerCartId = (int) $guestCart['id'];
            $items          = $this->db->table('cart_items')->where('cart_id', $customerCartId)->get()->getResultArray();

            foreach ($items as $item) {
                $variant = $this->db->table('product_variants pv')
                    ->select('pv.stock_on_hand, pv.reserved_stock, pv.is_active, p.is_published, p.name')
                    ->join('products p', 'p.id = pv.product_id')
                    ->where('pv.id', (int) $item['variant_id'])
                    ->get()
                    ->getRowArray();

                $available = $variant ? max(0, (int) $variant['stock_on_hand'] - (int) $variant['reserved_stock']) : 0;
                if (! $variant || ! (int) $variant['is_published'] || ! (int) $variant['is_active'] || $available <= 0) {
                    $this->db->table('cart_items')->where('id', (int) $item['id'])->delete();
                    $skipped++;
                    $notices[] = ($variant['name'] ?? 'An item') . ' is no longer available and was removed.';
                    continue;
                }

                $qty = (int) $item['quantity'];
                if ($qty > $available) {
                    $this->db->table('cart_items')->where('id', (int) $item['id'])->update([
                        'quantity'   => $available,
                        'updated_at' => $now,
                    ]);
                    $notices[] = sprintf('%s quantity was adjusted to %d due to available stock.', $variant['name'], $available);
                }
                $merged++;
            }

            $this->db->transComplete();
            return ['merged' => $merged, 'skipped' => $skipped, 'notices' => $notices];
        }

        $guestItems = $this->db->table('cart_items')
            ->where('cart_id', (int) $guestCart['id'])
            ->get()
            ->getResultArray();

        foreach ($guestItems as $gItem) {
            $variantId = (int) $gItem['variant_id'];
            $variant   = $this->db->query(
                'SELECT pv.id, pv.stock_on_hand, pv.reserved_stock, pv.is_active, p.is_published, p.name
                 FROM product_variants pv
                 JOIN products p ON p.id = pv.product_id
                 WHERE pv.id = ? FOR UPDATE',
                [$variantId]
            )->getRowArray();

            if (! $variant || ! (int) $variant['is_published'] || ! (int) $variant['is_active']) {
                $skipped++;
                $notices[] = ($variant['name'] ?? 'An item') . ' is no longer available.';
                continue;
            }

            $available = max(0, (int) $variant['stock_on_hand'] - (int) $variant['reserved_stock']);
            $existing  = $this->db->table('cart_items')
                ->where('cart_id', (int) $customerCart['id'])
                ->where('variant_id', $variantId)
                ->get()
                ->getRowArray();

            $existingQty = $existing ? (int) $existing['quantity'] : 0;
            $desiredQty  = $existingQty + (int) $gItem['quantity'];
            $targetQty   = min($available, $desiredQty);

            if ($targetQty <= $existingQty) {
                $skipped++;
                $notices[] = sprintf('%s could not be merged (only %d available in stock).', $variant['name'], $available);
                continue;
            }

            if ($targetQty < $desiredQty) {
                $notices[] = sprintf('%s quantity was adjusted to %d due to available stock.', $variant['name'], $targetQty);
            }

            if ($existing) {
                $this->db->table('cart_items')->where('id', (int) $existing['id'])->update([
                    'quantity'          => $targetQty,
                    'added_from_studio' => ((int) $existing['added_from_studio'] || (int) $gItem['added_from_studio']) ? 1 : 0,
                    'updated_at'        => $now,
                ]);
            } else {
                $this->db->table('cart_items')->insert([
                    'cart_id'           => (int) $customerCart['id'],
                    'product_id'        => (int) $gItem['product_id'],
                    'variant_id'        => $variantId,
                    'quantity'          => $targetQty,
                    'added_from_studio' => (int) $gItem['added_from_studio'],
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
            $merged++;
        }

        // Preserve existing customer coupon if set; otherwise adopt valid guest coupon
        if (empty($customerCart['coupon_id']) && ! empty($guestCart['coupon_id'])) {
            $this->db->table('carts')->where('id', (int) $customerCart['id'])->update([
                'coupon_id'  => (int) $guestCart['coupon_id'],
                'updated_at' => $now,
            ]);
        }

        // Retire the guest cart so it can never be claimed again
        $this->db->table('carts')->where('id', (int) $guestCart['id'])->delete();
        $this->db->transComplete();

        return ['merged' => $merged, 'skipped' => $skipped, 'notices' => $notices];
    }

    /**
     * Detach any user-owned cart from a guest session identifier on logout.
     */
    public function detachUserCartSession(?int $userId, ?string $sessionId): void
    {
        if ($userId) {
            $this->db->table('carts')
                ->where('user_id', $userId)
                ->update(['session_id' => null]);
        }

        if ($sessionId) {
            $this->db->table('carts')
                ->where('session_id', $sessionId)
                ->where('user_id IS NOT NULL', null, false)
                ->update(['session_id' => null]);
        }
    }

    /**
     * Add a single variant to the cart with server-side stock validation.
     */
    public function addItem(?int $userId, string $sessionId, int $variantId, int $quantity = 1, bool $fromStudio = false): array
    {
        if ($quantity < 1 || $quantity > 20) {
            return ['success' => false, 'message' => 'Quantity must be between 1 and 20.'];
        }

        $variant = $this->db->table('product_variants pv')
            ->select('pv.*, p.id AS prod_id, p.name AS product_name, p.is_published')
            ->join('products p', 'p.id = pv.product_id')
            ->where('pv.id', $variantId)
            ->get()
            ->getRowArray();

        if (! $variant || ! (int) $variant['is_published'] || ! (int) $variant['is_active']) {
            return ['success' => false, 'message' => 'Selected item is currently unavailable.'];
        }

        $cart = $this->getOrCreateCart($userId, $sessionId);
        $existing = $this->db->table('cart_items')
            ->where('cart_id', $cart['id'])
            ->where('variant_id', $variantId)
            ->get()
            ->getRowArray();

        $desiredQty = $quantity + ($existing ? (int) $existing['quantity'] : 0);
        $available  = max(0, (int) $variant['stock_on_hand'] - (int) $variant['reserved_stock']);

        if ($available < $desiredQty) {
            return [
                'success' => false,
                'message' => sprintf('Only %d unit(s) available for %s.', $available, $variant['product_name']),
            ];
        }

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $this->db->table('cart_items')->where('id', $existing['id'])->update([
                'quantity'          => $desiredQty,
                'added_from_studio' => $fromStudio ? 1 : (int) $existing['added_from_studio'],
                'updated_at'        => $now,
            ]);
        } else {
            $this->db->table('cart_items')->insert([
                'cart_id'           => $cart['id'],
                'product_id'        => (int) $variant['prod_id'],
                'variant_id'        => $variantId,
                'quantity'          => $quantity,
                'added_from_studio' => $fromStudio ? 1 : 0,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        return [
            'success' => true,
            'message' => $variant['product_name'] . ' added to your bag.',
            'cart'    => $this->getCartSummary($userId, $sessionId),
        ];
    }

    /**
     * Transactionally add all 3 garments from FOX Style Studio (or reject all if any fails).
     */
    public function addLook(?int $userId, string $sessionId, array $variantIds): array
    {
        if (count($variantIds) !== 3) {
            return ['success' => false, 'message' => 'Please select Top, Bottom, and Footwear sizes before adding the look.'];
        }

        $this->db->transStart();
        $cart = $this->getOrCreateCart($userId, $sessionId);

        // Aggregate quantities in case the same variant appears more than once
        $counts = array_count_values(array_map('intval', $variantIds));
        $now = date('Y-m-d H:i:s');

        foreach ($counts as $variantId => $qtyToAdd) {
            $variant = $this->db->query(
                'SELECT pv.*, p.id AS prod_id, p.name AS product_name, p.is_published, pc.name AS colour_name, ps.name AS size_name
                 FROM product_variants pv
                 JOIN products p ON p.id = pv.product_id
                 JOIN product_colours pc ON pc.id = pv.colour_id
                 JOIN product_sizes ps ON ps.id = pv.size_id
                 WHERE pv.id = ? FOR UPDATE',
                [$variantId]
            )->getRowArray();

            if (! $variant || ! (int) $variant['is_published'] || ! (int) $variant['is_active']) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'One of the selected garments is no longer published or available.'];
            }

            $existing = $this->db->table('cart_items')
                ->where('cart_id', $cart['id'])
                ->where('variant_id', $variantId)
                ->get()
                ->getRowArray();

            $desiredQty = $qtyToAdd + ($existing ? (int) $existing['quantity'] : 0);
            $available  = max(0, (int) $variant['stock_on_hand'] - (int) $variant['reserved_stock']);

            if ($available < $desiredQty) {
                $this->db->transRollback();
                return [
                    'success' => false,
                    'message' => sprintf(
                        '%s (%s / %s) has only %d unit(s) available.',
                        $variant['product_name'],
                        $variant['colour_name'],
                        $variant['size_name'],
                        $available
                    ),
                ];
            }

            if ($existing) {
                $this->db->table('cart_items')->where('id', $existing['id'])->update([
                    'quantity'          => $desiredQty,
                    'added_from_studio' => 1,
                    'updated_at'        => $now,
                ]);
            } else {
                $this->db->table('cart_items')->insert([
                    'cart_id'           => $cart['id'],
                    'product_id'        => (int) $variant['prod_id'],
                    'variant_id'        => $variantId,
                    'quantity'          => $qtyToAdd,
                    'added_from_studio' => 1,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['success' => false, 'message' => 'Could not add the look to your bag. Please try again.'];
        }

        return [
            'success' => true,
            'message' => 'Complete look added to your bag.',
            'cart'    => $this->getCartSummary($userId, $sessionId),
        ];
    }

    public function updateQuantity(?int $userId, string $sessionId, int $itemId, int $quantity): array
    {
        $cart = $this->getOrCreateCart($userId, $sessionId);
        $item = $this->db->table('cart_items')
            ->where('id', $itemId)
            ->where('cart_id', $cart['id'])
            ->get()
            ->getRowArray();

        if (! $item) {
            return ['success' => false, 'message' => 'Cart item not found.'];
        }

        if ($quantity <= 0) {
            $this->db->table('cart_items')->where('id', $itemId)->delete();
            return ['success' => true, 'message' => 'Item removed.', 'cart' => $this->getCartSummary($userId, $sessionId)];
        }

        $available = $this->inventory->getAvailableStock((int) $item['variant_id']);
        if ($available < $quantity) {
            return ['success' => false, 'message' => sprintf('Only %d unit(s) available in stock.', $available)];
        }

        $this->db->table('cart_items')->where('id', $itemId)->update([
            'quantity'   => $quantity,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return ['success' => true, 'message' => 'Bag updated.', 'cart' => $this->getCartSummary($userId, $sessionId)];
    }

    public function removeItem(?int $userId, string $sessionId, int $itemId): array
    {
        $cart = $this->getOrCreateCart($userId, $sessionId);
        $this->db->table('cart_items')
            ->where('id', $itemId)
            ->where('cart_id', $cart['id'])
            ->delete();

        return ['success' => true, 'message' => 'Item removed from bag.', 'cart' => $this->getCartSummary($userId, $sessionId)];
    }

    public function applyCoupon(?int $userId, string $sessionId, string $code): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            $cart = $this->getOrCreateCart($userId, $sessionId);
            $this->db->table('carts')->where('id', $cart['id'])->update(['coupon_id' => null]);
            return ['success' => true, 'message' => 'Coupon removed.', 'cart' => $this->getCartSummary($userId, $sessionId)];
        }

        $coupon = $this->db->table('coupons')
            ->where('code', $code)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $coupon) {
            return ['success' => false, 'message' => 'Invalid or inactive coupon code.'];
        }

        $now = date('Y-m-d H:i:s');
        if ($coupon['starts_at'] && $coupon['starts_at'] > $now) {
            return ['success' => false, 'message' => 'This coupon is not active yet.'];
        }
        if ($coupon['expires_at'] && $coupon['expires_at'] < $now) {
            return ['success' => false, 'message' => 'This coupon has expired.'];
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['success' => false, 'message' => 'This coupon has reached its usage limit.'];
        }

        $cart = $this->getOrCreateCart($userId, $sessionId);
        $summary = $this->getCartSummary($userId, $sessionId);
        if ($summary['subtotal'] < (float) $coupon['min_order_amount']) {
            return [
                'success' => false,
                'message' => 'Minimum order amount for this coupon is ₹' . number_format((float) $coupon['min_order_amount'], 0),
            ];
        }

        $this->db->table('carts')->where('id', $cart['id'])->update(['coupon_id' => $coupon['id']]);
        return [
            'success' => true,
            'message' => 'Coupon ' . $coupon['code'] . ' applied.',
            'cart'    => $this->getCartSummary($userId, $sessionId),
        ];
    }

    /**
     * Authoritative server-side cart calculation.
     */
    public function getCartSummary(?int $userId, string $sessionId): array
    {
        $cart = $this->getOrCreateCart($userId, $sessionId);

        $rows = $this->db->table('cart_items ci')
            ->select('ci.id AS item_id, ci.quantity, ci.added_from_studio,
                      pv.id AS variant_id, pv.sku AS variant_sku, pv.stock_on_hand, pv.reserved_stock,
                      pv.regular_price_override, pv.sale_price_override,
                      p.id AS product_id, p.name AS product_name, p.slug AS product_slug,
                      p.regular_price, p.sale_price, p.is_published,
                      pc.name AS colour_name, pc.hex_code AS colour_hex,
                      ps.name AS size_name,
                      (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS image_path')
            ->join('product_variants pv', 'pv.id = ci.variant_id')
            ->join('products p', 'p.id = ci.product_id')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id')
            ->where('ci.cart_id', $cart['id'])
            ->orderBy('ci.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $items = [];
        $subtotal = 0.0;
        $totalQty = 0;

        foreach ($rows as $row) {
            $regular = $row['regular_price_override'] !== null ? (float) $row['regular_price_override'] : (float) $row['regular_price'];
            $sale    = $row['sale_price_override'] !== null ? (float) $row['sale_price_override'] : ($row['sale_price'] !== null ? (float) $row['sale_price'] : null);
            $unitPrice = ($sale !== null && $sale > 0 && $sale < $regular) ? $sale : $regular;
            $qty = (int) $row['quantity'];
            $lineTotal = $unitPrice * $qty;
            $available = max(0, (int) $row['stock_on_hand'] - (int) $row['reserved_stock']);

            $subtotal += $lineTotal;
            $totalQty += $qty;

            $items[] = [
                'item_id'           => (int) $row['item_id'],
                'product_id'        => (int) $row['product_id'],
                'variant_id'        => (int) $row['variant_id'],
                'product_name'      => $row['product_name'],
                'product_slug'      => $row['product_slug'],
                'sku'               => $row['variant_sku'],
                'colour_name'       => $row['colour_name'],
                'colour_hex'        => $row['colour_hex'],
                'size_name'         => $row['size_name'],
                'image_path'        => $row['image_path'] ?: '/assets/images/branding/placeholder-garment.png',
                'regular_price'     => $regular,
                'unit_price'        => $unitPrice,
                'quantity'          => $qty,
                'line_total'        => $lineTotal,
                'available_stock'   => $available,
                'in_stock'          => $available >= $qty && (int) $row['is_published'] === 1,
                'added_from_studio' => (bool) $row['added_from_studio'],
            ];
        }

        // Coupon discount
        $discount = 0.0;
        $couponCode = null;
        if (! empty($cart['coupon_id']) && $subtotal > 0) {
            $coupon = $this->db->table('coupons')
                ->where('id', $cart['coupon_id'])
                ->where('is_active', 1)
                ->get()
                ->getRowArray();

            if ($coupon && $subtotal >= (float) $coupon['min_order_amount']) {
                $couponCode = $coupon['code'];
                if ($coupon['discount_type'] === 'percentage') {
                    $discount = round($subtotal * ((float) $coupon['discount_value'] / 100), 2);
                    if ($coupon['max_discount_amount'] !== null) {
                        $discount = min($discount, (float) $coupon['max_discount_amount']);
                    }
                } else {
                    $discount = min($subtotal, (float) $coupon['discount_value']);
                }
            }
        }

        // Shipping calculation (free above threshold from shipping_zones)
        $shipping = 0.0;
        if ($subtotal > 0) {
            $zone = $this->db->table('shipping_zones')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
            if ($zone && ($subtotal - $discount) < (float) $zone['free_shipping_threshold']) {
                $shipping = (float) $zone['flat_rate'];
            }
        }

        $total = max(0.0, $subtotal - $discount + $shipping);

        return [
            'cart_id'     => (int) $cart['id'],
            'items'       => $items,
            'item_count'  => $totalQty,
            'subtotal'    => round($subtotal, 2),
            'discount'    => round($discount, 2),
            'coupon_code' => $couponCode,
            'shipping'    => round($shipping, 2),
            'total'       => round($total, 2),
        ];
    }

    public function clearCart(int $cartId): void
    {
        $this->db->table('cart_items')->where('cart_id', $cartId)->delete();
        $this->db->table('carts')->where('id', $cartId)->update(['coupon_id' => null]);
    }
}
