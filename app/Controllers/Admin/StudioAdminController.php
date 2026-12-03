<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AdminLogService;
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

        foreach ($items as &$it) {
            $imgPath = $it['webp_image_path'] ?: $it['transparent_image_path'];
            $abs     = $imgPath ? FCPATH . ltrim($imgPath, '/') : '';
            $it['asset_ext']        = $imgPath ? strtoupper(pathinfo($imgPath, PATHINFO_EXTENSION)) : '—';
            $it['asset_dimensions'] = '—';
            if ($abs && is_file($abs)) {
                $info = @getimagesize($abs);
                if ($info && ! empty($info[0]) && ! empty($info[1])) {
                    $it['asset_dimensions'] = $info[0] . ' × ' . $info[1] . ' px';
                }
            }
        }
        unset($it);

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
        AdminLogService::log('studio_item_created', 'style_studio_item', $itemId, $product['name'], $db);

        return $this->back($product['name'] . ' added to the Studio.');
    }

    public function updateItem(int $id)
    {
        $db = Database::connect();
        $item = $db->table('style_studio_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return $this->back('Studio item not found.', 'error');
        }

        $rules = self::ITEM_RULES;
        $file  = $this->request->getFile('asset');
        $hasUpload = $file && $file->isValid() && ! $file->hasMoved();
        if ($hasUpload) {
            $rules['asset'] = 'ext_in[asset,png,webp]|mime_in[asset,image/png,image/webp]|max_size[asset,4096]';
        }
        if (! $this->validate($rules)) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $fields = $this->itemFields();
        $oldPaths = [];
        if ($hasUpload) {
            $extension = $file->getMimeType() === 'image/webp' ? 'webp' : 'png';
            if (! $this->hasTransparency($file->getTempName(), $extension)) {
                return $this->back('The replacement garment image needs a transparent background (PNG or WebP with alpha).', 'error');
            }
            $slot   = (string) $this->request->getPost('slot');
            $folder = ['top' => 'tops', 'bottom' => 'bottoms', 'footwear' => 'footwear'][$slot];
            $prod   = $db->table('products')->select('slug')->where('id', (int) $item['product_id'])->get()->getRowArray();
            $name   = url_title($prod['slug'] ?? 'garment', '-', true) . '-' . bin2hex(random_bytes(3)) . '.' . $extension;
            $file->move(FCPATH . 'assets/images/garments/' . $folder, $name);
            $newPath = '/assets/images/garments/' . $folder . '/' . $name;

            $oldPaths[] = $item['transparent_image_path'];
            if (! empty($item['webp_image_path'])) {
                $oldPaths[] = $item['webp_image_path'];
            }
            $fields['transparent_image_path'] = $newPath;
            $fields['webp_image_path']        = $extension === 'webp' ? $newPath : null;
        }

        $db->transStart();
        $db->table('style_studio_items')->where('id', $id)->update($fields);
        $this->saveMoods($id);
        $db->table('products')->where('id', $item['product_id'])->update([
            'studio_slot' => (string) $this->request->getPost('slot'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        foreach (array_unique(array_filter($oldPaths)) as $old) {
            $this->deleteAssetIfUnused($old, $db);
        }

        AdminLogService::log('studio_item_updated', 'style_studio_item', $id, 'Slot: ' . $fields['slot'], $db);
        return $this->back('Studio mapping saved.');
    }

    public function deleteItem(int $id)
    {
        $db   = Database::connect();
        $item = $db->table('style_studio_items')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return $this->back('Studio item not found.', 'error');
        }

        $curatedRefs = $db->table('curated_outfits')
            ->groupStart()
                ->where('top_item_id', $id)
                ->orWhere('bottom_item_id', $id)
                ->orWhere('footwear_item_id', $id)
            ->groupEnd()
            ->countAllResults();

        $savedRefs = $db->table('saved_looks')
            ->groupStart()
                ->where('top_item_id', $id)
                ->orWhere('bottom_item_id', $id)
                ->orWhere('footwear_item_id', $id)
            ->groupEnd()
            ->countAllResults();

        if ($curatedRefs > 0 || $savedRefs > 0) {
            $db->table('style_studio_items')->where('id', $id)->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
            AdminLogService::log('studio_item_disabled', 'style_studio_item', $id, 'Referenced by saved/curated looks', $db);
            return $this->back('This garment is referenced by existing curated or saved looks, so it was disabled instead of deleted.');
        }

        $paths = array_filter([$item['transparent_image_path'], $item['webp_image_path']]);
        $db->transStart();
        $db->table('style_studio_item_moods')->where('studio_item_id', $id)->delete();
        $db->table('style_studio_items')->where('id', $id)->delete();
        $db->table('products')->where('id', (int) $item['product_id'])->update(['studio_enabled' => 0, 'updated_at' => date('Y-m-d H:i:s')]);
        $db->transComplete();

        foreach (array_unique($paths) as $p) {
            $this->deleteAssetIfUnused($p, $db);
        }

        AdminLogService::log('studio_item_deleted', 'style_studio_item', $id, null, $db);
        return $this->back('Garment removed from the Style Studio.');
    }

    private function deleteAssetIfUnused(string $relativePath, $db): void
    {
        if ($relativePath === '' || ! str_starts_with($relativePath, '/assets/images/garments/')) {
            return;
        }
        $inStudio = $db->table('style_studio_items')
            ->groupStart()
                ->where('transparent_image_path', $relativePath)
                ->orWhere('webp_image_path', $relativePath)
            ->groupEnd()
            ->countAllResults();
        $inProducts = $db->table('product_images')->where('image_path', $relativePath)->countAllResults();

        if ($inStudio === 0 && $inProducts === 0) {
            $abs = FCPATH . ltrim($relativePath, '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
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
        if (! $theme) {
            return $this->back('Theme not found.', 'error');
        }
        if ((int) $theme['is_default'] === 1 && (int) $theme['is_active'] === 1) {
            return $this->back('Cannot disable the active default theme. Set another default theme first.', 'error');
        }
        $db->table('style_studio_themes')->where('id', $id)->update([
            'is_active'  => $theme['is_active'] ? 0 : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        AdminLogService::log('studio_theme_toggled', 'style_studio_theme', $id, $theme['name'], $db);
        return $this->back('Studio theme updated.');
    }

    public function storeTheme()
    {
        $db    = Database::connect();
        $rules = $this->themeRules();
        if (! $this->validate($rules)) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $name = trim((string) $this->request->getPost('name'));
        $slug = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        if ($db->table('style_studio_themes')->where('slug', $slug)->countAllResults()) {
            $slug .= '-' . bin2hex(random_bytes(2));
        }

        $isDefault = $this->request->getPost('is_default') ? 1 : 0;
        $isActive  = $isDefault ? 1 : ($this->request->getPost('is_active') ? 1 : 0);
        $now       = date('Y-m-d H:i:s');

        $db->transStart();
        if ($isDefault) {
            $db->table('style_studio_themes')->update(['is_default' => 0]);
        }
        $db->table('style_studio_themes')->insert($this->themeFields($name, $slug, $isDefault, $isActive) + [
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $themeId = (int) $db->insertID();
        $db->transComplete();

        AdminLogService::log('studio_theme_created', 'style_studio_theme', $themeId, $name, $db);
        return $this->back('Theme "' . $name . '" created.');
    }

    public function updateTheme(int $id)
    {
        $db    = Database::connect();
        $theme = $db->table('style_studio_themes')->where('id', $id)->get()->getRowArray();
        if (! $theme) {
            return $this->back('Theme not found.', 'error');
        }
        if (! $this->validate($this->themeRules())) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $name      = trim((string) $this->request->getPost('name'));
        $slug      = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        $dup       = $db->table('style_studio_themes')->where('slug', $slug)->where('id !=', $id)->countAllResults();
        if ($dup) {
            return $this->back('Another theme already uses the slug "' . $slug . '".', 'error');
        }

        $isDefault = $this->request->getPost('is_default') ? 1 : 0;
        $isActive  = $isDefault ? 1 : ($this->request->getPost('is_active') ? 1 : 0);

        $db->transStart();
        if ($isDefault) {
            $db->table('style_studio_themes')->update(['is_default' => 0]);
        }
        $db->table('style_studio_themes')->where('id', $id)->update(
            $this->themeFields($name, $slug, $isDefault, $isActive) + ['updated_at' => date('Y-m-d H:i:s')]
        );
        $db->transComplete();

        AdminLogService::log('studio_theme_updated', 'style_studio_theme', $id, $name, $db);
        return $this->back('Theme "' . $name . '" updated.');
    }

    public function setDefaultTheme(int $id)
    {
        $db    = Database::connect();
        $theme = $db->table('style_studio_themes')->where('id', $id)->get()->getRowArray();
        if (! $theme) {
            return $this->back('Theme not found.', 'error');
        }

        $db->transStart();
        $db->table('style_studio_themes')->update(['is_default' => 0]);
        $db->table('style_studio_themes')->where('id', $id)->update([
            'is_default' => 1,
            'is_active'  => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transComplete();

        AdminLogService::log('studio_theme_default', 'style_studio_theme', $id, $theme['name'], $db);
        return $this->back('"' . $theme['name'] . '" is now the default Style Studio theme.');
    }

    public function deleteTheme(int $id)
    {
        $db    = Database::connect();
        $theme = $db->table('style_studio_themes')->where('id', $id)->get()->getRowArray();
        if (! $theme) {
            return $this->back('Theme not found.', 'error');
        }
        if ((int) $theme['is_default'] === 1) {
            return $this->back('Cannot delete the default theme. Assign another default theme first.', 'error');
        }

        $savedCount   = $db->table('saved_looks')->where('theme_id', $id)->countAllResults();
        $curatedCount = $db->table('curated_outfits')->where('theme_id', $id)->countAllResults();
        $itemCount    = $db->table('style_studio_items')->where('preferred_theme_id', $id)->countAllResults();

        if ($savedCount > 0 || $curatedCount > 0 || $itemCount > 0) {
            return $this->back(sprintf(
                'Cannot delete "%s" because it is referenced by %d saved look(s), %d curated outfit(s), and %d Studio item(s). Disable it instead.',
                $theme['name'],
                $savedCount,
                $curatedCount,
                $itemCount
            ), 'error');
        }

        $db->table('style_studio_themes')->where('id', $id)->delete();
        AdminLogService::log('studio_theme_deleted', 'style_studio_theme', $id, $theme['name'], $db);
        return $this->back('Theme "' . $theme['name'] . '" deleted.');
    }

    private function themeRules(): array
    {
        $hex = 'required|regex_match[/^#[0-9A-Fa-f]{6}$/]';
        return [
            'name'               => 'required|min_length[2]|max_length[80]',
            'bg_hex'             => $hex,
            'surface_hex'        => $hex,
            'text_primary_hex'   => $hex,
            'text_secondary_hex' => $hex,
            'accent_hex'         => $hex,
            'border_hex'         => $hex,
            'button_bg_hex'      => $hex,
            'button_text_hex'    => $hex,
            'contrast_mode'      => 'required|in_list[dark,light]',
            'sort_order'         => 'permit_empty|is_natural',
        ];
    }

    private function themeFields(string $name, string $slug, int $isDefault, int $isActive): array
    {
        return [
            'name'               => $name,
            'slug'               => $slug,
            'bg_hex'             => strtoupper((string) $this->request->getPost('bg_hex')),
            'surface_hex'        => strtoupper((string) $this->request->getPost('surface_hex')),
            'text_primary_hex'   => strtoupper((string) $this->request->getPost('text_primary_hex')),
            'text_secondary_hex' => strtoupper((string) $this->request->getPost('text_secondary_hex')),
            'accent_hex'         => strtoupper((string) $this->request->getPost('accent_hex')),
            'border_hex'         => strtoupper((string) $this->request->getPost('border_hex')),
            'button_bg_hex'      => strtoupper((string) $this->request->getPost('button_bg_hex')),
            'button_text_hex'    => strtoupper((string) $this->request->getPost('button_text_hex')),
            'contrast_mode'      => (string) $this->request->getPost('contrast_mode'),
            'is_default'         => $isDefault,
            'is_active'          => $isActive,
            'sort_order'         => (int) ($this->request->getPost('sort_order') ?: 0),
        ];
    }

    public function storeMood()
    {
        $db   = Database::connect();
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->back('Mood name is required.', 'error');
        }
        $slug = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        if ($db->table('style_studio_moods')->where('slug', $slug)->countAllResults()) {
            $slug .= '-' . bin2hex(random_bytes(2));
        }

        $db->table('style_studio_moods')->insert([
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')),
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        $moodId = (int) $db->insertID();
        AdminLogService::log('studio_mood_created', 'style_studio_mood', $moodId, $name, $db);
        return $this->back('Mood "' . $name . '" created.');
    }

    public function updateMood(int $id)
    {
        $db   = Database::connect();
        $mood = $db->table('style_studio_moods')->where('id', $id)->get()->getRowArray();
        if (! $mood) {
            return $this->back('Mood not found.', 'error');
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return $this->back('Mood name is required.', 'error');
        }
        $slug = url_title(trim((string) $this->request->getPost('slug')) ?: $name, '-', true);
        if ($db->table('style_studio_moods')->where('slug', $slug)->where('id !=', $id)->countAllResults()) {
            return $this->back('Slug "' . $slug . '" is already in use.', 'error');
        }

        $db->table('style_studio_moods')->where('id', $id)->update([
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')),
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        AdminLogService::log('studio_mood_updated', 'style_studio_mood', $id, $name, $db);
        return $this->back('Mood "' . $name . '" updated.');
    }

    public function deleteMood(int $id)
    {
        $db   = Database::connect();
        $mood = $db->table('style_studio_moods')->where('id', $id)->get()->getRowArray();
        if (! $mood) {
            return $this->back('Mood not found.', 'error');
        }
        if ($db->table('curated_outfits')->where('mood_id', $id)->countAllResults()) {
            $db->table('style_studio_moods')->where('id', $id)->update(['is_active' => 0]);
            return $this->back('Mood is used by curated outfits, so it was deactivated instead of deleted.');
        }
        $db->table('style_studio_item_moods')->where('mood_id', $id)->delete();
        $db->table('style_studio_moods')->where('id', $id)->delete();
        AdminLogService::log('studio_mood_deleted', 'style_studio_mood', $id, $mood['name'], $db);
        return $this->back('Mood deleted.');
    }

    public function storeCurated()
    {
        $db    = Database::connect();
        $title = trim((string) $this->request->getPost('title'));
        $top   = (int) $this->request->getPost('top_item_id');
        $bot   = (int) $this->request->getPost('bottom_item_id');
        $foot  = (int) $this->request->getPost('footwear_item_id');
        if ($title === '' || ! $top || ! $bot || ! $foot) {
            return $this->back('Title, Top, Bottom, and Footwear are required for a curated outfit.', 'error');
        }
        $slug = url_title($title, '-', true);
        if ($db->table('curated_outfits')->where('slug', $slug)->countAllResults()) {
            $slug .= '-' . bin2hex(random_bytes(2));
        }
        $now = date('Y-m-d H:i:s');
        $db->table('curated_outfits')->insert([
            'title'            => $title,
            'slug'             => $slug,
            'description'      => trim((string) $this->request->getPost('description')),
            'top_item_id'      => $top,
            'bottom_item_id'   => $bot,
            'footwear_item_id' => $foot,
            'mood_id'          => $this->request->getPost('mood_id') ? (int) $this->request->getPost('mood_id') : null,
            'theme_id'         => $this->request->getPost('theme_id') ? (int) $this->request->getPost('theme_id') : null,
            'is_featured'      => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?: 0),
            'created_at'       => $now,
        ]);
        $outfitId = (int) $db->insertID();
        AdminLogService::log('curated_outfit_created', 'curated_outfit', $outfitId, $title, $db);
        return $this->back('Curated outfit "' . $title . '" created.');
    }

    public function updateCurated(int $id)
    {
        $db     = Database::connect();
        $outfit = $db->table('curated_outfits')->where('id', $id)->get()->getRowArray();
        if (! $outfit) {
            return $this->back('Curated outfit not found.', 'error');
        }
        $title = trim((string) $this->request->getPost('title'));
        $top   = (int) $this->request->getPost('top_item_id');
        $bot   = (int) $this->request->getPost('bottom_item_id');
        $foot  = (int) $this->request->getPost('footwear_item_id');
        if ($title === '' || ! $top || ! $bot || ! $foot) {
            return $this->back('Title, Top, Bottom, and Footwear are required.', 'error');
        }

        $db->table('curated_outfits')->where('id', $id)->update([
            'title'            => $title,
            'description'      => trim((string) $this->request->getPost('description')),
            'top_item_id'      => $top,
            'bottom_item_id'   => $bot,
            'footwear_item_id' => $foot,
            'mood_id'          => $this->request->getPost('mood_id') ? (int) $this->request->getPost('mood_id') : null,
            'theme_id'         => $this->request->getPost('theme_id') ? (int) $this->request->getPost('theme_id') : null,
            'is_featured'      => $this->request->getPost('is_featured') ? 1 : 0,
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?: 0),
        ]);
        AdminLogService::log('curated_outfit_updated', 'curated_outfit', $id, $title, $db);
        return $this->back('Curated outfit "' . $title . '" updated.');
    }

    public function deleteCurated(int $id)
    {
        $db     = Database::connect();
        $outfit = $db->table('curated_outfits')->where('id', $id)->get()->getRowArray();
        if (! $outfit) {
            return $this->back('Curated outfit not found.', 'error');
        }
        $db->table('curated_outfits')->where('id', $id)->delete();
        AdminLogService::log('curated_outfit_deleted', 'curated_outfit', $id, $outfit['title'], $db);
        return $this->back('Curated outfit deleted.');
    }
}
