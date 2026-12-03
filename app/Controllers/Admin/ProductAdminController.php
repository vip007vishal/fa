<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\InventoryService;
use App\Services\ProductService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;

class ProductAdminController extends BaseController
{
    /** Sellable units of a product: active variants only, never negative. */
    private const AVAILABLE = '(SELECT COALESCE(SUM(GREATEST(pv.stock_on_hand - pv.reserved_stock, 0)), 0) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1)';
    private const LOW = '(SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id AND pv.is_active = 1 AND pv.stock_on_hand - pv.reserved_stock <= pv.low_stock_threshold)';

    private function db(): BaseConnection
    {
        return Database::connect();
    }

    private function adminId(): int
    {
        return (int) session()->get('admin_user_id');
    }

    // ---------- list ----------

    public function products(): string
    {
        $db = $this->db();
        $filters = [
            'q'        => trim((string) $this->request->getGet('q')),
            'state'    => (string) $this->request->getGet('state'),
            'stock'    => (string) $this->request->getGet('stock'),
            'category' => (int) $this->request->getGet('category'),
        ];
        $archived = $filters['state'] === 'archived';

        $builder = $db->table('products p')
            ->select('p.*, c.name AS category_name, ssi.id AS studio_item_id, ssi.is_active AS studio_active')
            ->select(self::AVAILABLE . ' AS available_stock', false)
            ->select(self::LOW . ' AS low_variants', false)
            ->select('(SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS main_image', false)
            ->join('categories c', 'c.id = p.category_id')
            ->join('style_studio_items ssi', 'ssi.product_id = p.id', 'left')
            ->where($archived ? 'p.deleted_at IS NOT NULL' : 'p.deleted_at IS NULL', null, false);

        if ($filters['q'] !== '') {
            $builder->groupStart()->like('p.name', $filters['q'])->orLike('p.sku', $filters['q'])->groupEnd();
        }
        if ($filters['state'] === 'published' || $filters['state'] === 'draft') {
            $builder->where('p.is_published', $filters['state'] === 'published' ? 1 : 0);
        }
        if ($filters['category']) {
            $builder->where('p.category_id', $filters['category']);
        }
        if ($filters['stock'] === 'out') {
            $builder->where(self::AVAILABLE . ' = 0', null, false);
        } elseif ($filters['stock'] === 'low') {
            $builder->where(self::AVAILABLE . ' > 0', null, false)->where(self::LOW . ' > 0', null, false);
        } elseif ($filters['stock'] === 'in') {
            $builder->where(self::AVAILABLE . ' > 0', null, false);
        }

        return view('admin/products/index', [
            'pageTitle'  => 'Products — FOX APPARELS Admin',
            'activeNav'  => 'products',
            'products'   => $builder->orderBy('p.updated_at', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray(),
            'categories' => $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'filters'    => $filters,
            'archived'   => $archived,
        ]);
    }

    // ---------- create & edit ----------

    public function createForm(): string
    {
        return $this->form(null);
    }

    public function editForm(int $id): string
    {
        return $this->form($this->findProduct($id));
    }

    public function store()
    {
        return $this->saveProduct(null);
    }

    public function update(int $id)
    {
        $this->findProduct($id);

        return $this->saveProduct($id);
    }

    private function findProduct(int $id): array
    {
        $product = $this->db()->table('products')->where('id', $id)->get()->getRowArray();
        if (! $product) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $product;
    }

    private function form(?array $product): string
    {
        $db = $this->db();
        $id = $product ? (int) $product['id'] : 0;

        return view('admin/products/form', [
            'pageTitle'  => ($product ? 'Edit ' . $product['name'] : 'New product') . ' — FOX APPARELS Admin',
            'activeNav'  => 'products',
            'product'    => $product,
            'categories' => $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'colours'    => $db->table('product_colours')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'sizes'      => $db->table('product_sizes')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'variants'   => $id ? $db->table('product_variants pv')
                ->select('pv.*')
                ->join('product_colours pc', 'pc.id = pv.colour_id')
                ->join('product_sizes ps', 'ps.id = pv.size_id')
                ->where('pv.product_id', $id)->orderBy('pc.sort_order', 'ASC')->orderBy('ps.sort_order', 'ASC')
                ->get()->getResultArray() : [],
            'images'     => $id ? $db->table('product_images')->where('product_id', $id)
                ->orderBy('is_primary', 'DESC')->orderBy('sort_order', 'ASC')->get()->getResultArray() : [],
            'studioItem' => $id ? $db->table('style_studio_items')->where('product_id', $id)->get()->getRowArray() : null,
        ]);
    }

    private function saveProduct(?int $id)
    {
        $decode = fn (string $key): array => is_array($value = json_decode((string) $this->request->getPost($key), true)) ? $value : [];

        $files = $this->request->getFileMultiple('images') ?? [];
        $meta = $decode('images_meta');
        $uploads = [];
        foreach (array_values($files) as $i => $file) {
            if ($file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $uploads[$i] = [
                'file'       => $file,
                'image_type' => (string) ($meta[$i]['image_type'] ?? 'alternate'),
                'alt_text'   => (string) ($meta[$i]['alt_text'] ?? ''),
                'sort_order' => (int) ($meta[$i]['sort_order'] ?? ($i + 10)),
            ];
        }

        $result = (new ProductService())->save(
            $id,
            $this->request->getPost(),
            $decode('variants_json'),
            (array) ($this->request->getPost('existing') ?? []),
            $uploads,
            (string) $this->request->getPost('primary_image') ?: null,
            $this->adminId()
        );

        if ($result['success']) {
            session()->setFlashdata('success', $id ? 'Product saved.' : 'Product created.');
            $target = '/admin/products/edit/' . $result['id'];

            return $this->request->isAJAX()
                ? fox_json(true, 'Saved', ['redirect' => $target])
                : redirect()->to($target);
        }

        return $this->request->isAJAX()
            ? fox_json(false, 'The product was not saved.', [], $result['errors'], 422)
            : redirect()->back()->withInput()->with('error', implode(' ', $result['errors']));
    }

    /** A form left open can hold a spent CSRF token; the form asks for the current one before saving. */
    public function csrfToken()
    {
        return fox_json(true, 'OK');
    }

    // ---------- quick actions ----------

    public function togglePublish(int $id)
    {
        return $this->done((new ProductService())->toggle($id, 'is_published', $this->adminId()), 'Publication state changed.');
    }

    public function toggleFeatured(int $id)
    {
        return $this->done((new ProductService())->toggle($id, 'is_featured', $this->adminId()), 'Featured state changed.');
    }

    public function archive(int $id)
    {
        return $this->done((new ProductService())->archive($id, $this->adminId()), 'Product archived. Orders and history are unchanged.');
    }

    public function restore(int $id)
    {
        return $this->done((new ProductService())->restore($id, $this->adminId()), 'Product restored as a draft. Publish it when it is ready.');
    }

    public function outOfStock(int $id)
    {
        $this->findProduct($id);
        $result = (new InventoryService())->markProductOutOfStock($id, $this->adminId());

        return redirect()->back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    private function done(bool $ok, string $message)
    {
        return redirect()->back()->with($ok ? 'success' : 'error', $ok ? $message : 'Nothing was changed.');
    }

    public function restockForm(int $id): string
    {
        $product = $this->findProduct($id);

        return view('admin/products/restock', [
            'pageTitle' => 'Restock ' . $product['name'] . ' — FOX APPARELS Admin',
            'activeNav' => 'products',
            'product'   => $product,
            'variants'  => $this->variantList(['product' => $id]),
        ]);
    }

    public function restock(int $id)
    {
        $this->findProduct($id);
        $quantities = [];
        foreach ((array) $this->request->getPost('quantity') as $variantId => $value) {
            $value = trim((string) $value);
            if ($value !== '' && ! ctype_digit($value)) {
                return redirect()->back()->withInput()->with('error', 'Quantities must be whole numbers, zero or more.');
            }
            $quantities[(int) $variantId] = (int) $value;
        }
        $result = (new InventoryService())->restock(
            $id,
            $quantities,
            (string) $this->request->getPost('movement_type'),
            trim((string) $this->request->getPost('reason')),
            $this->adminId()
        );

        return $result['success']
            ? redirect()->to('/admin/products')->with('success', $result['message'])
            : redirect()->back()->withInput()->with('error', $result['message']);
    }

    // ---------- inventory ----------

    private function variantList(array $filters): array
    {
        $builder = $this->db()->table('product_variants pv')
            ->select('pv.*, p.name AS product_name, pc.name AS colour_name, pc.hex_code, ps.name AS size_name')
            ->join('products p', 'p.id = pv.product_id')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id');

        if (! empty($filters['product'])) {
            $builder->where('pv.product_id', (int) $filters['product']);
        } else {
            $builder->where('p.deleted_at IS NULL');
        }
        if (! empty($filters['q'])) {
            $builder->groupStart()->like('pv.sku', $filters['q'])->orLike('p.name', $filters['q'])->groupEnd();
        }
        if (! empty($filters['colour'])) {
            $builder->where('pv.colour_id', (int) $filters['colour']);
        }
        if (! empty($filters['size'])) {
            $builder->where('pv.size_id', (int) $filters['size']);
        }
        $free = 'pv.stock_on_hand - pv.reserved_stock';
        if (($filters['stock'] ?? '') === 'out') {
            $builder->where("{$free} <= 0", null, false);
        } elseif (($filters['stock'] ?? '') === 'low') {
            $builder->where("{$free} > 0", null, false)->where("{$free} <= pv.low_stock_threshold", null, false);
        }

        return $builder->orderBy('p.name', 'ASC')->orderBy('pc.sort_order', 'ASC')->orderBy('ps.sort_order', 'ASC')->get()->getResultArray();
    }

    public function inventory(): string
    {
        $db = $this->db();
        $filters = [
            'product' => (int) $this->request->getGet('product'),
            'q'       => trim((string) $this->request->getGet('q')),
            'colour'  => (int) $this->request->getGet('colour'),
            'size'    => (int) $this->request->getGet('size'),
            'stock'   => (string) $this->request->getGet('stock'),
        ];

        $movements = $db->table('inventory_movements im')
            ->select('im.*, pv.sku AS variant_sku, p.name AS product_name, u.name AS admin_name')
            ->join('product_variants pv', 'pv.id = im.variant_id')
            ->join('products p', 'p.id = pv.product_id')
            ->join('users u', 'u.id = im.admin_user_id', 'left');
        if ($filters['product']) {
            $movements->where('pv.product_id', $filters['product']);
        }

        return view('admin/inventory/index', [
            'pageTitle' => 'Inventory — FOX APPARELS Admin',
            'activeNav' => 'inventory',
            'filters'   => $filters,
            'variants'  => $this->variantList($filters),
            'movements' => $movements->orderBy('im.id', 'DESC')->limit(40)->get()->getResultArray(),
            'products'  => $db->table('products')->select('id, name')->where('deleted_at IS NULL')->orderBy('name', 'ASC')->get()->getResultArray(),
            'colours'   => $db->table('product_colours')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'sizes'     => $db->table('product_sizes')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function adjustStock()
    {
        $quantity = trim((string) $this->request->getPost('quantity'));
        $result = ctype_digit($quantity)
            ? (new InventoryService())->adjustStock(
                (int) $this->request->getPost('variant_id'),
                (string) $this->request->getPost('movement_type'),
                (int) $quantity,
                trim((string) $this->request->getPost('reason')),
                $this->adminId()
            )
            : ['success' => false, 'message' => 'Quantity must be a whole number, zero or more.'];

        if ($this->request->isAJAX()) {
            return fox_json($result['success'], $result['message'], $result, [], $result['success'] ? 200 : 422);
        }

        return redirect()->back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function exportInventoryCsv()
    {
        // a leading =, +, - or @ would be run as a formula by a spreadsheet
        $cell = static fn (string $value): string => '"' . str_replace('"', '""', preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value) . '"';

        $csv = "SKU,Product,Colour,Size,Stock On Hand,Reserved,Available\n";
        foreach ($this->variantList([]) as $r) {
            $avail = max(0, (int) $r['stock_on_hand'] - (int) $r['reserved_stock']);
            $csv .= implode(',', [$cell($r['sku']), $cell($r['product_name']), $cell($r['colour_name']), $cell($r['size_name']), (int) $r['stock_on_hand'], (int) $r['reserved_stock'], $avail]) . "\n";
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="fox-inventory.csv"')
            ->setBody($csv);
    }

    public function categories(): string
    {
        $categories = $this->db()->table('categories c')
            ->select('c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS product_count', false)
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('c.id', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/products/categories', [
            'pageTitle'  => 'Categories — FOX APPARELS Admin',
            'activeNav'  => 'categories',
            'categories' => $categories,
        ]);
    }

    public function storeCategory()
    {
        $name = trim((string) $this->request->getPost('name'));
        $slot = (string) $this->request->getPost('studio_slot');
        if ($name === '' || ! in_array($slot, ['top', 'bottom', 'footwear', 'none'], true)) {
            return redirect()->to('/admin/categories')->with('error', 'Category name and valid Studio slot are required.');
        }

        $db   = $this->db();
        $slug = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        if ($db->table('categories')->where('slug', $slug)->countAllResults()) {
            $slug .= '-' . bin2hex(random_bytes(2));
        }

        $imagePath = $this->handleCategoryImageUpload();
        $now       = date('Y-m-d H:i:s');
        $db->table('categories')->insert([
            'name'         => $name,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')),
            'image_path'   => $imagePath,
            'studio_slot'  => $slot,
            'sort_order'   => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
            'show_in_menu' => $this->request->getPost('show_in_menu') !== null ? ($this->request->getPost('show_in_menu') ? 1 : 0) : 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        \App\Services\AdminLogService::log('category_created', 'category', (int) $db->insertID(), $name, $db);

        return redirect()->to('/admin/categories')->with('success', 'Category "' . $name . '" created.');
    }

    public function updateCategory(int $id)
    {
        $db  = $this->db();
        $cat = $db->table('categories')->where('id', $id)->get()->getRowArray();
        if (! $cat) {
            return redirect()->to('/admin/categories')->with('error', 'Category not found.');
        }

        $name = trim((string) $this->request->getPost('name'));
        $slot = (string) $this->request->getPost('studio_slot');
        if ($name === '' || ! in_array($slot, ['top', 'bottom', 'footwear', 'none'], true)) {
            return redirect()->to('/admin/categories')->with('error', 'Category name and valid Studio slot are required.');
        }

        $slug = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        if ($db->table('categories')->where('slug', $slug)->where('id !=', $id)->countAllResults()) {
            return redirect()->to('/admin/categories')->with('error', 'Slug "' . $slug . '" is already in use.');
        }

        $fields = [
            'name'         => $name,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')),
            'studio_slot'  => $slot,
            'sort_order'   => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
            'show_in_menu' => $this->request->getPost('show_in_menu') ? 1 : 0,
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        $newImage = $this->handleCategoryImageUpload();
        if ($newImage !== null) {
            $fields['image_path'] = $newImage;
        }

        $db->table('categories')->where('id', $id)->update($fields);
        \App\Services\AdminLogService::log('category_updated', 'category', $id, $name, $db);

        return redirect()->to('/admin/categories')->with('success', 'Category "' . $name . '" updated.');
    }

    public function toggleCategory(int $id)
    {
        $db  = $this->db();
        $cat = $db->table('categories')->where('id', $id)->get()->getRowArray();
        if ($cat) {
            $db->table('categories')->where('id', $id)->update([
                'is_active'  => $cat['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            \App\Services\AdminLogService::log('category_toggled', 'category', $id, $cat['name'], $db);
        }
        return redirect()->to('/admin/categories')->with('success', 'Category status updated.');
    }

    public function deleteCategory(int $id)
    {
        $db  = $this->db();
        $cat = $db->table('categories')->where('id', $id)->get()->getRowArray();
        if (! $cat) {
            return redirect()->to('/admin/categories')->with('error', 'Category not found.');
        }

        $productCount = $db->table('products')->where('category_id', $id)->countAllResults();
        if ($productCount > 0) {
            return redirect()->to('/admin/categories')->with('error', sprintf(
                'Cannot delete "%s" because %d product(s) belong to it. Reassign products or deactivate the category instead.',
                $cat['name'],
                $productCount
            ));
        }

        $db->table('categories')->where('id', $id)->delete();
        \App\Services\AdminLogService::log('category_deleted', 'category', $id, $cat['name'], $db);
        return redirect()->to('/admin/categories')->with('success', 'Category deleted.');
    }

    private function handleCategoryImageUpload(): ?string
    {
        $file = $this->request->getFile('image');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $ext = strtolower($file->guessExtension() ?: $file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $file->getSizeByUnit('kb') > 4096) {
            return null;
        }
        $dir = FCPATH . 'assets/images/categories';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = 'cat-' . bin2hex(random_bytes(5)) . '.' . $ext;
        $file->move($dir, $name);
        return '/assets/images/categories/' . $name;
    }
}
