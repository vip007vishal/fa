<?php

namespace Tests\Feature;

use App\Services\CartService;
use App\Services\WishlistService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * Role separation, cart/wishlist ownership isolation, and hero composition tests.
 * Everything is rolled back after each test.
 */
class SessionIsolationAndHeroTest extends CIUnitTestCase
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

    private function createUser(string $email, int $isAdmin = 0, string $password = 'Secret1234!'): int
    {
        $this->conn->table('users')->insert([
            'uuid'          => md5($email . microtime(true)),
            'name'          => $isAdmin ? 'Admin Tester' : 'Customer Tester',
            'email'         => $email,
            'phone'         => '9000000001',
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'status'        => 'active',
            'is_admin'      => $isAdmin,
        ]);

        return (int) $this->conn->insertID();
    }

    private function getInStockVariant(): array
    {
        $row = $this->conn->table('product_variants pv')
            ->select('pv.id AS variant_id, pv.product_id')
            ->join('products p', 'p.id = pv.product_id')
            ->where('p.is_published', 1)
            ->where('pv.is_active', 1)
            ->where('(pv.stock_on_hand - pv.reserved_stock) >= 3', null, false)
            ->get(1)
            ->getRowArray();

        $this->assertNotEmpty($row, 'Expected at least one published in-stock variant in DB.');
        return $row;
    }

    public function testAdminCannotSignInThroughCustomerLogin(): void
    {
        $email = 'admin-role-' . uniqid() . '@example.test';
        $this->createUser($email, 1, 'AdminPass99!');

        $res = $this->post('/account/login', [
            'email'          => $email,
            'password'       => 'AdminPass99!',
            csrf_token()     => csrf_hash(),
        ]);

        $res->assertRedirectTo('/admin/login');
        $this->assertFalse((bool) session()->get('customer_logged_in'));
        $this->assertNull(session()->get('customer_user_id'));
    }

    public function testCustomerCannotAccessAdminRoutesEvenWithTamperedSession(): void
    {
        $custId = $this->createUser('cust-tamper-' . uniqid() . '@example.test', 0);

        $res = $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id'   => $custId,
        ])->get('/admin');

        $res->assertRedirectTo('/admin/login');
    }

    public function testAdminCannotAccessCustomerAccountWithTamperedSession(): void
    {
        $adminId = $this->createUser('admin-tamper-' . uniqid() . '@example.test', 1);

        $res = $this->withSession([
            'customer_logged_in' => true,
            'customer_user_id'   => $adminId,
        ])->get('/account');

        $res->assertRedirectTo('/account/login');
    }

    public function testMultipleCustomersOnSameDeviceCartAndWishlistIsolation(): void
    {
        $variantA = $this->getInStockVariant();
        $custA    = $this->createUser('cust-a-' . uniqid() . '@example.test', 0, 'CustPassA!');
        $custB    = $this->createUser('cust-b-' . uniqid() . '@example.test', 0, 'CustPassB!');

        $cartService     = new CartService($this->conn);
        $wishlistService = new WishlistService($this->conn);

        // 1. Customer A signs in, adds item to cart & wishlist, even if a cart row had a session_id
        $guestKeyA = 'guest_key_a_' . bin2hex(random_bytes(8));
        $cartService->addItem($custA, $guestKeyA, (int) $variantA['variant_id'], 1);
        $wishlistService->toggle($custA, $guestKeyA, (int) $variantA['product_id']);

        $this->assertSame(1, $cartService->getCartSummary($custA, $guestKeyA)['item_count']);
        $this->assertSame([(int) $variantA['product_id']], $wishlistService->getProductIds($custA, $guestKeyA));

        // 2. Customer A signs out -> detach + rotate guest key
        $cartService->detachUserCartSession($custA, $guestKeyA);
        $wishlistService->detachUserWishlistSession($custA, $guestKeyA);
        $guestKeyAfterLogout = 'guest_key_after_' . bin2hex(random_bytes(8));

        // 3. Guest must see empty cart & empty wishlist (even if probing old guest key)
        $this->assertSame(0, $cartService->getCartSummary(null, $guestKeyA)['item_count']);
        $this->assertSame([], $wishlistService->getProductIds(null, $guestKeyA));
        $this->assertSame(0, $cartService->getCartSummary(null, $guestKeyAfterLogout)['item_count']);
        $this->assertSame([], $wishlistService->getProductIds(null, $guestKeyAfterLogout));

        // 4. Customer B signs in -> sees only Customer B's empty cart & wishlist
        $this->assertSame(0, $cartService->getCartSummary($custB, $guestKeyAfterLogout)['item_count']);
        $this->assertSame([], $wishlistService->getProductIds($custB, $guestKeyAfterLogout));

        // 5. Customer A signs back in -> original cart & wishlist are still preserved
        $this->assertSame(1, $cartService->getCartSummary($custA, $guestKeyAfterLogout)['item_count']);
        $this->assertSame([(int) $variantA['product_id']], $wishlistService->getProductIds($custA, $guestKeyAfterLogout));
    }

    public function testGuestCartAndWishlistMergeIntoCustomerWithoutDuplication(): void
    {
        $variant = $this->getInStockVariant();
        $custId  = $this->createUser('merge-' . uniqid() . '@example.test', 0);

        $cartService     = new CartService($this->conn);
        $wishlistService = new WishlistService($this->conn);

        // Customer already has 1 unit + wishlist item
        $cartService->addItem($custId, 'old_sess', (int) $variant['variant_id'], 1);
        $wishlistService->toggle($custId, 'old_sess', (int) $variant['product_id']);

        // Guest adds 1 unit of same variant + same wishlist item
        $guestKey = 'guest_merge_' . bin2hex(random_bytes(8));
        $cartService->addItem(null, $guestKey, (int) $variant['variant_id'], 1);
        $wishlistService->toggle(null, $guestKey, (int) $variant['product_id']);

        $res = $cartService->mergeGuestIntoCustomer($guestKey, $custId);
        $wishlistService->mergeGuestIntoCustomer($guestKey, $custId);

        $this->assertSame(1, $res['merged']);
        $summary = $cartService->getCartSummary($custId, 'rotated_key');
        $this->assertSame(2, $summary['item_count']);
        $this->assertSame([(int) $variant['product_id']], $wishlistService->getProductIds($custId, 'rotated_key'));
        // Guest cart is retired
        $this->assertSame(0, $cartService->getCartSummary(null, $guestKey)['item_count']);
    }

    public function testHomepageAndNewArrivalsHeroesRenderNewComposition(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('hero-editorial');
        $home->assertSee('hero-panel');
        $home->assertSee('/style-studio');

        $arrivals = $this->get('/new-arrivals');
        $arrivals->assertStatus(200);
        $arrivals->assertSee('has-fullscreen-arrivals');
        $arrivals->assertSee('arrivals-media');
        $arrivals->assertSee('PIECES IN THE NEW EDIT');
    }
}
