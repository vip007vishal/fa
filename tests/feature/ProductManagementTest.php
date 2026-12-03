<?php

namespace Tests\Feature;

use App\Services\InventoryService;
use App\Services\ProductService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

/**
 * Catalogue management rules. Each test runs inside a transaction that is rolled
 * back, so the database is left exactly as it was found.
 */
class ProductManagementTest extends CIUnitTestCase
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

    private function idOf(string $table, string $column, string $value): int
    {
        return (int) $this->conn->table($table)->where($column, $value)->get()->getRowArray()['id'];
    }

    private function input(string $sku, array $overrides = []): array
    {
        return $overrides + [
            'name'          => 'Test Loafer ' . $sku,
            'sku'           => $sku,
            'category_id'   => $this->idOf('categories', 'slug', 'footwear'),
            'regular_price' => '1500',
            'studio_slot'   => 'footwear',
        ];
    }

    private function variant(string $size, string $stock = '0'): array
    {
        return [
            'colour_id' => (int) $this->conn->table('product_colours')->get(1)->getRowArray()['id'],
            'size_id'   => $this->idOf('product_sizes', 'code', $size),
            'stock'     => $stock,
            'is_active' => 1,
        ];
    }

    private function create(string $sku, array $variants, array $overrides = []): int
    {
        $result = (new ProductService())->save(null, $this->input($sku, $overrides), $variants);
        $this->assertTrue($result['success'], implode(' ', $result['errors'] ?? []));

        return $result['id'];
    }

    private function stock(int $productId): array
    {
        $rows = $this->conn->table('product_variants')->where('product_id', $productId)->orderBy('id', 'ASC')->get()->getResultArray();

        return array_map(static fn ($r) => [(int) $r['stock_on_hand'], (int) $r['reserved_stock']], $rows);
    }

    public function testCreateKeepsChosenSizesAndZeroStock(): void
    {
        $id = $this->create('QAUNIT-1', [$this->variant('UK6'), $this->variant('UK7', '3')]);

        $this->assertSame([[0, 0], [3, 0]], $this->stock($id));
        $this->assertSame(1, $this->conn->table('inventory_movements im')->join('product_variants pv', 'pv.id = im.variant_id')->where('pv.product_id', $id)->countAllResults());
    }

    public function testInvalidProductsWriteNothing(): void
    {
        $this->create('QAUNIT-2', [$this->variant('UK6')]);
        $before = $this->conn->table('products')->countAllResults();
        $service = new ProductService();

        $cases = [
            'duplicate SKU'   => [$this->input('QAUNIT-2'), [$this->variant('UK6')]],
            'negative stock'  => [$this->input('QAUNIT-3'), [$this->variant('UK6', '-1')]],
            'no variants'     => [$this->input('QAUNIT-3'), []],
            'wrong size set'  => [$this->input('QAUNIT-3'), [$this->variant('XS')]],
            'repeated combo'  => [$this->input('QAUNIT-3'), [$this->variant('UK6'), $this->variant('UK6')]],
            'sale not lower'  => [$this->input('QAUNIT-3', ['sale_price' => '1500']), [$this->variant('UK6')]],
            'wrong studio row' => [$this->input('QAUNIT-3', ['studio_enabled' => 1, 'studio_slot' => 'top']), [$this->variant('UK6')]],
        ];
        foreach ($cases as $label => [$input, $variants]) {
            $this->assertFalse($service->save(null, $input, $variants)['success'], $label);
        }
        $this->assertSame($before, $this->conn->table('products')->countAllResults());
    }

    public function testEditingNeverOverwritesStockOrReservations(): void
    {
        $id = $this->create('QAUNIT-4', [$this->variant('UK6', '4')]);
        $variant = $this->conn->table('product_variants')->where('product_id', $id)->get()->getRowArray();
        $this->conn->table('product_variants')->where('id', $variant['id'])->update(['reserved_stock' => 2]);

        $result = (new ProductService())->save($id, $this->input('QAUNIT-4'), [
            ['id' => $variant['id'], 'stock' => '99', 'is_active' => 0],
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame([[4, 2]], $this->stock($id));
    }

    public function testOutOfStockKeepsReservedUnits(): void
    {
        $id = $this->create('QAUNIT-5', [$this->variant('UK6', '6'), $this->variant('UK7', '2')]);
        $this->conn->table('product_variants')->where('product_id', $id)->where('stock_on_hand', 6)->update(['reserved_stock' => 4]);

        $this->assertTrue((new InventoryService())->markProductOutOfStock($id, null)['success']);
        $this->assertSame([[4, 4], [0, 0]], $this->stock($id));
    }

    public function testRestockIsAllOrNothing(): void
    {
        $first = $this->create('QAUNIT-6', [$this->variant('UK6', '1')]);
        $second = $this->create('QAUNIT-7', [$this->variant('UK6', '1')]);
        $idFor = fn (int $product): int => (int) $this->conn->table('product_variants')->where('product_id', $product)->get()->getRowArray()['id'];
        $inventory = new InventoryService();

        $foreign = $inventory->restock($first, [$idFor($first) => 5, $idFor($second) => 5], 'addition', 'test', null);
        $this->assertFalse($foreign['success']);
        $this->assertSame([[1, 0]], $this->stock($first));

        $this->assertTrue($inventory->restock($first, [$idFor($first) => 5], 'addition', 'test', null)['success']);
        $this->assertSame([[6, 0]], $this->stock($first));
    }

    public function testArchiveIsReversibleAndRestoresAsDraft(): void
    {
        $id = $this->create('QAUNIT-8', [$this->variant('UK6')], ['is_published' => 1]);
        $service = new ProductService();
        $row = fn () => $this->conn->table('products')->where('id', $id)->get()->getRowArray();

        $this->assertTrue($service->archive($id));
        $this->assertNotNull($row()['deleted_at']);
        $this->assertSame(0, (int) $row()['is_published']);

        $this->assertTrue($service->restore($id));
        $this->assertNull($row()['deleted_at']);
        $this->assertSame(0, (int) $row()['is_published']);
    }

    public function testAdminProductScreensNeedAnAdministrator(): void
    {
        foreach (['admin/products', 'admin/products/create', 'admin/inventory', 'admin/csrf-token'] as $uri) {
            $this->get($uri)->assertRedirect();
        }
    }
}
