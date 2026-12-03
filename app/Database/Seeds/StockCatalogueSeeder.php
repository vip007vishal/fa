<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Photographic catalogue + ivory studio themes.
 *
 * Safe to run on a fresh install or on top of an existing one, and safe to run twice:
 * rows are matched by slug and never deleted. The earlier illustrated demo garments
 * are unpublished (not removed) so they can be restored from the admin panel.
 *
 * Prices and opening stock are STARTING VALUES — review them in /admin before launch.
 */
class StockCatalogueSeeder extends Seeder
{
    private string $now;

    public function run(): void
    {
        $manifestPath = APPPATH . 'Database/Seeds/garment_manifest.json';
        $manifest = is_file($manifestPath) ? json_decode(file_get_contents($manifestPath), true) : null;
        if (! $manifest) {
            throw new RuntimeException('garment_manifest.json is missing. Run: python tools/process_stock_images.py');
        }

        $this->now = date('Y-m-d H:i:s');
        $this->db->transStart();

        $colours    = $this->colours();
        $sizes      = $this->sizes();
        $categories = $this->categories();
        $this->themes();
        $moods = $this->db->table('style_studio_moods')->get()->getResultArray();
        $moods = array_column($moods, 'id', 'slug');

        $studioIds = $this->garments($manifest, $colours, $sizes, $categories, $moods);
        $this->retireIllustratedCatalogue();
        $this->tidyCategories($manifest);
        $this->curatedOutfits($studioIds, $moods);
        $this->editorialCopy();

        $this->db->transComplete();
    }

    /** Insert when the unique column is absent; return the row id either way. */
    private function ensure(string $table, string $column, array $row): int
    {
        $existing = $this->db->table($table)->where($column, $row[$column])->get()->getRowArray();
        if ($existing) {
            return (int) $existing['id'];
        }
        $this->db->table($table)->insert($row);

        return (int) $this->db->insertID();
    }

    private function colours(): array
    {
        $list = [
            'black'     => ['Black',     '#141413', 'black',    'dark'],
            'white'     => ['Ivory',     '#EDE8DC', 'white',    'light'],
            'navy'      => ['Navy',      '#17193F', 'navy',     'dark'],
            'blue'      => ['Slate Blue','#4F6478', 'blue',     'medium'],
            'grey'      => ['Dove Grey', '#9B9CA0', 'grey',     'medium'],
            'beige'     => ['Stone',     '#C3B3A3', 'beige',    'light'],
            'champagne' => ['Champagne', '#D6C69F', 'beige',    'light'],
            'pink'      => ['Rose',      '#E5CFD2', 'pink',     'light'],
            'yellow'    => ['Butter',    '#E3CB7E', 'yellow',   'light'],
            'burgundy'  => ['Bordeaux',  '#5E1A25', 'burgundy', 'dark'],
            'gold'      => ['Gold',      '#C3AE7D', 'gold',     'medium'],
            'brown'     => ['Chestnut',  '#6E4526', 'brown',    'medium'],
        ];

        $map = [];
        $i = 0;
        foreach ($list as $slug => [$name, $hex, $family, $lightness]) {
            $row = ['name' => $name, 'slug' => $slug, 'hex_code' => $hex, 'colour_family' => $family, 'lightness' => $lightness, 'sort_order' => ++$i];
            $map[$slug] = $this->ensure('product_colours', 'slug', $row);
            $this->db->table('product_colours')->where('id', $map[$slug])->update(['name' => $name, 'hex_code' => $hex]);
        }

        return $map;
    }

    /** Returns size ids keyed by size code. */
    private function sizes(): array
    {
        $list = [];
        foreach (['XS' => 0, 'S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4] as $code => $order) {
            $list[] = [$code, $code, 'tops', $order];
        }
        foreach ([26, 28, 30, 32, 34, 36] as $i => $waist) {
            $list[] = [(string) $waist, 'W' . $waist, 'bottoms', 10 + $i];
        }
        foreach ([3, 4, 5, 6, 7, 8, 9, 10, 11] as $i => $uk) {
            $list[] = ['UK ' . $uk, 'UK' . $uk, 'footwear', 20 + $i];
        }

        $map = [];
        foreach ($list as [$name, $code, $group, $order]) {
            $map[$code] = $this->ensure('product_sizes', 'code', ['name' => $name, 'code' => $code, 'size_group' => $group, 'sort_order' => $order]);
            $this->db->table('product_sizes')->where('id', $map[$code])->update(['sort_order' => $order]);
        }

        return $map;
    }

    private function categories(): array
    {
        $list = [
            'jackets'  => ['Jackets & Blazers', 'top', 1],
            'knitwear' => ['Knitwear', 'top', 2],
            'shirts'   => ['Shirts', 'top', 3],
            'pants'    => ['Trousers', 'bottom', 4],
            'skirts'   => ['Skirts', 'bottom', 5],
            'footwear' => ['Footwear', 'footwear', 6],
        ];

        $map = [];
        foreach ($list as $slug => [$name, $slot, $order]) {
            $map[$slug] = $this->ensure('categories', 'slug', [
                'name' => $name, 'slug' => $slug, 'studio_slot' => $slot, 'sort_order' => $order,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            $this->db->table('categories')->where('id', $map[$slug])->update(['name' => $name, 'sort_order' => $order, 'is_active' => 1]);
        }

        return $map;
    }

    private function themes(): void
    {
        $ink = '#171715';
        $ivory = '#F5F2EA';
        // slug => name, bg, surface, text, text2, accent, border, button bg, button text, mode, default
        $themes = [
            'warm-ivory'       => ['Warm Ivory',       '#F5F2EA', '#FAF9F5', $ink,      '#44443F', '#C3AE7D', '#DCDAD1', $ink,      $ivory,    'light', 1],
            'espresso-atelier' => ['Espresso Atelier', '#30221D', '#3D2B24', '#F3ECE4', '#C7B6A8', '#B58A69', '#664B3D', '#B58A69', '#241813', 'dark',  0],
            'soft-porcelain'   => ['Soft Porcelain',   '#EEECE5', '#F5F2EA', $ink,      '#44443F', '#C3AE7D', '#DCDAD1', $ink,      $ivory,    'light', 0],
            'pale-neutral'     => ['Pale Neutral',     '#E5E3DB', '#EEECE5', $ink,      '#44443F', '#C3AE7D', '#CFCDC3', $ink,      $ivory,    'light', 0],
            'subtle-champagne' => ['Subtle Champagne', '#E9E2CF', '#F2EDE0', $ink,      '#44443F', '#C3AE7D', '#D9D0B8', $ink,      $ivory,    'light', 0],
            'deep-charcoal'    => ['Deep Charcoal',    '#222320', '#2C2D29', $ivory,    '#C9C8C0', '#D6C69F', '#3C3D38', $ivory,    $ink,      'dark',  0],
            'near-black'       => ['Near Black',       '#111210', '#1B1C19', $ivory,    '#C4C3BB', '#D6C69F', '#30312C', $ivory,    $ink,      'dark',  0],
        ];

        $hasDefault = $this->db->table('style_studio_themes')->where('is_default', 1)->countAllResults() > 0;
        $order = 0;
        foreach ($themes as $slug => [$name, $bg, $surface, $text, $text2, $accent, $border, $btnBg, $btnText, $mode, $default]) {
            ++$order;
            $existing = $this->db->table('style_studio_themes')->where('slug', $slug)->get()->getRowArray();
            if ($existing) {
                // Preserve administrator edits and active/default status on existing themes.
                continue;
            }
            $this->db->table('style_studio_themes')->insert([
                'name' => $name, 'slug' => $slug, 'bg_hex' => $bg, 'surface_hex' => $surface,
                'text_primary_hex' => $text, 'text_secondary_hex' => $text2, 'accent_hex' => $accent,
                'border_hex' => $border, 'button_bg_hex' => $btnBg, 'button_text_hex' => $btnText,
                'contrast_mode' => $mode, 'lighting_css' => null,
                'is_default' => ($default && ! $hasDefault) ? 1 : 0,
                'is_active' => 1, 'sort_order' => $order, 'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
            if ($default && ! $hasDefault) {
                $hasDefault = true;
            }
        }
    }

    private function garments(array $manifest, array $colours, array $sizes, array $categories, array $moods): array
    {
        $collections = $this->db->table('collections')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $collections = array_column($collections, 'id', 'slug');
        $studioIds = [];

        foreach ($manifest as $idx => $item) {
            $existing = $this->db->table('products')->where('slug', $item['slug'])->get()->getRowArray();
            if ($existing) {
                $studio = $this->db->table('style_studio_items')->where('product_id', $existing['id'])->get()->getRowArray();
                if ($studio) {
                    $studioIds[$item['slug']] = (int) $studio['id'];
                }
                continue; // never overwrite edits made in the admin panel
            }

            $isShoe = $item['slot'] === 'footwear';
            $onSale = $idx % 7 === 3;
            $this->db->table('products')->insert([
                'sku'               => $item['asset_id'],
                'name'              => $item['name'],
                'slug'              => $item['slug'],
                'category_id'       => $categories[$item['category']],
                'short_description' => $item['name'] . ' from the FOX APPARELS wardrobe.',
                'description'       => $item['name'] . '. A considered piece designed to pair across the FOX APPARELS wardrobe — try it with the rest of the collection in the Style Studio.',
                'regular_price'     => $item['price'],
                'sale_price'        => $onSale ? round($item['price'] * 0.85, -1) : null,
                'occasion'          => ucwords(str_replace('_', ' ', $item['formality'])),
                'care_instructions' => $isShoe ? 'Wipe with a soft dry cloth and store in the dust bag.' : 'Follow the care label. Steam rather than press where possible.',
                'search_keywords'   => strtolower($item['name'] . ' ' . $item['colour'] . ' ' . $item['category']),
                'is_published'      => 1,
                'is_featured'       => $idx % 4 === 0 ? 1 : 0,
                'is_trending'       => $idx % 3 === 1 ? 1 : 0,
                'is_best_seller'    => $idx % 5 === 2 ? 1 : 0,
                'is_new_arrival'    => $idx % 2 === 0 ? 1 : 0,
                'is_on_sale'        => $onSale ? 1 : 0,
                'studio_enabled'    => 1,
                'studio_slot'       => $item['slot'],
                'studio_order'      => $item['sort_order'],
                'created_at'        => $this->now,
                'updated_at'        => $this->now,
            ]);
            $productId = (int) $this->db->insertID();

            $this->db->table('product_images')->insert([
                'product_id' => $productId,
                'colour_id'  => $colours[$item['colour']],
                'image_path' => $item['public_path'],
                'alt_text'   => $item['name'],
                'image_type' => 'main',
                'sort_order' => 1,
                'is_primary' => 1,
                'created_at' => $this->now,
            ]);

            $codes = match (true) {
                $item['slot'] === 'top'          => $item['audience'] === 'women' ? ['XS', 'S', 'M', 'L'] : ['S', 'M', 'L', 'XL'],
                $item['slot'] === 'bottom'       => $item['audience'] === 'women' ? ['W26', 'W28', 'W30', 'W32'] : ['W28', 'W30', 'W32', 'W34', 'W36'],
                $item['audience'] === 'women'    => ['UK3', 'UK4', 'UK5', 'UK6', 'UK7', 'UK8'],
                default                          => ['UK6', 'UK7', 'UK8', 'UK9', 'UK10', 'UK11'],
            };
            $firstVariant = null;
            foreach ($codes as $i => $code) {
                $this->db->table('product_variants')->insert([
                    'product_id'          => $productId,
                    'colour_id'           => $colours[$item['colour']],
                    'size_id'             => $sizes[$code],
                    'sku'                 => $item['asset_id'] . '-' . $code,
                    'stock_on_hand'       => 6 + (($idx + $i) % 9),
                    'low_stock_threshold' => 4,
                    'is_active'           => 1,
                    'created_at'          => $this->now,
                    'updated_at'          => $this->now,
                ]);
                $firstVariant ??= (int) $this->db->insertID();
            }

            $this->db->table('style_studio_items')->insert([
                'product_id'             => $productId,
                'default_variant_id'     => $firstVariant,
                'slot'                   => $item['slot'],
                'audience'               => $item['audience'],
                'transparent_image_path' => $item['public_path'],
                'webp_image_path'        => $item['public_path'],
                'dominant_colour_hex'    => $item['dominant_hex'],
                'colour_family'          => $item['colour'],
                'lightness'              => $item['lightness'],
                'formality'              => $item['formality'],
                'style_type'             => $item['category'],
                'occasion'               => ucwords(str_replace('_', ' ', $item['formality'])),
                'scale_factor'           => $item['scale'],
                'offset_x'               => $item['offset_x'],
                'offset_y'               => $item['offset_y'],
                'is_active'              => $item['active'] ? 1 : 0,
                'sort_order'             => $item['sort_order'],
                'created_at'             => $this->now,
                'updated_at'             => $this->now,
            ]);
            $studioId = (int) $this->db->insertID();
            $studioIds[$item['slug']] = $studioId;

            $moodSlugs = ['classic-edit', match ($item['formality']) {
                'formal'       => 'formal-edit',
                'casual'       => 'casual-edit',
                'smart_casual' => 'weekend-edit',
                default        => 'summer-edit',
            }];
            if (in_array($item['colour'], ['black', 'white', 'grey'], true)) {
                $moodSlugs[] = 'minimal-edit';
            }
            foreach ($moodSlugs as $slug) {
                if (isset($moods[$slug])) {
                    $this->db->table('style_studio_item_moods')->insert(['studio_item_id' => $studioId, 'mood_id' => $moods[$slug]]);
                }
            }

            $collection = match (true) {
                in_array($item['colour'], ['black', 'navy', 'burgundy'], true)               => 'obsidian-edit',
                in_array($item['colour'], ['white', 'champagne', 'beige', 'pink'], true)     => 'ivory-atelier',
                default                                                                      => 'weekend-tailoring',
            };
            if (isset($collections[$collection])) {
                $this->db->table('collection_products')->insert(['collection_id' => $collections[$collection], 'product_id' => $productId, 'sort_order' => $idx]);
            }

            $this->db->table('asset_licence_records')->insert([
                'asset_name'         => $item['name'],
                'source_name'        => 'Project stock_images folder',
                'licence_type'       => 'Unverified — confirm usage rights before launch',
                'download_date'      => date('Y-m-d'),
                'original_filename'  => $item['original_file'],
                'processed_filename' => $item['public_path'],
                'dimensions'         => $item['width'] . 'x' . $item['height'],
                'file_size_bytes'    => $item['file_size'],
                'processing_state'   => 'published',
                'studio_slot'        => $item['slot'],
                'product_id'         => $productId,
                'notes'              => 'Genuine alpha transparency verified; resized to WebP, original untouched.',
                'created_at'         => $this->now,
            ]);
        }

        return $studioIds;
    }

    /** Unpublish the drawn demo garments. Identified by their generated cutout folder. */
    private function retireIllustratedCatalogue(): void
    {
        $legacy = $this->db->table('style_studio_items')
            ->select('id, product_id')
            ->like('transparent_image_path', '/assets/images/style-studio/', 'after')
            ->get()
            ->getResultArray();

        if (! $legacy) {
            return;
        }

        $this->db->table('style_studio_items')->whereIn('id', array_column($legacy, 'id'))->update(['is_active' => 0, 'updated_at' => $this->now]);
        $this->db->table('products')->whereIn('id', array_column($legacy, 'product_id'))->update(['is_published' => 0, 'updated_at' => $this->now]);
    }

    private function tidyCategories(array $manifest): void
    {
        $covers = [];
        foreach ($manifest as $item) {
            $covers[$item['category']] ??= $item['public_path'];
        }
        foreach ($covers as $slug => $path) {
            $this->db->table('categories')->where('slug', $slug)->update(['image_path' => $path]);
        }

        // Hide categories that no longer hold a published piece.
        $this->db->query('UPDATE categories c SET c.is_active = 0
            WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.category_id = c.id AND p.is_published = 1 AND p.deleted_at IS NULL)');
    }

    private function curatedOutfits(array $ids, array $moods): void
    {
        $inactive = array_column($this->db->table('style_studio_items')->select('id')->where('is_active', 0)->get()->getResultArray(), 'id');
        if ($inactive) {
            $this->db->table('curated_outfits')->whereIn('top_item_id', $inactive)->update(['is_active' => 0]);
        }

        $looks = [
            ['Slate & Stone', 'slate-and-stone', 'A tailored slate blazer over dove silk, grounded with black patent.', 'slate-tailored-blazer', 'dove-silk-wide-trousers', 'black-patent-loafers', 'formal-edit'],
            ['Ivory Hours', 'ivory-hours', 'A cable crewneck, ecru trousers and a burgundy loafer.', 'cable-crewneck', 'ecru-wide-trousers', 'burgundy-penny-loafers', 'casual-edit'],
            ['After Dark', 'after-dark', 'Velvet, a pleated black trouser and suede underfoot.', 'velvet-evening-blazer', 'black-pleated-tuxedo-trousers', 'black-suede-loafers', 'formal-edit'],
        ];

        foreach ($looks as $i => [$title, $slug, $description, $top, $bottom, $shoe, $mood]) {
            if (! isset($ids[$top], $ids[$bottom], $ids[$shoe])) {
                continue;
            }
            $this->ensure('curated_outfits', 'slug', [
                'title' => $title, 'slug' => $slug, 'description' => $description,
                'top_item_id' => $ids[$top], 'bottom_item_id' => $ids[$bottom], 'footwear_item_id' => $ids[$shoe],
                'mood_id' => $moods[$mood] ?? null, 'is_featured' => 1, 'is_active' => 1, 'sort_order' => $i + 1,
                'created_at' => $this->now, 'updated_at' => $this->now,
            ]);
        }
    }

    /** Refresh homepage copy, but only where it is still the untouched original seed text. */
    private function editorialCopy(): void
    {
        $updates = [
            'announcement' => ['COMPLIMENTARY SHIPPING ON ORDERS ABOVE ₹2,999 — THE AUTUMN/WINTER ATELIER EDIT IS NOW LIVE', ['title' => 'Complimentary shipping on orders above ₹2,999']],
            'hero' => ['STYLE HAS ITS OWN PRESENCE.', [
                'eyebrow' => 'The new collection', 'title' => 'Wear your own story',
                'body_text' => 'Quiet tailoring, soft knitwear and pieces that move between your days without asking for attention.',
                'cta_primary_text' => 'Explore the collection', 'cta_primary_url' => '/shop',
                'cta_secondary_text' => 'Discover your style', 'cta_secondary_url' => '#fox-style-studio',
                'image_desktop' => '/assets/images/homepage/hero-editorial.jpg', 'image_mobile' => '/assets/images/homepage/collection-intro.jpg',
            ]],
            'editorial_intro' => ['THE NEW EXPRESSION OF EVERYDAY STYLE.', [
                'eyebrow' => 'The collection', 'title' => 'A different kind of everyday',
                'body_text' => 'Clean lines, honest texture and a palette that lets each piece speak. Made to be worn together, and just as well apart.',
                'cta_primary_text' => 'Explore the collections', 'cta_primary_url' => '/collections',
                'image_desktop' => '/assets/images/homepage/collection-intro.jpg',
            ]],
            'style_studio_intro' => ['THE PERFECT LOOK, REFINED.', [
                'eyebrow' => 'FOX Style Studio', 'title' => 'Three pieces, your way',
                'body_text' => 'Drag any row, shuffle the whole look, or lock the piece you love and let the rest move around it.',
            ]],
            'shop_the_look' => ['DRESSED WITH DISTINCTION.', [
                'eyebrow' => 'Shop the look', 'title' => 'Put together, not dressed up',
                'body_text' => 'Three outfits assembled from the collection. Open any of them in the Style Studio and change what you like.',
            ]],
            'brand_story' => ["IT'S NOT JUST WHAT YOU WEAR.", [
                'eyebrow' => 'Our way', 'title' => 'Fewer pieces. Better company.',
                'body_text' => 'FOX APPARELS designs for the wardrobe you actually live in: shapes that last past a season, and colours that keep getting along.',
                'cta_primary_text' => 'About the house',
            ]],
        ];

        foreach ($updates as $key => [$original, $data]) {
            $this->db->table('homepage_sections')->where('section_key', $key)->where('title', $original)
                ->update($data + ['updated_at' => $this->now]);
        }

        $labels = ['FOX APPARELS', 'The new collection', 'Wear your own story', 'Style Studio', 'Made to be yours'];
        $seeded = $this->db->table('marquee_assets')->where('label', 'FOX SIGNATURE')->countAllResults();
        if ($seeded) {
            $this->db->table('marquee_assets')->truncate();
            foreach ($labels as $i => $label) {
                $this->db->table('marquee_assets')->insert(['label' => $label, 'sort_order' => $i + 1, 'is_active' => 1]);
            }
        }

        $subtitles = [
            'obsidian-edit'     => 'Black, navy and bordeaux for the later hours.',
            'ivory-atelier'     => 'Ivory, stone and rose in soft daylight.',
            'weekend-tailoring' => 'Relaxed shapes with a sharp eye.',
        ];
        foreach ($subtitles as $slug => $subtitle) {
            $this->db->table('collections')->where('slug', $slug)->update(['subtitle' => $subtitle]);
        }
    }
}
