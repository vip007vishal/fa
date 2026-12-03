<?php

namespace App\Controllers\Store;

use App\Controllers\BaseController;
use App\Services\CartService;
use App\Services\WishlistService;
use CodeIgniter\Database\BaseConnection;
use Config\Database;

class BaseStoreController extends BaseController
{
    protected BaseConnection $db;
    protected CartService $cartService;
    protected WishlistService $wishlistService;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->db              = Database::connect();
        $this->cartService     = new CartService($this->db);
        $this->wishlistService = new WishlistService($this->db);
        $this->response->setHeader('Cache-Control', 'private, no-store, no-cache, must-revalidate');
        $this->response->setHeader('Pragma', 'no-cache');
    }

    protected function getCustomerId(): ?int
    {
        $session = session();
        if (! $session->get('customer_logged_in') || $session->get('admin_logged_in')) {
            return null;
        }
        $id = $session->get('customer_user_id');
        return $id ? (int) $id : null;
    }

    protected function getAdminPreview(): ?array
    {
        $session = session();
        $adminId = (int) $session->get('admin_user_id');
        if (! $session->get('admin_logged_in') || $adminId <= 0) {
            return null;
        }
        $admin = $this->db->table('users')
            ->select('id, name, email')
            ->where('id', $adminId)
            ->where('is_admin', 1)
            ->where('status', 'active')
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $admin ?: null;
    }

    protected function getSessionKey(): string
    {
        $session = session();
        if (! $session->get('fox_guest_key')) {
            $session->set('fox_guest_key', bin2hex(random_bytes(16)));
        }
        return (string) $session->get('fox_guest_key');
    }

    protected function rotateGuestSessionKey(): string
    {
        $key = bin2hex(random_bytes(16));
        session()->set('fox_guest_key', $key);
        return $key;
    }

    /**
     * Common view data for header, mega-menu and mini-cart.
     */
    protected function storeViewData(array $extra = []): array
    {
        $userId = $this->getCustomerId();
        $sessId = $this->getSessionKey();

        $categories = $this->db->table('categories')
            ->where('is_active', 1)
            ->where('show_in_menu', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $slotLabels = [
            'top'      => 'Tops',
            'bottom'   => 'Bottoms',
            'footwear' => 'Footwear',
            'more'     => 'More categories',
        ];
        $grouped = ['top' => [], 'bottom' => [], 'footwear' => [], 'more' => []];
        foreach ($categories as $cat) {
            $slot = in_array($cat['studio_slot'] ?? '', ['top', 'bottom', 'footwear'], true)
                ? $cat['studio_slot']
                : 'more';
            $grouped[$slot][] = $cat;
        }
        $navCategoryGroups = [];
        foreach ($slotLabels as $slot => $label) {
            if (! empty($grouped[$slot])) {
                $navCategoryGroups[] = ['label' => $label, 'items' => $grouped[$slot]];
            }
        }

        $cart               = $this->cartService->getCartSummary($userId, $sessId);
        $wishlistProductIds = $this->wishlistService->getProductIds($userId, $sessId);

        return array_merge([
            'navCategories'      => $categories,
            'navCategoryGroups'  => $navCategoryGroups,
            'cartSummary'        => $cart,
            'wishlistProductIds' => $wishlistProductIds,
            'wishlistCount'      => count($wishlistProductIds),
            'customerUser'       => $userId ? $this->db->table('users')->select('id, name, email, phone')->where('id', $userId)->where('is_admin', 0)->where('status', 'active')->where('deleted_at IS NULL', null, false)->get()->getRowArray() : null,
            'adminPreview'       => $this->getAdminPreview(),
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
