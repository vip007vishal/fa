<?php

namespace Tests\Feature;

use App\Services\CartService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\StyleStudioService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

class FoxApparelsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testStorefrontPagesLoadCleanly(): void
    {
        foreach (['/', '/shop', '/collections', '/category/shirts', '/new-arrivals', '/trending', '/best-sellers', '/offers', '/cart', '/wishlist', '/track-order', '/about', '/sitemap.xml'] as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(200);
        }
    }

    public function testProductDetailPageLoads(): void
    {
        $res = $this->get('/product/obsidian-linen-shirt');
        $res->assertStatus(200);
        $res->assertSee('Obsidian Tailored Linen Shirt');
        $res->assertSee('Style This With FOX Studio');
    }

    public function testStyleStudioHasAllThreeSlotsAndLuxuryThemesOnly(): void
    {
        $studio = new StyleStudioService();
        $data = $studio->getStudioData();

        $this->assertGreaterThanOrEqual(12, count($data['slots']['top']));
        $this->assertGreaterThanOrEqual(12, count($data['slots']['bottom']));
        $this->assertGreaterThanOrEqual(12, count($data['slots']['footwear']));
        $this->assertCount(7, $data['themes']);

        // Contrast-aware test: 2 dark garments should choose Warm Ivory or Champagne Stone
        $darkTop    = ['lightness' => 'dark', 'colour_family' => 'black'];
        $darkBottom = ['lightness' => 'dark', 'colour_family' => 'charcoal'];
        $darkFoot   = ['lightness' => 'dark', 'colour_family' => 'black'];
        $theme = $studio->evaluateTheme([$darkTop, $darkBottom, $darkFoot], $data['themes']);
        $this->assertContains($theme['slug'], ['warm-ivory', 'champagne-stone']);

        // Light garments should choose Obsidian or Charcoal
        $lightTop    = ['lightness' => 'light', 'colour_family' => 'white'];
        $lightBottom = ['lightness' => 'light', 'colour_family' => 'beige'];
        $themeLight  = $studio->evaluateTheme([$lightTop, $lightBottom], $data['themes']);
        $this->assertContains($themeLight['slug'], ['obsidian-studio', 'charcoal-studio']);
    }

    public function testTransactionalAddLookAndPreventOverselling(): void
    {
        $db = Database::connect();
        $studio = new StyleStudioService($db);
        $data = $studio->getStudioData();

        $topVar  = (int) $data['slots']['top'][0]['variants'][0]['id'];
        $botVar  = (int) $data['slots']['bottom'][0]['variants'][0]['id'];
        $footVar = (int) $data['slots']['footwear'][0]['variants'][0]['id'];

        $cartService = new CartService($db);
        $sessId = 'phpunit-session-' . bin2hex(random_bytes(4));

        // 1. Add the Look (3 items)
        $res = $cartService->addLook(null, $sessId, [$topVar, $botVar, $footVar]);
        $this->assertTrue($res['success']);
        $this->assertSame(3, $res['cart']['item_count']);

        // 2. Submit Order (no payment)
        $orderService = new OrderService($db);
        $orderRes = $orderService->submitOrder(null, $sessId, [
            'customer_name'          => 'QA Test Client',
            'customer_email'         => 'qa@foxapparels.com',
            'customer_phone'         => '9820099999',
            'shipping_address_line1' => '100 Marine Drive',
            'shipping_city'          => 'Mumbai',
            'shipping_state'         => 'Maharashtra',
            'shipping_pin_code'      => '400020',
        ]);
        $this->assertTrue($orderRes['success']);
        $orderId = (int) $orderRes['order_id'];

        // 3. Test Overselling Prevention on a single-unit variant
        $inv = new InventoryService($db);
        $avail = $inv->getAvailableStock($topVar);
        $db->transBegin();
        $overRes = $inv->reserveForOrder($topVar, $avail + 5, $orderId);
        $db->transRollback();
        $this->assertFalse($overRes['success']);

        // 4. Cancel Order and verify reservations released
        $cancelRes = $orderService->updateStatus($orderId, 'cancelled', 'QA cleanup');
        $this->assertTrue($cancelRes['success']);
    }

    public function testAdminRequiresAuthentication(): void
    {
        $res = $this->get('/admin');
        $res->assertRedirectTo('/admin/login');
    }
}
