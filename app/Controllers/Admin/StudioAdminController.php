<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class StudioAdminController extends BaseController
{
    public function index(): string
    {
        $db = Database::connect();

        $items = $db->table('style_studio_items ssi')
            ->select('ssi.*, p.name AS product_name, p.is_published')
            ->join('products p', 'p.id = ssi.product_id')
            ->orderBy('ssi.slot', 'ASC')
            ->orderBy('ssi.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $themes  = $db->table('style_studio_themes')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $curated = $db->table('curated_outfits')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $licences = $db->table('asset_licence_records')->orderBy('id', 'DESC')->get()->getResultArray();

        $counts = [
            'top'      => count(array_filter($items, fn ($i) => $i['slot'] === 'top' && $i['is_active'])),
            'bottom'   => count(array_filter($items, fn ($i) => $i['slot'] === 'bottom' && $i['is_active'])),
            'footwear' => count(array_filter($items, fn ($i) => $i['slot'] === 'footwear' && $i['is_active'])),
            'themes'   => count(array_filter($themes, fn ($t) => $t['is_active'])),
        ];

        return view('admin/studio/index', [
            'pageTitle' => 'FOX Style Studio Management — Admin',
            'activeNav' => 'studio',
            'items'     => $items,
            'themes'    => $themes,
            'curated'   => $curated,
            'licences'  => $licences,
            'counts'    => $counts,
            'moods'     => $db->table('style_studio_moods')->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'itemMoods' => $this->itemMoods(),
            // Published products that do not have a Studio garment yet.
            'unmapped'  => $db->table('products')
                ->select('id, name, sku')
                ->where('is_published', 1)
                ->where('deleted_at IS NULL')
                ->where('id NOT IN (SELECT product_id FROM style_studio_items)', null, false)
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray(),
        ]);
    }

    private const LIGHTNESS = ['dark', 'medium', 'light'];
    private const FORMALITY = ['formal', 'smart_casual', 'casual', 'lounge'];

    private const ITEM_RULES = [
        'slot'          => 'required|in_list[top,bottom,footwear]',
        'audience'      => 'required|in_list[women,men,unisex]',
        'colour_family' => 'required|alpha_dash|max_length[40]',
        'lightness'     => 'required|in_list[dark,medium,light]',
        'formality'     => 'required|in_list[formal,smart_casual,casual,lounge]',
        'scale_factor'  => 'required|decimal|greater_than_equal_to[0.5]|less_than_equal_to[1.6]',
        'offset_x'      => 'required|integer|greater_than_equal_to[-200]|less_than_equal_to[200]',
        'offset_y'      => 'required|integer|greater_than_equal_to[-200]|less_than_equal_to[200]',
        'sort_order'    => 'required|is_natural|less_than[100000]',
    ];

    public function storeItem()
    {
        $db = Database::connect();
        $rules = self::ITEM_RULES + [
            'product_id' => 'required|is_natural_no_zero',
            'asset'      => 'uploaded[asset]|ext_in[asset,png,webp]|mime_in[asset,image/png,image/webp]|max_size[asset,4096]',
        ];
        if (! $this->validate($rules)) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $product = $db->table('products')->where('id', (int) $this->request->getPost('product_id'))->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $product || $db->table('style_studio_items')->where('product_id', $product['id'])->countAllResults()) {
            return $this->back('Choose a product that is not already in the Studio.', 'error');
        }

        $file = $this->request->getFile('asset');
        $extension = $file->getMimeType() === 'image/webp' ? 'webp' : 'png';
        if (! $this->hasTransparency($file->getTempName(), $extension)) {
            return $this->back('The garment image needs a transparent background (PNG or WebP with alpha).', 'error');
        }

        $slot = (string) $this->request->getPost('slot');
        $folder = ['top' => 'tops', 'bottom' => 'bottoms', 'footwear' => 'footwear'][$slot];
        $name = url_title($product['slug'], '-', true) . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
        $file->move(FCPATH . 'assets/images/garments/' . $folder, $name);
        $path = '/assets/images/garments/' . $folder . '/' . $name;
        $now = date('Y-m-d H:i:s');

        $db->transStart();
        $db->table('style_studio_items')->insert($this->itemFields() + [
            'product_id'             => $product['id'],
            'transparent_image_path' => $path,
            'webp_image_path'        => $extension === 'webp' ? $path : null,
            'is_active'              => 1,
            'created_at'             => $now,
        ]);
        $itemId = (int) $db->insertID();
        $this->saveMoods($itemId);
        $db->table('products')->where('id', $product['id'])->update(['studio_enabled' => 1, 'studio_slot' => $slot, 'updated_at' => $now]);
        if (! $db->table('product_images')->where('product_id', $product['id'])->countAllResults()) {
            $db->table('product_images')->insert([
                'product_id' => $product['id'], 'image_path' => $path, 'alt_text' => $product['name'],
                'image_type' => 'main', 'is_primary' => 1, 'sort_order' => 1, 'created_at' => $now,
            ]);
        }
        $db->transComplete();

        return $this->back($product['name'] . ' added to the Studio.');
    }

    public function updateItem(int $id)
    {
        $db = Database::connect();
        $item = $db->table('style_studio_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return $this->back('Studio item not found.', 'error');
        }
        if (! $this->validate(self::ITEM_RULES)) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $db->transStart();
        $db->table('style_studio_items')->where('id', $id)->update($this->itemFields());
        $this->saveMoods($id);
        $db->table('products')->where('id', $item['product_id'])->update([
            'studio_slot' => (string) $this->request->getPost('slot'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        return $this->back('Studio mapping saved.');
    }

    private function back(string $message, string $type = 'success')
    {
        return redirect()->to('/admin/style-studio')->with($type, $message);
    }

    private function itemFields(): array
    {
        return [
            'slot'          => (string) $this->request->getPost('slot'),
            'audience'      => (string) $this->request->getPost('audience'),
            'colour_family' => strtolower((string) $this->request->getPost('colour_family')),
            'lightness'     => (string) $this->request->getPost('lightness'),
            'formality'     => (string) $this->request->getPost('formality'),
            'scale_factor'  => (float) $this->request->getPost('scale_factor'),
            'offset_x'      => (int) $this->request->getPost('offset_x'),
            'offset_y'      => (int) $this->request->getPost('offset_y'),
            'sort_order'    => (int) $this->request->getPost('sort_order'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
    }

    private function saveMoods(int $itemId): void
    {
        $db = Database::connect();
        $valid = array_column($db->table('style_studio_moods')->select('id')->get()->getResultArray(), 'id');
        $chosen = array_intersect(array_map('intval', (array) $this->request->getPost('moods')), array_map('intval', $valid));

        $db->table('style_studio_item_moods')->where('studio_item_id', $itemId)->delete();
        foreach ($chosen as $moodId) {
            $db->table('style_studio_item_moods')->insert(['studio_item_id' => $itemId, 'mood_id' => $moodId]);
        }
    }

    private function itemMoods(): array
    {
        $map = [];
        foreach (Database::connect()->table('style_studio_item_moods')->get()->getResultArray() as $row) {
            $map[(int) $row['studio_item_id']][] = (int) $row['mood_id'];
        }
        return $map;
    }

    /** Header check: PNG colour type with alpha (or tRNS), or a WebP flagged as having alpha. */
    private function hasTransparency(string $path, string $extension): bool
    {
        $bytes = (string) file_get_contents($path);
        if ($extension === 'png') {
            $type = ord($bytes[25] ?? "\0");
            return $type === 4 || $type === 6 || str_contains($bytes, 'tRNS');
        }
        $chunk = substr($bytes, 12, 4);
        if ($chunk === 'VP8X') {
            return (ord($bytes[20]) & 0x10) !== 0;
        }
        return $chunk === 'VP8L' && (ord($bytes[24]) & 0x10) !== 0;
    }

    public function toggleItem(int $id)
    {
        $db = Database::connect();
        $item = $db->table('style_studio_items')->where('id', $id)->get()->getRowArray();
        if ($item) {
            $db->table('style_studio_items')->where('id', $id)->update([
                'is_active'  => $item['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to('/admin/style-studio')->with('success', 'Studio item status updated.');
    }

    public function toggleTheme(int $id)
    {
        $db = Database::connect();
        $theme = $db->table('style_studio_themes')->where('id', $id)->get()->getRowArray();
        if ($theme) {
            $db->table('style_studio_themes')->where('id', $id)->update([
                'is_active'  => $theme['is_active'] ? 0 : 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return redirect()->to('/admin/style-studio')->with('success', 'Studio theme updated.');
    }
}
