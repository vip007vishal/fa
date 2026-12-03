<?php

namespace App\Controllers\Store;

use App\Controllers\BaseController;
use App\Services\CartService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class BaseStoreController extends BaseController
{
    protected BaseConnection $db;
    protected CartService $cartService;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->db          = Database::connect();
        $this->cartService = new CartService($this->db);
    }

    protected function getCustomerId(): ?int
    {
        $id = session()->get('customer_user_id');
        return $id ? (int) $id : null;
    }

    protected function getSessionKey(): string
    {
        $session = session();
        if (! $session->get('fox_guest_key')) {
            $session->set('fox_guest_key', bin2hex(random_bytes(16)));
        }
        return (string) $session->get('fox_guest_key');
    }

    /**
     * Common view data for header, mega-menu, announcement, and mini-cart.
     */
    protected function storeViewData(array $extra = []): array
    {
        $userId = $this->getCustomerId();
        $sessId = $this->getSessionKey();

        $categories = $this->db->table('categories')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $announcement = $this->db->table('homepage_sections')
            ->where('section_key', 'announcement')
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        $cart = $this->cartService->getCartSummary($userId, $sessId);

        // Wishlist count & product IDs
        $wishlistProductIds = [];
        $wl = $userId
            ? $this->db->table('wishlists')->where('user_id', $userId)->get()->getRowArray()
            : $this->db->table('wishlists')->where('session_id', $sessId)->get()->getRowArray();
        if ($wl) {
            $rows = $this->db->table('wishlist_items')->select('product_id')->where('wishlist_id', $wl['id'])->get()->getResultArray();
            $wishlistProductIds = array_map('intval', array_column($rows, 'product_id'));
        }

        return array_merge([
            'navCategories'      => $categories,
            'announcementText'   => $announcement['title'] ?? 'COMPLIMENTARY SHIPPING ON ORDERS ABOVE ₹2,999',
            'cartSummary'        => $cart,
            'wishlistProductIds' => $wishlistProductIds,
            'wishlistCount'      => count($wishlistProductIds),
            'customerUser'       => $userId ? $this->db->table('users')->select('id, name, email, phone')->where('id', $userId)->get()->getRowArray() : null,
            'isHeroHeader'       => false,
        ], $extra);
    }

    /**
     * Helper to attach primary/alt images and variants to a list of product rows.
     */
    protected function hydrateProducts(array $products): array
    {
        if (empty($products)) {
            return [];
        }
        $ids = array_column($products, 'id');

        $imagesByProd = [];
        foreach ($this->db->table('product_images')->whereIn('product_id', $ids)->orderBy('is_primary', 'DESC')->orderBy('sort_order', 'ASC')->get()->getResultArray() as $img) {
            $imagesByProd[(int) $img['product_id']][] = $img;
        }

        $variantsByProd = [];
        foreach ($this->db->table('product_variants pv')
            ->select('pv.id, pv.product_id, pv.colour_id, pv.size_id, pv.stock_on_hand, pv.reserved_stock,
                      pc.name AS colour_name, pc.hex_code AS colour_hex, ps.name AS size_name, ps.sort_order AS size_order')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id')
            ->whereIn('pv.product_id', $ids)
            ->where('pv.is_active', 1)
            ->orderBy('ps.sort_order', 'ASC')
            ->get()
            ->getResultArray() as $v) {
            $v['available_stock'] = max(0, (int) $v['stock_on_hand'] - (int) $v['reserved_stock']);
            $variantsByProd[(int) $v['product_id']][] = $v;
        }

        foreach ($products as &$p) {
            $pid = (int) $p['id'];
            $imgs = $imagesByProd[$pid] ?? [];
            $p['main_image'] = $imgs[0]['image_path'] ?? '/assets/images/branding/placeholder-garment.png';
            $p['alt_image']  = $imgs[1]['image_path'] ?? $p['main_image'];
            $p['variants']   = $variantsByProd[$pid] ?? [];

            $regular = (float) $p['regular_price'];
            $sale    = $p['sale_price'] !== null ? (float) $p['sale_price'] : null;
            $p['effective_price'] = ($sale !== null && $sale > 0 && $sale < $regular) ? $sale : $regular;
            $p['has_discount']    = ($sale !== null && $sale > 0 && $sale < $regular);

            // Unique colours
            $colours = [];
            foreach ($p['variants'] as $v) {
                $colours[$v['colour_id']] = ['id' => $v['colour_id'], 'name' => $v['colour_name'], 'hex' => $v['colour_hex']];
            }
            $p['colours'] = array_values($colours);
        }

        return $products;
    }
}
