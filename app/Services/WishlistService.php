<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class WishlistService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Resolve the active wishlist strictly by ownership (user_id for authenticated customers,
     * session_id + user_id IS NULL for anonymous guests).
     */
    public function getWishlist(?int $userId, string $sessionId): ?array
    {
        if ($userId) {
            return $this->db->table('wishlists')
                ->where('user_id', $userId)
                ->get()
                ->getRowArray() ?: null;
        }

        return $this->db->table('wishlists')
            ->where('session_id', $sessionId)
            ->where('user_id IS NULL', null, false)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * Return integer product IDs in the active wishlist.
     *
     * @return int[]
     */
    public function getProductIds(?int $userId, string $sessionId): array
    {
        $wl = $this->getWishlist($userId, $sessionId);
        if (! $wl) {
            return [];
        }

        $rows = $this->db->table('wishlist_items')
            ->select('product_id')
            ->where('wishlist_id', (int) $wl['id'])
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'product_id'));
    }

    /**
     * Toggle a product in the active wishlist.
     */
    public function toggle(?int $userId, string $sessionId, int $productId): array
    {
        $now = date('Y-m-d H:i:s');
        $wl  = $this->getWishlist($userId, $sessionId);

        if (! $wl) {
            $this->db->table('wishlists')->insert([
                'user_id'    => $userId,
                'session_id' => $userId ? null : $sessionId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $wlId = (int) $this->db->insertID();
        } else {
            $wlId = (int) $wl['id'];
        }

        $exists = $this->db->table('wishlist_items')
            ->where('wishlist_id', $wlId)
            ->where('product_id', $productId)
            ->get()
            ->getRowArray();

        if ($exists) {
            $this->db->table('wishlist_items')->where('id', $exists['id'])->delete();
            $inWishlist = false;
            $msg        = 'Removed from wishlist.';
        } else {
            $this->db->table('wishlist_items')->insert([
                'wishlist_id' => $wlId,
                'product_id'  => $productId,
                'created_at'  => $now,
            ]);
            $inWishlist = true;
            $msg        = 'Saved to wishlist.';
        }

        $count = $this->db->table('wishlist_items')->where('wishlist_id', $wlId)->countAllResults();

        return [
            'in_wishlist' => $inWishlist,
            'count'       => $count,
            'message'     => $msg,
        ];
    }

    /**
     * Explicitly remove a product from the active wishlist (ownership-validated).
     */
    public function remove(?int $userId, string $sessionId, int $productId): array
    {
        $wl = $this->getWishlist($userId, $sessionId);
        if (! $wl) {
            return [
                'removed' => false,
                'count'   => 0,
                'message' => 'Wishlist is already empty.',
            ];
        }

        $wlId = (int) $wl['id'];
        $this->db->table('wishlist_items')
            ->where('wishlist_id', $wlId)
            ->where('product_id', $productId)
            ->delete();

        $count = $this->db->table('wishlist_items')->where('wishlist_id', $wlId)->countAllResults();

        return [
            'removed' => true,
            'count'   => $count,
            'message' => 'Removed from wishlist.',
        ];
    }

    /**
     * Transactionally merge an anonymous guest wishlist into a customer's wishlist.
     */
    public function mergeGuestIntoCustomer(string $guestSessionId, int $userId): void
    {
        if ($guestSessionId === '' || $userId <= 0) {
            return;
        }

        $this->db->transStart();

        $guestWl = $this->db->table('wishlists')
            ->where('session_id', $guestSessionId)
            ->where('user_id IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (! $guestWl) {
            $this->db->transComplete();
            return;
        }

        $customerWl = $this->db->table('wishlists')
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');

        if (! $customerWl) {
            $this->db->table('wishlists')
                ->where('id', (int) $guestWl['id'])
                ->update([
                    'user_id'    => $userId,
                    'session_id' => null,
                    'updated_at' => $now,
                ]);
            $this->db->transComplete();
            return;
        }

        $guestItems = $this->db->table('wishlist_items')
            ->where('wishlist_id', (int) $guestWl['id'])
            ->get()
            ->getResultArray();

        if (! empty($guestItems)) {
            $existingRows = $this->db->table('wishlist_items')
                ->select('product_id')
                ->where('wishlist_id', (int) $customerWl['id'])
                ->get()
                ->getResultArray();
            $existingIds = array_flip(array_map('intval', array_column($existingRows, 'product_id')));

            foreach ($guestItems as $item) {
                $pid = (int) $item['product_id'];
                if (isset($existingIds[$pid])) {
                    continue;
                }
                $this->db->table('wishlist_items')->insert([
                    'wishlist_id' => (int) $customerWl['id'],
                    'product_id'  => $pid,
                    'variant_id'  => $item['variant_id'],
                    'created_at'  => $item['created_at'] ?? $now,
                ]);
                $existingIds[$pid] = true;
            }
        }

        $this->db->table('wishlists')->where('id', (int) $guestWl['id'])->delete();
        $this->db->transComplete();
    }

    /**
     * Detach any user-owned wishlist from a guest session identifier on logout.
     */
    public function detachUserWishlistSession(?int $userId, ?string $sessionId): void
    {
        if ($userId) {
            $this->db->table('wishlists')
                ->where('user_id', $userId)
                ->update(['session_id' => null]);
        }

        if ($sessionId) {
            $this->db->table('wishlists')
                ->where('session_id', $sessionId)
                ->where('user_id IS NOT NULL', null, false)
                ->update(['session_id' => null]);
        }
    }
}
