<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\InventoryService;
use Config\Database;

class ProductAdminController extends BaseController
{
    public function products(): string
    {
        $db = Database::connect();
        $products = $db->table('products p')
            ->select('p.*, c.name AS category_name,
                      (SELECT SUM(pv.stock_on_hand - pv.reserved_stock) FROM product_variants pv WHERE pv.product_id = p.id) AS total_stock,
                      (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS main_image')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.deleted_at IS NULL')
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/products/index', [
            'pageTitle' => 'Products — FOX APPARELS Admin',
            'activeNav' => 'products',
            'products'  => $products,
        ]);
    }

    public function createForm(): string
    {
        $db = Database::connect();
        return view('admin/products/form', [
            'pageTitle'  => 'New Product — FOX APPARELS Admin',
            'activeNav'  => 'products',
            'product'    => null,
            'categories' => $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'colours'    => $db->table('product_colours')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'sizes'      => $db->table('product_sizes')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function store()
    {
        // Only real images may reach the public folder.
        $upload = $this->request->getFile('main_image');
        if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE
            && ! $this->validate(['main_image' => 'uploaded[main_image]|is_image[main_image]|ext_in[main_image,jpg,jpeg,png,webp,avif]|mime_in[main_image,image/jpeg,image/png,image/webp,image/avif]|max_size[main_image,6144]'])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');
        $name = trim((string) $this->request->getPost('name'));
        $slug = url_title($name, '-', true) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

        $db->table('products')->insert([
            'sku'               => strtoupper(trim((string) $this->request->getPost('sku'))),
            'name'              => $name,
            'slug'              => $slug,
            'category_id'       => (int) $this->request->getPost('category_id'),
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => trim((string) $this->request->getPost('description')),
            'regular_price'     => (float) $this->request->getPost('regular_price'),
            'sale_price'        => $this->request->getPost('sale_price') ? (float) $this->request->getPost('sale_price') : null,
            'material'          => trim((string) $this->request->getPost('material')),
            'fabric'            => trim((string) $this->request->getPost('fabric')),
            'fit'               => trim((string) $this->request->getPost('fit')),
            'is_published'      => $this->request->getPost('is_published') ? 1 : 0,
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_trending'       => $this->request->getPost('is_trending') ? 1 : 0,
            'is_best_seller'    => $this->request->getPost('is_best_seller') ? 1 : 0,
            'is_new_arrival'    => $this->request->getPost('is_new_arrival') ? 1 : 0,
            'is_on_sale'        => $this->request->getPost('sale_price') ? 1 : 0,
            'studio_enabled'    => $this->request->getPost('studio_enabled') ? 1 : 0,
            'studio_slot'       => (string) ($this->request->getPost('studio_slot') ?: 'none'),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        $productId = (int) $db->insertID();

        // Handle optional image upload
        $file = $this->request->getFile('main_image');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $newName = $file->getRandomName();
            $file->move(FCPATH . 'assets/images/products', $newName);
            $db->table('product_images')->insert([
                'product_id' => $productId,
                'image_path' => '/assets/images/products/' . $newName,
                'alt_text'   => $name,
                'image_type' => 'main',
                'is_primary' => 1,
                'sort_order' => 1,
                'created_at' => $now,
            ]);
        }

        // Create initial variant
        $colourId = (int) ($this->request->getPost('colour_id') ?: 1);
        $sizeId   = (int) ($this->request->getPost('size_id') ?: 1);
        $stock    = (int) ($this->request->getPost('initial_stock') ?: 10);
        $db->table('product_variants')->insert([
            'product_id'    => $productId,
            'colour_id'     => $colourId,
            'size_id'       => $sizeId,
            'sku'           => strtoupper(trim((string) $this->request->getPost('sku'))) . '-V1',
            'stock_on_hand' => $stock,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return redirect()->to('/admin/products')->with('success', 'Product created successfully.');
    }

    public function editForm(int $id): string
    {
        $db = Database::connect();
        $product = $db->table('products')->where('id', $id)->get()->getRowArray();
        if (! $product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return view('admin/products/form', [
            'pageTitle'  => 'Edit Product — FOX APPARELS Admin',
            'activeNav'  => 'products',
            'product'    => $product,
            'categories' => $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'colours'    => $db->table('product_colours')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'sizes'      => $db->table('product_sizes')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
        ]);
    }

    public function update(int $id)
    {
        $db = Database::connect();
        $db->table('products')->where('id', $id)->update([
            'name'              => trim((string) $this->request->getPost('name')),
            'category_id'       => (int) $this->request->getPost('category_id'),
            'short_description' => trim((string) $this->request->getPost('short_description')),
            'description'       => trim((string) $this->request->getPost('description')),
            'regular_price'     => (float) $this->request->getPost('regular_price'),
            'sale_price'        => $this->request->getPost('sale_price') ? (float) $this->request->getPost('sale_price') : null,
            'is_published'      => $this->request->getPost('is_published') ? 1 : 0,
            'is_featured'       => $this->request->getPost('is_featured') ? 1 : 0,
            'is_trending'       => $this->request->getPost('is_trending') ? 1 : 0,
            'is_best_seller'    => $this->request->getPost('is_best_seller') ? 1 : 0,
            'is_new_arrival'    => $this->request->getPost('is_new_arrival') ? 1 : 0,
            'is_on_sale'        => $this->request->getPost('sale_price') ? 1 : 0,
            'studio_enabled'    => $this->request->getPost('studio_enabled') ? 1 : 0,
            'studio_slot'       => (string) ($this->request->getPost('studio_slot') ?: 'none'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/admin/products')->with('success', 'Product updated.');
    }

    public function inventory(): string
    {
        $db = Database::connect();
        $variants = $db->table('product_variants pv')
            ->select('pv.*, p.name AS product_name, pc.name AS colour_name, ps.name AS size_name')
            ->join('products p', 'p.id = pv.product_id')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id')
            ->orderBy('(pv.stock_on_hand - pv.reserved_stock)', 'ASC', false)
            ->get()
            ->getResultArray();

        $movements = $db->table('inventory_movements im')
            ->select('im.*, pv.sku AS variant_sku, p.name AS product_name')
            ->join('product_variants pv', 'pv.id = im.variant_id')
            ->join('products p', 'p.id = pv.product_id')
            ->orderBy('im.created_at', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        return view('admin/inventory/index', [
            'pageTitle' => 'Inventory — FOX APPARELS Admin',
            'activeNav' => 'inventory',
            'variants'  => $variants,
            'movements' => $movements,
        ]);
    }

    public function adjustStock()
    {
        $variantId = (int) $this->request->getPost('variant_id');
        $type      = (string) $this->request->getPost('movement_type');
        $qty       = (int) $this->request->getPost('quantity');
        $reason    = trim((string) $this->request->getPost('reason'));

        $inv = new InventoryService();
        $res = $inv->adjustStock($variantId, $type, $qty, $reason, (int) session()->get('admin_user_id'));

        if ($this->request->isAJAX()) {
            return fox_json($res['success'], $res['message'] ?? 'Stock adjusted.', $res);
        }
        return redirect()->to('/admin/inventory')->with($res['success'] ? 'success' : 'error', $res['message'] ?? 'Stock updated.');
    }

    public function exportInventoryCsv()
    {
        $db = Database::connect();
        $rows = $db->table('product_variants pv')
            ->select('pv.sku, p.name AS product, pc.name AS colour, ps.name AS size, pv.stock_on_hand, pv.reserved_stock')
            ->join('products p', 'p.id = pv.product_id')
            ->join('product_colours pc', 'pc.id = pv.colour_id')
            ->join('product_sizes ps', 'ps.id = pv.size_id')
            ->get()
            ->getResultArray();

        $csv = "SKU,Product,Colour,Size,Stock On Hand,Reserved,Available\n";
        foreach ($rows as $r) {
            $avail = max(0, (int) $r['stock_on_hand'] - (int) $r['reserved_stock']);
            $csv .= sprintf("\"%s\",\"%s\",\"%s\",\"%s\",%d,%d,%d\n", $r['sku'], $r['product'], $r['colour'], $r['size'], $r['stock_on_hand'], $r['reserved_stock'], $avail);
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="fox-inventory.csv"')
            ->setBody($csv);
    }

    public function categories(): string
    {
        $db = Database::connect();
        $categories = $db->table('categories')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        return view('admin/products/categories', [
            'pageTitle'  => 'Categories — FOX APPARELS Admin',
            'activeNav'  => 'categories',
            'categories' => $categories,
        ]);
    }
}
