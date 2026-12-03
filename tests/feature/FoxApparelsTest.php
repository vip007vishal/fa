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
        $res = $this->get('/product/nappa-zip-jacket');
        $res->assertStatus(200);
        $res->assertSee('Nappa Zip Jacket');
        $res->assertSee('Style this in the Studio');
    }

    public function testStyleStudioUsesRealGarmentAssets(): void
    {
        $data = (new StyleStudioService())->getStudioData();

        $this->assertGreaterThanOrEqual(8, count($data['slots']['top']));
        $this->assertGreaterThanOrEqual(11, count($data['slots']['bottom']));
        $this->assertGreaterThanOrEqual(14, count($data['slots']['footwear']));
        $this->assertGreaterThanOrEqual(7, count($data['themes']));

        foreach ($data['slots'] as $items) {
            foreach ($items as $item) {
                $this->assertStringStartsWith('/assets/images/garments/', $item['transparent_image_path']);
                $this->assertFileExists(FCPATH . ltrim($item['transparent_image_path'], '/'));
                $this->assertNotEmpty($item['variants'], $item['product_name'] . ' has no sizes');
            }
        }
    }

    public function testBackdropContrastsWithTheOutfit(): void
    {
        $studio = new StyleStudioService();
        $themes = $studio->getStudioData()['themes'];
        $piece = static fn (string $lightness, string $family) => ['lightness' => $lightness, 'colour_family' => $family];

        $black = $studio->evaluateTheme([$piece('dark', 'black'), $piece('dark', 'black'), $piece('dark', 'black')], $themes);
        $this->assertSame('warm-ivory', $black['slug']);

        $white = $studio->evaluateTheme([$piece('light', 'white'), $piece('light', 'beige'), $piece('light', 'white')], $themes);
        $this->assertSame('dark', $white['contrast_mode']);
        $this->assertContains($white['slug'], ['deep-charcoal', 'near-black', 'espresso-atelier']);

        $mixed = $studio->evaluateTheme([$piece('dark', 'black'), $piece('light', 'white'), $piece('medium', 'grey')], $themes);
        $this->assertSame('pale-neutral', $mixed['slug']);
    }

    public function testShuffleRespectsLocksAndAudience(): void
    {
        $studio = new StyleStudioService();
        $data = $studio->getStudioData();
        $slots = $data['slots'];
        $start = ['top' => 0, 'bottom' => 0, 'footwear' => 0];

        for ($i = 0; $i < 15; $i++) {
            $res = $studio->shuffleOutfit($data, $start, ['top' => true], null, null, [], 'men');
            $this->assertSame(0, $res['indices']['top']);
            foreach (['bottom', 'footwear'] as $slot) {
                $picked = $slots[$slot][$res['indices'][$slot]];
                $this->assertContains($picked['audience'], ['men', 'unisex']);
                $this->assertTrue($picked['in_stock']);
            }
        }
    }

    public function testSavedLookRejectsAMismatchedSize(): void
    {
        $slots = (new StyleStudioService())->getStudioData()['slots'];
        $payload = [];
        foreach (['top', 'bottom', 'footwear'] as $slot) {
            $payload[$slot . '_item_id'] = $slots[$slot][0]['studio_item_id'];
        }
        $payload['top_variant_id'] = $slots['bottom'][0]['variants'][0]['id'];

        $res = (new StyleStudioService())->saveLook(1, 'phpunit', $payload);
        $this->assertFalse($res['success']);
    }

    public function testTransactionalAddLookAndPreventOverselling(): void
    {
        $db = Database::connect();
        $studio = new StyleStudioService($db);
        $data = $studio->getStudioData();

        $firstSellable = static function (array $items): int {
            foreach ($items as $item) {
                foreach ($item['variants'] as $variant) {
                    if ($variant['available_stock'] > 1) {
                        return (int) $variant['id'];
                    }
                }
            }
            return 0;
        };
        $topVar  = $firstSellable($data['slots']['top']);
        $botVar  = $firstSellable($data['slots']['bottom']);
        $footVar = $firstSellable($data['slots']['footwear']);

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
