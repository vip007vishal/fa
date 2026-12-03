<?php

namespace Tests\Feature;

use App\Services\CartService;
use App\Services\WishlistService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * Tests for customer login admin link, cart/wishlist remove endpoints,
 * Espresso Atelier theme, Style Studio admin CRUD, category/coupon/settings CRUD,
 * and admin activity logging. Rolled back after each test.
 */
class AdminAndStorefrontEnhancementsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conn = Database::connect();
        $this->conn->transBegin();
        session()->destroy();
    }

    protected function tearDown(): void
    {
        while ($this->conn->transDepth > 0) {
            $this->conn->transRollback();
        }
        parent::tearDown();
    }

    private function createAdmin(): int
    {
        $email = 'admin-' . uniqid() . '@example.test';
        $this->conn->table('users')->insert([
            'uuid'          => md5($email),
            'name'          => 'Atelier Admin',
            'email'         => $email,
            'phone'         => '9000000010',
            'password_hash' => password_hash('AdminPass123!', PASSWORD_BCRYPT),
            'status'        => 'active',
            'is_admin'      => 1,
        ]);

        return (int) $this->conn->insertID();
    }

    private function createCustomer(): int
    {
        $email = 'cust-' . uniqid() . '@example.test';
        $this->conn->table('users')->insert([
            'uuid'          => md5($email),
            'name'          => 'Store Client',
            'email'         => $email,
            'phone'         => '9000000011',
            'password_hash' => password_hash('CustPass123!', PASSWORD_BCRYPT),
            'status'        => 'active',
            'is_admin'      => 0,
        ]);

        return (int) $this->conn->insertID();
    }

    public function testCustomerLoginPageLinksToAdminPortal(): void
    {
        $res = $this->get('/account/login');
        $res->assertStatus(200);
        $res->assertSee('Sign in to the admin portal');
        $res->assertSee('/admin/login');
    }

    public function testDedicatedCartRemoveEndpointRespectsOwnership(): void
    {
        $custA = $this->createCustomer();
        $custB = $this->createCustomer();

        $variant = $this->conn->table('product_variants pv')
            ->select('pv.id')
            ->join('products p', 'p.id = pv.product_id')
            ->where('p.is_published', 1)
            ->where('pv.is_active', 1)
            ->where('(pv.stock_on_hand - pv.reserved_stock) >= 2', null, false)
            ->get(1)
            ->getRowArray();
        $this->assertNotEmpty($variant);

        $cartService = new CartService($this->conn);
        $cartService->addItem($custA, 'sess_a', (int) $variant['id'], 1);
        $summaryA = $cartService->getCartSummary($custA, 'sess_a');
        $itemIdA  = (int) $summaryA['items'][0]['item_id'];

        // Customer B tries to remove Customer A's item -> item must remain for Customer A
        $resB = $this->withSession([
            'customer_logged_in' => true,
            'customer_user_id'   => $custB,
        ])->post('/api/cart/remove', [
            'item_id'    => $itemIdA,
            csrf_token() => csrf_hash(),
        ]);
        $resB->assertStatus(200);
        $this->assertSame(1, $cartService->getCartSummary($custA, 'sess_a')['item_count']);

        // Customer A removes their own item
        $resA = $this->withSession([
            'customer_logged_in' => true,
            'customer_user_id'   => $custA,
        ])->post('/api/cart/remove', [
            'item_id'    => $itemIdA,
            csrf_token() => csrf_hash(),
        ]);
        $resA->assertStatus(200);
        $this->assertSame(0, $cartService->getCartSummary($custA, 'sess_a')['item_count']);
    }

    public function testDedicatedWishlistRemoveEndpointAndPageMarkup(): void
    {
        $cust    = $this->createCustomer();
        $product = $this->conn->table('products')->where('is_published', 1)->get(1)->getRowArray();
        $this->assertNotEmpty($product);

        $wlService = new WishlistService($this->conn);
        $wlService->toggle($cust, 'sess_wl', (int) $product['id']);
        $this->assertSame([(int) $product['id']], $wlService->getProductIds($cust, 'sess_wl'));

        $page = $this->withSession([
            'customer_logged_in' => true,
            'customer_user_id'   => $cust,
        ])->get('/wishlist');
        $page->assertStatus(200);
        $page->assertSee('fox-wishlist-grid');
        $page->assertSee('fox-wishlist-empty');

        $rem = $this->withSession([
            'customer_logged_in' => true,
            'customer_user_id'   => $cust,
        ])->post('/api/wishlist/remove', [
            'product_id' => (int) $product['id'],
            csrf_token() => csrf_hash(),
        ]);
        $rem->assertStatus(200);
        $this->assertSame([], $wlService->getProductIds($cust, 'sess_wl'));
    }

    public function testEspressoAtelierThemeExistsAndAppearsInStudio(): void
    {
        $theme = $this->conn->table('style_studio_themes')->where('slug', 'espresso-atelier')->get()->getRowArray();
        $this->assertNotEmpty($theme);
        $this->assertSame('#30221D', $theme['bg_hex']);

        $studio = $this->get('/style-studio');
        $studio->assertStatus(200);
        $studio->assertSee('Espresso Atelier');
    }

    public function testAdminThemeCrudAndSafeDelete(): void
    {
        $adminId = $this->createAdmin();
        $session = [
            'admin_logged_in' => true,
            'admin_user_id'   => $adminId,
            'admin_name'      => 'Atelier Admin',
        ];

        // Create theme
        $slug = 'walnut-test-' . uniqid();
        $create = $this->withSession($session)->post('/admin/style-studio/theme/store', [
            'name'               => 'Walnut Test',
            'slug'               => $slug,
            'bg_hex'             => '#493229',
            'surface_hex'        => '#553A30',
            'text_primary_hex'   => '#F5F1E9',
            'text_secondary_hex' => '#C7B6A8',
            'accent_hex'         => '#B58A69',
            'border_hex'         => '#674837',
            'button_bg_hex'      => '#B58A69',
            'button_text_hex'    => '#241813',
            'contrast_mode'      => 'dark',
            'is_active'          => '1',
            csrf_token()         => csrf_hash(),
        ]);
        $create->assertRedirectTo('/admin/style-studio');

        $created = $this->conn->table('style_studio_themes')->where('slug', $slug)->get()->getRowArray();
        $this->assertNotEmpty($created);

        // Delete unused theme
        $del = $this->withSession($session)->post('/admin/style-studio/theme/' . $created['id'] . '/delete', [
            csrf_token() => csrf_hash(),
        ]);
        $del->assertRedirectTo('/admin/style-studio');
        $this->assertNull($this->conn->table('style_studio_themes')->where('id', $created['id'])->get()->getRowArray());
    }

    public function testAdminCategoryCouponSettingsCrudAndPostLogout(): void
    {
        $adminId = $this->createAdmin();
        $session = [
            'admin_logged_in' => true,
            'admin_user_id'   => $adminId,
            'admin_name'      => 'Atelier Admin',
        ];

        // Category CRUD
        $catSlug = 'knit-test-' . uniqid();
        $this->withSession($session)->post('/admin/categories/store', [
            'name'        => 'Knit Test',
            'slug'        => $catSlug,
            'studio_slot' => 'top',
            'sort_order'  => 99,
            'is_active'   => '1',
            csrf_token()  => csrf_hash(),
        ])->assertRedirectTo('/admin/categories');

        $cat = $this->conn->table('categories')->where('slug', $catSlug)->get()->getRowArray();
        $this->assertNotEmpty($cat);

        // Coupon CRUD
        $code = 'TEST' . strtoupper(bin2hex(random_bytes(3)));
        $this->withSession($session)->post('/admin/coupons/store', [
            'code'             => $code,
            'discount_type'    => 'percentage',
            'discount_value'   => '15',
            'min_order_amount' => '1000',
            'is_active'        => '1',
            csrf_token()       => csrf_hash(),
        ])->assertRedirectTo('/admin/coupons');

        $coupon = $this->conn->table('coupons')->where('code', $code)->get()->getRowArray();
        $this->assertNotEmpty($coupon);

        // Appearance validation rejects invalid hex
        $badSettings = $this->withSession($session)->post('/admin/settings/save', [
            'settings'   => ['brand_accent_hex' => 'not-a-hex;body{display:none}'],
            csrf_token() => csrf_hash(),
        ]);
        $badSettings->assertRedirectTo('/admin/settings#appearance');
        $this->assertNotSame('not-a-hex;body{display:none}', fox_setting('brand_accent_hex'));

        // Activity log recorded
        $log = $this->conn->table('admin_activity_logs')->where('action', 'coupon_created')->where('entity_id', $coupon['id'])->get()->getRowArray();
        $this->assertNotEmpty($log);

        // Admin POST logout clears session
        $logout = $this->withSession($session)->post('/admin/logout', [
            csrf_token() => csrf_hash(),
        ]);
        $logout->assertRedirectTo('/admin/login');
        $this->assertFalse((bool) session()->get('admin_logged_in'));
    }
}
