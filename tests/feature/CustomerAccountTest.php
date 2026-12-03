<?php

namespace Tests\Feature;

use App\Services\AddressService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/** Account rules. Everything is rolled back after each test. */
class CustomerAccountTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $conn;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conn = Database::connect();
        $this->conn->transBegin();
    }

    protected function tearDown(): void
    {
        while ($this->conn->transDepth > 0) {
            $this->conn->transRollback();
        }
        parent::tearDown();
    }

    private function customer(string $email): int
    {
        $this->conn->table('users')->insert([
            'uuid' => md5($email), 'name' => 'Test Client', 'email' => $email, 'phone' => '9000000000',
            'password_hash' => password_hash('irrelevant-here', PASSWORD_BCRYPT), 'status' => 'active', 'is_admin' => 0,
        ]);

        return (int) $this->conn->insertID();
    }

    private function address(array $overrides = []): array
    {
        return $overrides + [
            'full_name' => 'Test Client', 'phone' => '9000000000', 'address_line1' => '1 Test Street',
            'city' => 'Chennai', 'state' => 'Tamil Nadu', 'pin_code' => '600001',
        ];
    }

    private function defaults(int $userId): array
    {
        return array_map('intval', array_column($this->conn->table('user_addresses')->where('user_id', $userId)->where('is_default', 1)->get()->getResultArray(), 'id'));
    }

    public function testExactlyOneDefaultAddress(): void
    {
        $user = $this->customer('one-default@example.test');
        $service = new AddressService();

        $first = $service->save($user, $this->address())['id'];
        $second = $service->save($user, $this->address(['label' => 'Office']))['id'];
        $this->assertSame([$first], $this->defaults($user), 'a later address must not take over');

        $third = $service->save($user, $this->address(['label' => 'Studio', 'is_default' => 1]))['id'];
        $this->assertSame([$third], $this->defaults($user));

        $this->assertTrue($service->setDefault($user, $second));
        $this->assertSame([$second], $this->defaults($user));

        $this->assertTrue($service->delete($user, $second));
        $this->assertCount(1, $this->defaults($user), 'deleting the default hands it on');
    }

    public function testAddressesBelongToTheirOwner(): void
    {
        $owner = $this->customer('owner@example.test');
        $other = $this->customer('other@example.test');
        $service = new AddressService();
        $id = $service->save($owner, $this->address())['id'];

        $this->assertFalse($service->save($other, $this->address(['city' => 'Elsewhere']), $id)['success']);
        $this->assertFalse($service->setDefault($other, $id));
        $this->assertFalse($service->delete($other, $id));
        $this->assertSame('Chennai', $service->find($owner, $id)['city']);
        $this->assertNull($service->find($other, $id));
    }

    public function testIncompleteAddressIsRejected(): void
    {
        $user = $this->customer('incomplete@example.test');
        $result = (new AddressService())->save($user, $this->address(['city' => ' ', 'phone' => 'abc']));

        $this->assertFalse($result['success']);
        $this->assertCount(2, $result['errors']);
        $this->assertSame([], (new AddressService())->all($user));
    }

    public function testAccountPagesNeedASignedInCustomer(): void
    {
        foreach (['account', 'account/profile', 'account/addresses', 'account/orders', 'account/looks'] as $uri) {
            $this->get($uri)->assertRedirect();
        }
    }
}
