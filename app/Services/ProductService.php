<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Database;

/**
 * Creating and editing a catalogue product together with its variants, images and
 * Style Studio garment. Everything is written in one transaction: either the whole
 * product is saved or nothing is, including files already moved into place.
 */
class ProductService
{
    public const IMAGE_TYPES = ['main', 'alternate', 'back', 'detail', 'lifestyle', 'studio_transparent'];
    public const SLOTS       = ['none', 'top', 'bottom', 'footwear'];
    public const MAX_IMAGE_KB = 6144;
    public const MAX_NEW_IMAGES = 12;

    private const SIZE_GROUP = ['top' => 'tops', 'bottom' => 'bottoms', 'footwear' => 'footwear'];
    private const GARMENT_FOLDER = ['top' => 'tops', 'bottom' => 'bottoms', 'footwear' => 'footwear'];
    private const UPLOAD_DIR = '/assets/images/products/';

    /** Text columns and their column widths (0 = TEXT). */
    private const TEXT_FIELDS = [
        'short_description' => 300, 'description' => 0, 'material' => 100, 'fabric' => 100, 'fit' => 80,
        'pattern' => 80, 'sleeve' => 80, 'collar' => 80, 'occasion' => 100, 'care_instructions' => 0,
        'search_keywords' => 255, 'meta_title' => 200, 'meta_description' => 320,
    ];

    protected BaseConnection $db;

    /** @var list<string> files written during the current save, removed on failure */
    private array $written = [];

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * @param array $input    posted scalar fields
     * @param array $variants rows: id?, colour_id, size_id, sku, regular_price_override, sale_price_override, stock, low_stock_threshold, is_active
     * @param array $existing existing image rows keyed by id: alt_text, image_type, sort_order, remove
     * @param array $uploads  rows: file (UploadedFile), image_type, alt_text, sort_order
     * @param ?string $primary "id:12" or "new:0"
     *
     * @return array{success: bool, id?: int, errors?: list<string>}
     */
    public function save(?int $productId, array $input, array $variants, array $existing = [], array $uploads = [], ?string $primary = null, ?int $adminId = null): array
    {
        $this->written = [];
        $product = null;
        if ($productId !== null) {
            $product = $this->db->table('products')->where('id', $productId)->get()->getRowArray();
            if (! $product) {
                return ['success' => false, 'errors' => ['This product no longer exists.']];
            }
            if ($product['deleted_at'] !== null) {
                return ['success' => false, 'errors' => ['Restore this product before editing it.']];
            }
        }

        $errors = [];
        $fields = $this->productFields($input, $product, $errors);
        $category = $this->db->table('categories')->where('id', (int) ($input['category_id'] ?? 0))->get()->getRowArray();
        if (! $category) {
            $errors[] = 'Choose a category.';
        }
        $rows = $this->variantRows($variants, $productId, $category, $fields['sku'] ?? '', $errors);
        $this->checkUploads($uploads, $fields['studio_slot'] ?? 'none', $errors);
        $removed = $this->imagesToRemove($productId, $existing);
        $this->checkStudio($productId, $fields, $uploads, $removed, $errors);
        // a shoe must never hang in the tops row
        if (! empty($fields['studio_enabled']) && $category && isset(self::SIZE_GROUP[$category['studio_slot']])
            && ($fields['studio_slot'] ?? 'none') !== 'none' && $fields['studio_slot'] !== $category['studio_slot']) {
            $errors[] = "{$category['name']} belongs in the Studio's {$category['studio_slot']} row.";
        }

        if ($errors) {
            return ['success' => false, 'errors' => array_values(array_unique($errors))];
        }

        $this->db->transException(true);
        try {
            $this->db->transBegin();
            $now = date('Y-m-d H:i:s');
            $fields['updated_at'] = $now;

            if ($productId === null) {
                $this->db->table('products')->insert($fields + ['created_at' => $now]);
                $productId = (int) $this->db->insertID();
            } else {
                $this->db->table('products')->where('id', $productId)->update($fields);
            }

            $this->saveVariants($productId, $rows, $adminId);
            $this->saveImages($productId, $fields, $existing, $removed, $uploads, $primary);
            $this->saveStudio($productId, $fields, $input);
            $this->log($adminId, $product ? 'product_updated' : 'product_created', $productId, $fields['sku']);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            foreach ($this->written as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            log_message('error', 'Product save failed: {message}', ['message' => $e->getMessage()]);
            $duplicate = str_contains($e->getMessage(), 'Duplicate entry');

            return ['success' => false, 'errors' => [$duplicate
                ? 'That SKU, slug or colour and size combination is already in use. Nothing was saved.'
                : 'The product could not be saved and nothing was changed. The reason is in writable/logs.']];
        } finally {
            $this->db->transException(false);
        }

        foreach ($removed as $image) {
            $this->deleteIfUnused($image['image_path']);
        }

        return ['success' => true, 'id' => $productId];
    }

    // ---------- validation ----------

    private function productFields(array $input, ?array $product, array &$errors): array
    {
        $text = static fn (string $key): string => trim((string) ($input[$key] ?? ''));
        $id = $product ? (int) $product['id'] : 0;

        $name = $text('name');
        if ($name === '' || mb_strlen($name) > 180) {
            $errors[] = 'Enter a product name of up to 180 characters.';
        }

        $sku = strtoupper($text('sku'));
        if (! preg_match('/^[A-Z0-9][A-Z0-9._\-]{1,63}$/', $sku)) {
            $errors[] = 'SKU must be 2 to 64 letters, numbers, dots, dashes or underscores.';
        } elseif ($clash = $this->db->table('products')->where('sku', $sku)->where('id !=', $id)->get()->getRowArray()) {
            $errors[] = 'SKU ' . $sku . ' is already used by ' . $clash['name'] . ($clash['deleted_at'] ? ' (archived).' : '.');
        }

        $slug = url_title($text('slug') !== '' ? $text('slug') : $name, '-', true);
        $slug = mb_substr($slug, 0, 190);
        if ($slug !== '' && $this->db->table('products')->where('slug', $slug)->where('id !=', $id)->countAllResults()) {
            if ($text('slug') !== '') {
                $errors[] = 'The web address "' . $slug . '" is already used by another product.';
            } else {
                $slug .= '-' . bin2hex(random_bytes(2));
            }
        }

        $regular = $text('regular_price');
        if (! is_numeric($regular) || (float) $regular <= 0 || (float) $regular > 99999999) {
            $errors[] = 'Regular price must be a number above zero.';
        }
        $sale = $text('sale_price');
        if ($sale !== '' && (! is_numeric($sale) || (float) $sale <= 0 || (float) $sale >= (float) $regular)) {
            $errors[] = 'Sale price must be above zero and lower than the regular price, or left empty.';
        }

        $slot = $text('studio_slot') ?: 'none';
        if (! in_array($slot, self::SLOTS, true)) {
            $errors[] = 'Unknown Style Studio slot.';
            $slot = 'none';
        }

        $fields = [
            'name'          => $name,
            'sku'           => $sku,
            'slug'          => $slug,
            'category_id'   => (int) ($input['category_id'] ?? 0),
            'regular_price' => (float) $regular,
            'sale_price'    => $sale === '' ? null : (float) $sale,
            'is_on_sale'    => $sale === '' ? 0 : 1,
            'studio_slot'   => $slot,
        ];
        foreach (self::TEXT_FIELDS as $column => $max) {
            $value = $text($column);
            if ($max && mb_strlen($value) > $max) {
                $errors[] = ucfirst(str_replace('_', ' ', $column)) . " must be {$max} characters or fewer.";
            }
            $fields[$column] = $value === '' ? null : $value;
        }
        foreach (['is_published', 'is_featured', 'is_trending', 'is_best_seller', 'is_new_arrival', 'studio_enabled'] as $flag) {
            $fields[$flag] = empty($input[$flag]) ? 0 : 1;
        }

        return $fields;
    }

    private function variantRows(array $posted, ?int $productId, ?array $category, string $productSku, array &$errors): array
    {
        $colours = array_column($this->db->table('product_colours')->get()->getResultArray(), null, 'id');
        $sizes   = array_column($this->db->table('product_sizes')->get()->getResultArray(), null, 'id');
        $current = $productId
            ? array_column($this->db->table('product_variants')->where('product_id', $productId)->get()->getResultArray(), null, 'id')
            : [];

        $rows = [];
        $combos = [];
        foreach ($current as $variant) {
            $combos[$variant['colour_id'] . '-' . $variant['size_id']] = (int) $variant['id'];
        }
        $skus = [];

        foreach ($posted as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id && ! isset($current[$id])) {
                $errors[] = 'A variant does not belong to this product.';
                continue;
            }
            // colour and size of a saved variant never change: orders and stock history point at it
            $colourId = (int) ($id ? $current[$id]['colour_id'] : ($row['colour_id'] ?? 0));
            $sizeId   = (int) ($id ? $current[$id]['size_id'] : ($row['size_id'] ?? 0));
            if (! isset($colours[$colourId], $sizes[$sizeId])) {
                $errors[] = 'Every variant needs a valid colour and size.';
                continue;
            }
            $label = $colours[$colourId]['name'] . ' / ' . $sizes[$sizeId]['name'];

            if (! $id) {
                $combo = $colourId . '-' . $sizeId;
                if (isset($combos[$combo])) {
                    $errors[] = "The combination {$label} appears twice.";
                    continue;
                }
                $combos[$combo] = 0;
                $group = self::SIZE_GROUP[$category['studio_slot'] ?? ''] ?? null;
                if ($group && $sizes[$sizeId]['size_group'] !== $group) {
                    $errors[] = "Size {$sizes[$sizeId]['name']} does not belong to {$category['name']}.";
                }
            }

            $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
            if ($sku === '') {
                $sku = $id ? $current[$id]['sku'] : mb_substr($productSku . '-' . strtoupper($colours[$colourId]['slug'] . '-' . $sizes[$sizeId]['code']), 0, 100);
            }
            if (! preg_match('/^[A-Z0-9][A-Z0-9._\-]{1,99}$/', $sku)) {
                $errors[] = "{$label}: variant SKU contains characters that are not allowed.";
            } elseif (isset($skus[$sku])) {
                $errors[] = "Variant SKU {$sku} is repeated.";
            } elseif ($this->db->table('product_variants')->where('sku', $sku)->where('id !=', $id)->countAllResults()) {
                $errors[] = "Variant SKU {$sku} is already used by another variant.";
            }
            $skus[$sku] = true;

            $price = static function (string $key) use ($row, $label, &$errors): ?float {
                $value = trim((string) ($row[$key] ?? ''));
                if ($value === '') {
                    return null;
                }
                if (! is_numeric($value) || (float) $value <= 0) {
                    $errors[] = "{$label}: price overrides must be above zero or empty.";
                    return null;
                }
                return (float) $value;
            };
            // An empty stock or threshold box means the default; a typed 0 stays 0.
            $whole = static function (string $key, int $default) use ($row, $label, &$errors): int {
                $value = trim((string) ($row[$key] ?? ''));
                if ($value === '') {
                    return $default;
                }
                if (! ctype_digit($value) || (int) $value > 100000) {
                    $errors[] = "{$label}: " . str_replace('_', ' ', $key) . ' must be a whole number from 0 to 100000.';
                    return $default;
                }
                return (int) $value;
            };

            $regular = $price('regular_price_override');
            $sale = $price('sale_price_override');
            if ($regular !== null && $sale !== null && $sale >= $regular) {
                $errors[] = "{$label}: sale price override must be lower than the regular override.";
            }

            $rows[] = [
                'id'                     => $id,
                'colour_id'              => $colourId,
                'size_id'                => $sizeId,
                'sku'                    => $sku,
                'regular_price_override' => $regular,
                'sale_price_override'    => $sale,
                'stock'                  => $id ? 0 : $whole('stock', 0),
                'low_stock_threshold'    => $whole('low_stock_threshold', 5),
                'is_active'              => empty($row['is_active']) ? 0 : 1,
            ];
        }

        if ($productId === null && ! $rows) {
            $errors[] = 'Add at least one colour and size variant.';
        }

        return $rows;
    }

    private function checkUploads(array $uploads, string $slot, array &$errors): void
    {
        if (count($uploads) > self::MAX_NEW_IMAGES) {
            $errors[] = 'Upload at most ' . self::MAX_NEW_IMAGES . ' images at a time.';
        }
        foreach ($uploads as $upload) {
            $file = $upload['file'];
            $label = $file->getClientName();
            if (! $file->isValid()) {
                $errors[] = "{$label}: " . $file->getErrorString() . '.';
                continue;
            }
            $mime = (string) $file->getMimeType();
            $info = @getimagesize($file->getTempName());
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/avif'], true) || $info === false) {
                $errors[] = "{$label} is not a JPG, PNG, WebP or AVIF image.";
                continue;
            }
            if ($file->getSize() > self::MAX_IMAGE_KB * 1024) {
                $errors[] = "{$label} is larger than " . (self::MAX_IMAGE_KB / 1024) . ' MB.';
            }
            if (! in_array($upload['image_type'], self::IMAGE_TYPES, true)) {
                $errors[] = "{$label}: unknown image type.";
            }
            if ($upload['image_type'] === 'studio_transparent') {
                if ($slot === 'none') {
                    $errors[] = 'Choose a Style Studio slot for the transparent cutout.';
                }
                if (! in_array($mime, ['image/png', 'image/webp'], true) || ! self::hasTransparency($file->getTempName(), $mime)) {
                    $errors[] = "{$label}: the Studio cutout needs a transparent background (PNG or WebP).";
                }
            }
        }
    }

    private function checkStudio(?int $productId, array $fields, array $uploads, array $removed, array &$errors): void
    {
        if (empty($fields['studio_enabled'])) {
            return;
        }
        if (($fields['studio_slot'] ?? 'none') === 'none') {
            $errors[] = 'Choose which Style Studio row the piece belongs to.';
            return;
        }
        if ($productId && $this->db->table('style_studio_items')->where('product_id', $productId)->countAllResults()) {
            return;
        }
        foreach ($uploads as $upload) {
            if ($upload['image_type'] === 'studio_transparent') {
                return;
            }
        }
        if ($productId && $this->cutoutFor($productId, array_column($removed, 'id'))) {
            return;
        }
        $errors[] = 'To show this product in the Style Studio, add an image of type "Studio cutout" with a transparent background.';
    }

    // ---------- writing ----------

    private function saveVariants(int $productId, array $rows, ?int $adminId): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $row) {
            $id = $row['id'];
            $data = [
                'sku'                    => $row['sku'],
                'regular_price_override' => $row['regular_price_override'],
                'sale_price_override'    => $row['sale_price_override'],
                'low_stock_threshold'    => $row['low_stock_threshold'],
                'is_active'              => $row['is_active'],
                'updated_at'             => $now,
            ];
            if ($id) {
                // stock and reservations are only ever changed through InventoryService
                $this->db->table('product_variants')->where('id', $id)->update($data);
                continue;
            }
            $this->db->table('product_variants')->insert($data + [
                'product_id'    => $productId,
                'colour_id'     => $row['colour_id'],
                'size_id'       => $row['size_id'],
                'stock_on_hand' => $row['stock'],
                'created_at'    => $now,
            ]);
            if ($row['stock'] > 0) {
                $this->db->table('inventory_movements')->insert([
                    'variant_id'      => (int) $this->db->insertID(),
                    'movement_type'   => 'addition',
                    'quantity_change' => $row['stock'],
                    'previous_stock'  => 0,
                    'new_stock'       => $row['stock'],
                    'reason'          => 'Initial stock',
                    'reference_type'  => 'admin_adjustment',
                    'admin_user_id'   => $adminId,
                    'created_at'      => $now,
                ]);
            }
        }
    }

    private function saveImages(int $productId, array $fields, array $existing, array $removed, array $uploads, ?string $primary): void
    {
        $removedIds = array_column($removed, 'id');
        if ($removedIds) {
            $this->db->table('product_images')->whereIn('id', $removedIds)->delete();
        }

        foreach ($existing as $id => $meta) {
            if (in_array((string) $id, array_map('strval', $removedIds), true)) {
                continue;
            }
            $type = in_array($meta['image_type'] ?? '', self::IMAGE_TYPES, true) ? $meta['image_type'] : 'alternate';
            $this->db->table('product_images')->where('id', (int) $id)->where('product_id', $productId)->update([
                'alt_text'   => mb_substr(trim((string) ($meta['alt_text'] ?? '')), 0, 200) ?: $fields['name'],
                'image_type' => $type,
                'sort_order' => max(0, min(999, (int) ($meta['sort_order'] ?? 1))),
            ]);
        }

        $newIds = [];
        foreach ($uploads as $key => $upload) {
            $file = $upload['file'];
            $isCutout = $upload['image_type'] === 'studio_transparent';
            $folder = $isCutout ? '/assets/images/garments/' . self::GARMENT_FOLDER[$fields['studio_slot']] . '/' : self::UPLOAD_DIR;
            $path = $this->store($file, $folder);
            $this->db->table('product_images')->insert([
                'product_id' => $productId,
                'image_path' => $path,
                'alt_text'   => mb_substr(trim((string) $upload['alt_text']), 0, 200) ?: $fields['name'],
                'image_type' => $upload['image_type'],
                'sort_order' => max(0, min(999, (int) $upload['sort_order'])),
                'is_primary' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $newIds[$key] = (int) $this->db->insertID();
        }

        // exactly one primary image whenever there is any image
        $images = $this->db->table('product_images')->where('product_id', $productId)
            ->orderBy('is_primary', 'DESC')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        if (! $images) {
            return;
        }
        $chosen = null;
        if ($primary && preg_match('/^(id|new):(\d+)$/', $primary, $m)) {
            $chosen = $m[1] === 'id' ? (int) $m[2] : ($newIds[(int) $m[2]] ?? null);
        }
        if (! in_array($chosen, array_map('intval', array_column($images, 'id')), true)) {
            $chosen = (int) $images[0]['id'];
        }
        $this->db->table('product_images')->where('product_id', $productId)->update(['is_primary' => 0]);
        $this->db->table('product_images')->where('id', $chosen)->update(['is_primary' => 1]);
    }

    private function saveStudio(int $productId, array $fields, array $input): void
    {
        $item = $this->db->table('style_studio_items')->where('product_id', $productId)->get()->getRowArray();
        $now = date('Y-m-d H:i:s');

        if (empty($fields['studio_enabled'])) {
            if ($item) {
                $this->db->table('style_studio_items')->where('id', $item['id'])->update(['is_active' => 0, 'updated_at' => $now]);
            }
            return;
        }

        $cutout = $this->cutoutFor($productId);
        $paths = $cutout ? [
            'transparent_image_path' => $cutout['image_path'],
            'webp_image_path'        => str_ends_with($cutout['image_path'], '.webp') ? $cutout['image_path'] : null,
        ] : [];

        if ($item) {
            $this->db->table('style_studio_items')->where('id', $item['id'])
                ->update($paths + ['slot' => $fields['studio_slot'], 'is_active' => 1, 'updated_at' => $now]);
            return;
        }

        $colour = $this->db->table('product_variants pv')->select('pc.colour_family, pc.lightness, pc.hex_code')
            ->join('product_colours pc', 'pc.id = pv.colour_id')->where('pv.product_id', $productId)
            ->orderBy('pv.id', 'ASC')->get()->getRowArray();
        $audience = in_array($input['studio_audience'] ?? '', ['women', 'men', 'unisex'], true) ? $input['studio_audience'] : 'unisex';
        $formality = in_array($input['studio_formality'] ?? '', ['formal', 'smart_casual', 'casual', 'lounge'], true) ? $input['studio_formality'] : 'smart_casual';

        $this->db->table('style_studio_items')->insert($paths + [
            'product_id'          => $productId,
            'slot'                => $fields['studio_slot'],
            'audience'            => $audience,
            'formality'           => $formality,
            'colour_family'       => $colour['colour_family'] ?? 'black',
            'lightness'           => $colour['lightness'] ?? 'dark',
            'dominant_colour_hex' => $colour['hex_code'] ?? '#10100F',
            'sort_order'          => 100,
            'is_active'           => 1,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);
    }

    private function cutoutFor(int $productId, array $excludeIds = []): ?array
    {
        $builder = $this->db->table('product_images')->where('product_id', $productId)->where('image_type', 'studio_transparent');
        if ($excludeIds) {
            $builder->whereNotIn('id', $excludeIds);
        }

        return $builder->orderBy('id', 'DESC')->get()->getRowArray();
    }

    // ---------- files ----------

    private function store(UploadedFile $file, string $folder): string
    {
        $directory = FCPATH . ltrim($folder, '/');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true)) {
            throw new \RuntimeException('Upload folder is not writable: ' . $folder);
        }
        // the name is random and the extension comes from the file's content, never from the visitor
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'][$file->getMimeType()];
        $name = bin2hex(random_bytes(12)) . '.' . $extension;
        $file->move($directory, $name);
        $this->written[] = $directory . $name;

        return $folder . $name;
    }

    private function imagesToRemove(?int $productId, array $existing): array
    {
        $ids = array_keys(array_filter($existing, static fn ($meta) => ! empty($meta['remove'])));
        if (! $productId || ! $ids) {
            return [];
        }

        return $this->db->table('product_images')->where('product_id', $productId)->whereIn('id', array_map('intval', $ids))->get()->getResultArray();
    }

    /** Remove an uploaded file only when nothing, including past orders, still points at it. */
    private function deleteIfUnused(string $path): void
    {
        if (! str_starts_with($path, self::UPLOAD_DIR)) {
            return;
        }
        $used = $this->db->table('product_images')->where('image_path', $path)->countAllResults()
            + $this->db->table('order_items')->where('image_path', $path)->countAllResults()
            + $this->db->table('categories')->where('image_path', $path)->countAllResults()
            + $this->db->table('style_studio_items')->groupStart()->where('transparent_image_path', $path)->orWhere('webp_image_path', $path)->groupEnd()->countAllResults();
        $file = FCPATH . 'assets/images/products/' . basename($path);
        if (! $used && is_file($file)) {
            unlink($file);
        }
    }

    /** Header check: PNG colour type with alpha (or tRNS), or a WebP flagged as having alpha. */
    public static function hasTransparency(string $path, string $mime): bool
    {
        $bytes = (string) file_get_contents($path);
        if ($mime === 'image/png') {
            $type = ord($bytes[25] ?? "\0");
            return $type === 4 || $type === 6 || str_contains($bytes, 'tRNS');
        }
        $chunk = substr($bytes, 12, 4);
        if ($chunk === 'VP8X') {
            return (ord($bytes[20] ?? "\0") & 0x10) !== 0;
        }

        return $chunk === 'VP8L' && (ord($bytes[24] ?? "\0") & 0x10) !== 0;
    }

    // ---------- status actions ----------

    /** Archive keeps every record; the product leaves the storefront and the Studio. */
    public function archive(int $productId, ?int $adminId = null): bool
    {
        return $this->setStatus($productId, ['deleted_at' => date('Y-m-d H:i:s'), 'is_published' => 0], 'product_archived', $adminId, 'deleted_at IS NULL');
    }

    /** Restored products come back as drafts, to be published deliberately. */
    public function restore(int $productId, ?int $adminId = null): bool
    {
        return $this->setStatus($productId, ['deleted_at' => null], 'product_restored', $adminId, 'deleted_at IS NOT NULL');
    }

    public function toggle(int $productId, string $flag, ?int $adminId = null): bool
    {
        if (! in_array($flag, ['is_published', 'is_featured'], true)) {
            return false;
        }
        $product = $this->db->table('products')->where('id', $productId)->where('deleted_at IS NULL')->get()->getRowArray();

        return $product && $this->setStatus($productId, [$flag => $product[$flag] ? 0 : 1], $flag . '_toggled', $adminId, 'deleted_at IS NULL');
    }

    private function setStatus(int $productId, array $data, string $action, ?int $adminId, string $guard): bool
    {
        $this->db->table('products')->where('id', $productId)->where($guard, null, false)
            ->update($data + ['updated_at' => date('Y-m-d H:i:s')]);
        $changed = $this->db->affectedRows() > 0;
        if ($changed) {
            $this->log($adminId, $action, $productId);
        }

        return $changed;
    }

    private function log(?int $adminId, string $action, int $productId, string $details = ''): void
    {
        $this->db->table('admin_activity_logs')->insert([
            'user_id'     => $adminId,
            'action'      => $action,
            'entity_type' => 'product',
            'entity_id'   => $productId,
            'details'     => $details ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
