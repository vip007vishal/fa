<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedCollectionsAccessoriesAndOutfits extends Migration
{
    public function up(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Seed collections_hero and accessories_hero CMS sections idempotently
        $heroSections = [
            [
                'section_key'        => 'collections_hero',
                'eyebrow'            => 'FOX APPARELS / SEASONAL EDITS',
                'title'              => 'Dressing in complete harmony.',
                'subtitle'           => 'Curated Combinations',
                'body_text'          => 'Three-piece pairings composed from the FOX catalogue, ready to wear together or restyle in the Studio.',
                'cta_primary_text'   => 'Explore the looks',
                'cta_primary_url'    => '#curated-outfits',
                'cta_secondary_text' => 'Open Style Studio',
                'cta_secondary_url'  => '/style-studio',
                'image_desktop'      => '/assets/images/homepage/collections-campaign.jpg',
                'image_mobile'       => '/assets/images/homepage/collections-campaign.jpg',
                'image_alt'          => 'FOX APPARELS Seasonal Collections Campaign',
                'image_position'     => '50% 25%',
                'sort_order'         => 1,
                'is_active'          => 1,
                'status'             => 'published',
                'updated_at'         => $now,
            ],
            [
                'section_key'        => 'accessories_hero',
                'eyebrow'            => 'FOX APPARELS / OBJECTS & DETAIL',
                'title'              => 'Finished by the details.',
                'subtitle'           => 'Eyewear, Horology & Leather',
                'body_text'          => 'Eyewear, horology, full-grain leather goods and cashmere accents crafted to complete the wardrobe.',
                'cta_primary_text'   => 'Explore accessories',
                'cta_primary_url'    => '#catalogue',
                'cta_secondary_text' => 'View Collections',
                'cta_secondary_url'  => '/collections',
                'image_desktop'      => '/assets/images/homepage/accessories-campaign.jpg',
                'image_mobile'       => '/assets/images/homepage/accessories-campaign.jpg',
                'image_alt'          => 'FOX APPARELS Luxury Accessories Campaign',
                'image_position'     => '50% 45%',
                'sort_order'         => 2,
                'is_active'          => 1,
                'status'             => 'published',
                'updated_at'         => $now,
            ],
        ];

        foreach ($heroSections as $sec) {
            if (! $this->db->table('homepage_sections')->where('section_key', $sec['section_key'])->countAllResults()) {
                $this->db->table('homepage_sections')->insert($sec);
            }
        }

        // 2. Ensure Accessories category exists (studio_slot = none)
        $accCat = $this->db->table('categories')->where('slug', 'accessories')->get()->getRowArray();
        if (! $accCat) {
            $this->db->table('categories')->insert([
                'name'         => 'Accessories',
                'slug'         => 'accessories',
                'description'  => 'Eyewear, watches, leather belts, wallets and finishing touches.',
                'image_path'   => '/assets/images/accessories/black-gold-club-sunglasses.webp',
                'studio_slot'  => 'none',
                'sort_order'   => 6,
                'is_active'    => 1,
                'show_in_menu' => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $accCatId = (int) $this->db->insertID();
        } else {
            $accCatId = (int) $accCat['id'];
            if (empty($accCat['image_path'])) {
                $this->db->table('categories')->where('id', $accCatId)->update([
                    'image_path' => '/assets/images/accessories/black-gold-club-sunglasses.webp',
                    'updated_at' => $now,
                ]);
            }
        }

        // 3. Ensure One Size exists in product_sizes
        $oneSize = $this->db->table('product_sizes')->where('code', 'OS')->get()->getRowArray();
        if (! $oneSize) {
            $this->db->table('product_sizes')->insert([
                'name'       => 'One Size',
                'code'       => 'OS',
                'size_group' => 'accessories',
                'sort_order' => 99,
            ]);
            $oneSizeId = (int) $this->db->insertID();
        } else {
            $oneSizeId = (int) $oneSize['id'];
        }

        $coloursBySlug = [];
        foreach ($this->db->table('product_colours')->get()->getResultArray() as $c) {
            $coloursBySlug[$c['slug']] = (int) $c['id'];
        }
        $fallbackColourId = reset($coloursBySlug) ?: 1;

        // 4. Seed accessory products idempotently from accessory_manifest.json
        $manifestPath = APPPATH . 'Database/Seeds/accessory_manifest.json';
        if (is_file($manifestPath)) {
            $manifest = json_decode((string) file_get_contents($manifestPath), true) ?: [];
            foreach ($manifest as $idx => $item) {
                $slug = $item['slug'];
                $sku  = 'FOX-ACC-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
                $existingProd = $this->db->table('products')->where('slug', $slug)->get()->getRowArray();
                if (! $existingProd) {
                    $this->db->table('products')->insert([
                        'category_id'     => $accCatId,
                        'name'            => $item['name'],
                        'slug'            => $slug,
                        'sku'             => $sku,
                        'short_description' => ucfirst($item['subcategory']) . ' · FOX Objects',
                        'description'     => $item['description'],
                        'regular_price'   => (float) $item['price'],
                        'is_featured'     => $idx < 4 ? 1 : 0,
                        'is_new_arrival'  => $idx < 4 ? 1 : 0,
                        'is_trending'     => $idx % 3 === 0 ? 1 : 0,
                        'is_published'    => 1,
                        'studio_enabled'  => 0,
                        'studio_slot'     => 'none',
                        'search_keywords' => $item['subcategory'] . ', ' . $item['colour'] . ', accessory, ' . strtolower($item['name']),
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                    $prodId = (int) $this->db->insertID();

                    $this->db->table('product_images')->insert([
                        'product_id' => $prodId,
                        'image_path' => $item['public_path'],
                        'alt_text'   => $item['name'],
                        'image_type' => 'main',
                        'is_primary' => 1,
                        'sort_order' => 1,
                        'created_at' => $now,
                    ]);

                    $colourId = $coloursBySlug[$item['colour']] ?? $fallbackColourId;
                    $this->db->table('product_variants')->insert([
                        'product_id'          => $prodId,
                        'colour_id'           => $colourId,
                        'size_id'             => $oneSizeId,
                        'sku'                 => $sku . '-OS',
                        'stock_on_hand'       => 18,
                        'reserved_stock'      => 0,
                        'low_stock_threshold' => 4,
                        'is_active'           => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ]);
                }

                // Record licence traceability if not already present
                $hasLic = $this->db->table('asset_licence_records')
                    ->where('processed_filename', basename($item['public_path']))
                    ->countAllResults();
                if (! $hasLic) {
                    $this->db->table('asset_licence_records')->insert([
                        'asset_name'         => $item['name'],
                        'source_name'        => str_starts_with($item['source_url'], 'studio-generated:') ? 'FOX Atelier Studio' : 'User-Supplied Stock',
                        'source_url'         => $item['source_url'],
                        'licence_type'       => $item['licence_type'],
                        'download_date'      => date('Y-m-d'),
                        'original_filename'  => $item['original_file'],
                        'processed_filename' => basename($item['public_path']),
                        'dimensions'         => $item['width'] . 'x' . $item['height'],
                        'file_size_bytes'    => (int) ($item['file_size'] ?? 0),
                        'processing_state'   => 'published',
                        'studio_slot'        => 'editorial',
                        'product_id'         => isset($prodId) ? $prodId : ($existingProd['id'] ?? null),
                        'notes'              => 'Subcategory: ' . $item['subcategory'] . ' (alpha-transparent WebP)',
                        'created_at'         => $now,
                    ]);
                }
            }
        }

        // 5. Seed 5 additional curated 3-piece outfits using active Style Studio items
        $studioBySlug = [];
        foreach ($this->db->table('style_studio_items ssi')
            ->select('ssi.id, p.slug')
            ->join('products p', 'p.id = ssi.product_id')
            ->where('ssi.is_active', 1)
            ->get()
            ->getResultArray() as $row) {
            $studioBySlug[$row['slug']] = (int) $row['id'];
        }
        $themesBySlug = [];
        foreach ($this->db->table('style_studio_themes')->get()->getResultArray() as $t) {
            $themesBySlug[$t['slug']] = (int) $t['id'];
        }
        $moodsBySlug = [];
        foreach ($this->db->table('style_studio_moods')->get()->getResultArray() as $m) {
            $moodsBySlug[$m['slug']] = (int) $m['id'];
        }

        $extraOutfits = [
            ['Espresso & Camel', 'espresso-and-camel', 'Corduroy field jacket over stone pleated trousers and cognac tassel loafers.', 'corduroy-field-jacket', 'stone-pleated-trousers', 'cognac-tassel-loafers', 'smart-casual-edit', 'espresso-atelier', 4],
            ['Modern Monochrome', 'modern-monochrome', 'Supple black nappa zip jacket paired with cigarette trousers and kitten slingbacks.', 'nappa-zip-jacket', 'black-cigarette-trousers', 'black-kitten-slingbacks', 'formal-edit', 'warm-ivory', 5],
            ['Soft Ivory Dressing', 'soft-ivory-dressing', 'Butter cashmere knitwear with ivory wide wool trousers and ballet flats.', 'butter-cashmere-cardigan', 'ivory-wide-wool-trousers', 'ivory-ballet-flats', 'casual-edit', 'deep-charcoal', 6],
            ['Burgundy & Slate', 'burgundy-and-slate', 'Silk bow blouse anchored by slate fluid trousers and bordeaux Mary Jane flats.', 'silk-bow-blouse', 'slate-fluid-wide-trousers', 'bordeaux-mary-jane-flats', 'formal-edit', 'subtle-champagne', 7],
            ['Weekend Tailoring', 'weekend-tailoring-edit', 'Textured rose boucle jacket styled with cream cuffed trousers and nude pumps.', 'rose-boucle-jacket', 'cream-cuffed-trousers', 'nude-leather-pumps', 'smart-casual-edit', 'soft-porcelain', 8],
        ];

        foreach ($extraOutfits as [$title, $slug, $desc, $top, $bot, $shoe, $moodSlug, $themeSlug, $order]) {
            if (! isset($studioBySlug[$top], $studioBySlug[$bot], $studioBySlug[$shoe])) {
                continue;
            }
            if ($this->db->table('curated_outfits')->where('slug', $slug)->countAllResults()) {
                continue;
            }
            $this->db->table('curated_outfits')->insert([
                'title'            => $title,
                'slug'             => $slug,
                'description'      => $desc,
                'top_item_id'      => $studioBySlug[$top],
                'bottom_item_id'   => $studioBySlug[$bot],
                'footwear_item_id' => $studioBySlug[$shoe],
                'mood_id'          => $moodsBySlug[$moodSlug] ?? null,
                'theme_id'         => $themesBySlug[$themeSlug] ?? null,
                'is_featured'      => 1,
                'is_active'        => 1,
                'sort_order'       => $order,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }

    public function down(): void
    {
        $this->db->table('homepage_sections')->whereIn('section_key', ['collections_hero', 'accessories_hero'])->delete();
    }
}
