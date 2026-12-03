<?php

namespace App\Controllers\Cart;

use App\Controllers\Store\BaseStoreController;
use App\Services\StyleStudioService;

class CartController extends BaseStoreController
{
    public function index(): string
    {
        return view('cart/index', $this->storeViewData([
            'pageTitle' => 'Shopping Bag — FOX APPARELS',
        ]));
    }

    public function wishlist(): string
    {
        $data = $this->storeViewData(['pageTitle' => 'Saved Wishlist — FOX APPARELS']);
        $ids = $data['wishlistProductIds'];
        $products = [];
        if (! empty($ids)) {
            $rows = $this->db->table('products p')
                ->select('p.*, c.name AS category_name, c.slug AS category_slug')
                ->join('categories c', 'c.id = p.category_id')
                ->whereIn('p.id', $ids)
                ->where('p.is_published', 1)
                ->get()
                ->getResultArray();
            $products = $this->hydrateProducts($rows);
        }
        $data['products'] = $products;
        return view('storefront/wishlist', $data);
    }

    public function ajaxGet()
    {
        $cart = $this->cartService->getCartSummary($this->getCustomerId(), $this->getSessionKey());
        return fox_json(true, 'OK', $cart);
    }

    public function ajaxAdd()
    {
        $variantId = (int) $this->request->getPost('variant_id');
        $qty       = (int) ($this->request->getPost('quantity') ?: 1);
        $res = $this->cartService->addItem($this->getCustomerId(), $this->getSessionKey(), $variantId, $qty);
        return fox_json($res['success'], $res['message'], $res['success'] ? ['cart' => $res['cart']] : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxUpdate()
    {
        $itemId = (int) $this->request->getPost('item_id');
        $qty    = (int) $this->request->getPost('quantity');
        $res = $this->cartService->updateQuantity($this->getCustomerId(), $this->getSessionKey(), $itemId, $qty);
        return fox_json($res['success'], $res['message'], $res['success'] ? ['cart' => $res['cart']] : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxRemove()
    {
        $itemId = (int) $this->request->getPost('item_id');
        if ($itemId <= 0) {
            return fox_json(false, 'Invalid cart item.', [], [], 422);
        }
        $res = $this->cartService->removeItem($this->getCustomerId(), $this->getSessionKey(), $itemId);
        return fox_json($res['success'], $res['message'], $res['success'] ? ['cart' => $res['cart']] : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxApplyCoupon()
    {
        $code = (string) $this->request->getPost('code');
        $res = $this->cartService->applyCoupon($this->getCustomerId(), $this->getSessionKey(), $code);
        return fox_json($res['success'], $res['message'], $res['success'] ? ['cart' => $res['cart']] : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxWishlistToggle()
    {
        $productId = (int) $this->request->getPost('product_id');
        if ($productId <= 0) {
            return fox_json(false, 'Invalid product.', [], [], 422);
        }

        $res = $this->wishlistService->toggle($this->getCustomerId(), $this->getSessionKey(), $productId);
        return fox_json(true, $res['message'], [
            'in_wishlist' => $res['in_wishlist'],
            'count'       => $res['count'],
        ]);
    }

    public function ajaxWishlistRemove()
    {
        $productId = (int) $this->request->getPost('product_id');
        if ($productId <= 0) {
            return fox_json(false, 'Invalid product.', [], [], 422);
        }

        $res = $this->wishlistService->remove($this->getCustomerId(), $this->getSessionKey(), $productId);
        return fox_json(true, $res['message'], [
            'in_wishlist' => false,
            'removed'     => $res['removed'],
            'count'       => $res['count'],
        ]);
    }

    public function ajaxNewsletter()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return fox_json(false, 'Please enter a valid email address.', [], [], 422);
        }

        $exists = $this->db->table('newsletter_subscribers')->where('email', $email)->get()->getRowArray();
        if ($exists) {
            return fox_json(true, 'You are already subscribed to FOX APPARELS dispatches.');
        }

        $this->db->table('newsletter_subscribers')->insert([
            'email'         => $email,
            'status'        => 'subscribed',
            'subscribed_at' => date('Y-m-d H:i:s'),
        ]);

        return fox_json(true, 'Welcome to FOX APPARELS. You are now subscribed.');
    }

    public function ajaxStudioShuffle()
    {
        $payload = $this->request->getJSON(true) ?? [];
        $studioService = new StyleStudioService($this->db);
        $data = $studioService->getStudioData();

        $res = $studioService->shuffleOutfit(
            $data,
            $payload['indices'] ?? ['top' => 0, 'bottom' => 0, 'footwear' => 0],
            $payload['locks'] ?? ['top' => false, 'bottom' => false, 'footwear' => false],
            ! empty($payload['mood_id']) ? (int) $payload['mood_id'] : null,
            ! empty($payload['target_slot']) ? (string) $payload['target_slot'] : null,
            $payload['recent_combos'] ?? [],
            ! empty($payload['audience']) ? (string) $payload['audience'] : null,
            isset($payload['theme_cycle_index']) && is_numeric($payload['theme_cycle_index']) ? (int) $payload['theme_cycle_index'] : null
        );

        return fox_json($res['success'], $res['message'] ?? 'Shuffled', $res['success'] ? $res : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxStudioAddLook()
    {
        $payload = $this->request->getJSON(true) ?? [];
        $variantIds = $payload['variant_ids'] ?? [];
        $res = $this->cartService->addLook($this->getCustomerId(), $this->getSessionKey(), $variantIds);
        return fox_json($res['success'], $res['message'], $res['success'] ? ['cart' => $res['cart']] : [], [], $res['success'] ? 200 : 422);
    }

    public function ajaxStudioSaveLook()
    {
        $userId = $this->getCustomerId();
        if (! $userId) {
            return fox_json(false, 'Sign in to save this look.', ['login_url' => '/account/login'], [], 401);
        }

        $payload = $this->request->getJSON(true) ?? [];
        if (empty($payload['top_item_id']) || empty($payload['bottom_item_id']) || empty($payload['footwear_item_id'])) {
            return fox_json(false, 'Incomplete look selection.', [], [], 422);
        }

        $studioService = new StyleStudioService($this->db);
        $res = $studioService->saveLook($userId, $this->getSessionKey(), $payload);
        return fox_json($res['success'], $res['message'] ?? 'Look saved.', $res['success'] ? $res : [], [], $res['success'] ? 200 : 422);
    }
}
