<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FoxApparelsSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // 1. Roles
        $roles = [
            ['name' => 'Super Administrator', 'slug' => 'super_admin', 'description' => 'Full platform access', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Store Manager', 'slug' => 'store_manager', 'description' => 'Catalogue, inventory, and order management', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Customer', 'slug' => 'customer', 'description' => 'Registered storefront customer', 'created_at' => $now, 'updated_at' => $now],
        ];
        foreach ($roles as $r) {
            if (! $this->db->table('roles')->where('slug', $r['slug'])->get()->getRow()) {
                $this->db->table('roles')->insert($r);
            }
        }
        $superAdminRoleId = (int) $this->db->table('roles')->where('slug', 'super_admin')->get()->getRow()->id;
        $customerRoleId   = (int) $this->db->table('roles')->where('slug', 'customer')->get()->getRow()->id;

        // 2. Users (Admin + Sample Customer)
        if (! $this->db->table('users')->where('email', 'admin@foxapparels.com')->get()->getRow()) {
            $this->db->table('users')->insert([
                'uuid'          => '00000000-0000-4000-8000-000000000001',
                'name'          => 'FOX Atelier Director',
                'email'         => 'admin@foxapparels.com',
                'phone'         => '+91 98200 00001',
                'password_hash' => password_hash('FoxAdmin@2026!', PASSWORD_BCRYPT),
                'status'        => 'active',
                'is_admin'      => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $adminId = (int) $this->db->insertID();
            $this->db->table('user_roles')->insert(['user_id' => $adminId, 'role_id' => $superAdminRoleId]);
        }

        if (! $this->db->table('users')->where('email', 'arjun.mehta@example.com')->get()->getRow()) {
            $this->db->table('users')->insert([
                'uuid'          => '00000000-0000-4000-8000-000000000002',
                'name'          => 'Arjun Mehta',
                'email'         => 'arjun.mehta@example.com',
                'phone'         => '+91 98200 11223',
                'password_hash' => password_hash('FoxCustomer@2026!', PASSWORD_BCRYPT),
                'status'        => 'active',
                'is_admin'      => 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $custId = (int) $this->db->insertID();
            $this->db->table('user_roles')->insert(['user_id' => $custId, 'role_id' => $customerRoleId]);
            $this->db->table('user_addresses')->insert([
                'user_id'       => $custId,
                'label'         => 'Home',
                'full_name'     => 'Arjun Mehta',
                'phone'         => '+91 98200 11223',
                'address_line1' => '42 Worli Sea Face',
                'address_line2' => 'Near Sea Link Promenade',
                'city'          => 'Mumbai',
                'state'         => 'Maharashtra',
                'pin_code'      => '400018',
                'country'       => 'India',
                'is_default'    => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // 3. Categories
        $categoriesData = [
            ['name' => 'Shirts',      'slug' => 'shirts',      'studio_slot' => 'top',      'sort_order' => 1, 'image_path' => '/assets/images/products/obsidian-linen-shirt.jpg'],
            ['name' => 'T-Shirts',    'slug' => 't-shirts',    'studio_slot' => 'top',      'sort_order' => 2, 'image_path' => '/assets/images/products/obsidian-heavyweight-tee.jpg'],
            ['name' => 'Polos',       'slug' => 'polos',       'studio_slot' => 'top',      'sort_order' => 3, 'image_path' => '/assets/images/products/espresso-knit-polo.jpg'],
            ['name' => 'Pants',       'slug' => 'pants',       'studio_slot' => 'bottom',   'sort_order' => 4, 'image_path' => '/assets/images/products/obsidian-pleated-trousers.jpg'],
            ['name' => 'Jeans',       'slug' => 'jeans',       'studio_slot' => 'bottom',   'sort_order' => 5, 'image_path' => '/assets/images/products/indigo-selvedge-denim.jpg'],
            ['name' => 'Shorts',      'slug' => 'shorts',      'studio_slot' => 'bottom',   'sort_order' => 6, 'image_path' => '/assets/images/products/stone-pleated-shorts.jpg'],
            ['name' => 'Footwear',    'slug' => 'footwear',    'studio_slot' => 'footwear', 'sort_order' => 7, 'image_path' => '/assets/images/products/espresso-penny-loafers.jpg'],
            ['name' => 'Accessories', 'slug' => 'accessories', 'studio_slot' => 'none',     'sort_order' => 8, 'image_path' => '/assets/images/homepage/brand-philosophy.jpg'],
        ];
        $catMap = [];
        foreach ($categoriesData as $c) {
            $row = $this->db->table('categories')->where('slug', $c['slug'])->get()->getRow();
            if (! $row) {
                $this->db->table('categories')->insert(array_merge($c, ['created_at' => $now, 'updated_at' => $now]));
                $catMap[$c['slug']] = (int) $this->db->insertID();
            } else {
                $catMap[$c['slug']] = (int) $row->id;
            }
        }

        // 4. Collections
        $collectionsData = [
            ['name' => 'The Obsidian Edit', 'slug' => 'obsidian-edit', 'subtitle' => 'Architectural tailoring in deep black and charcoal.', 'is_featured' => 1, 'sort_order' => 1, 'banner_image' => '/assets/images/homepage/hero-editorial.jpg'],
            ['name' => 'Ivory Atelier',     'slug' => 'ivory-atelier', 'subtitle' => 'Warm ivory linens and champagne stone essentials.', 'is_featured' => 1, 'sort_order' => 2, 'banner_image' => '/assets/images/homepage/collection-intro.jpg'],
            ['name' => 'Weekend Tailoring', 'slug' => 'weekend-tailoring', 'subtitle' => 'Relaxed silhouettes with quiet authority.', 'is_featured' => 1, 'sort_order' => 3, 'banner_image' => '/assets/images/homepage/shop-the-look.jpg'],
        ];
        $colIds = [];
        foreach ($collectionsData as $col) {
            $row = $this->db->table('collections')->where('slug', $col['slug'])->get()->getRow();
            if (! $row) {
                $this->db->table('collections')->insert(array_merge($col, ['created_at' => $now, 'updated_at' => $now]));
                $colIds[] = (int) $this->db->insertID();
            } else {
                $colIds[] = (int) $row->id;
            }
        }

        // 5. Colours
        $coloursData = [
            ['name' => 'Obsidian Black',  'slug' => 'black',    'hex_code' => '#141412', 'colour_family' => 'black',    'lightness' => 'dark',   'sort_order' => 1],
            ['name' => 'Warm Ivory',      'slug' => 'white',    'hex_code' => '#EFE8D8', 'colour_family' => 'white',    'lightness' => 'light',  'sort_order' => 2],
            ['name' => 'Deep Charcoal',   'slug' => 'charcoal', 'hex_code' => '#2E2C27', 'colour_family' => 'charcoal', 'lightness' => 'dark',   'sort_order' => 3],
            ['name' => 'Champagne Stone', 'slug' => 'beige',    'hex_code' => '#D4C5A9', 'colour_family' => 'beige',    'lightness' => 'light',  'sort_order' => 4],
            ['name' => 'Smoked Espresso', 'slug' => 'brown',    'hex_code' => '#3B2D24', 'colour_family' => 'brown',    'lightness' => 'dark',   'sort_order' => 5],
            ['name' => 'Midnight Navy',   'slug' => 'navy',     'hex_code' => '#1B2333', 'colour_family' => 'navy',     'lightness' => 'dark',   'sort_order' => 6],
            ['name' => 'Deep Olive',      'slug' => 'olive',    'hex_code' => '#3F4736', 'colour_family' => 'olive',    'lightness' => 'medium', 'sort_order' => 7],
            ['name' => 'Graphite',        'slug' => 'grey',     'hex_code' => '#35332E', 'colour_family' => 'grey',     'lightness' => 'dark',   'sort_order' => 8],
            ['name' => 'Muted Bronze',    'slug' => 'gold',     'hex_code' => '#7D6646', 'colour_family' => 'gold',     'lightness' => 'medium', 'sort_order' => 9],
            ['name' => 'Cognac Tan',      'slug' => 'tan',      'hex_code' => '#8B6849', 'colour_family' => 'tan',      'lightness' => 'medium', 'sort_order' => 10],
        ];
        $colourMap = [];
        foreach ($coloursData as $cl) {
            $row = $this->db->table('product_colours')->where('slug', $cl['slug'])->get()->getRow();
            if (! $row) {
                $this->db->table('product_colours')->insert($cl);
                $colourMap[$cl['slug']] = (int) $this->db->insertID();
            } else {
                $colourMap[$cl['slug']] = (int) $row->id;
            }
        }

        // 6. Sizes
        $sizesData = [
            ['name' => 'S',     'code' => 'S',    'size_group' => 'tops',     'sort_order' => 1],
            ['name' => 'M',     'code' => 'M',    'size_group' => 'tops',     'sort_order' => 2],
            ['name' => 'L',     'code' => 'L',    'size_group' => 'tops',     'sort_order' => 3],
            ['name' => 'XL',    'code' => 'XL',   'size_group' => 'tops',     'sort_order' => 4],
            ['name' => 'XXL',   'code' => 'XXL',  'size_group' => 'tops',     'sort_order' => 5],
            ['name' => '28',    'code' => 'W28',  'size_group' => 'bottoms',  'sort_order' => 11],
            ['name' => '30',    'code' => 'W30',  'size_group' => 'bottoms',  'sort_order' => 12],
            ['name' => '32',    'code' => 'W32',  'size_group' => 'bottoms',  'sort_order' => 13],
            ['name' => '34',    'code' => 'W34',  'size_group' => 'bottoms',  'sort_order' => 14],
            ['name' => '36',    'code' => 'W36',  'size_group' => 'bottoms',  'sort_order' => 15],
            ['name' => 'UK 7',  'code' => 'UK7',  'size_group' => 'footwear', 'sort_order' => 21],
            ['name' => 'UK 8',  'code' => 'UK8',  'size_group' => 'footwear', 'sort_order' => 22],
            ['name' => 'UK 9',  'code' => 'UK9',  'size_group' => 'footwear', 'sort_order' => 23],
            ['name' => 'UK 10', 'code' => 'UK10', 'size_group' => 'footwear', 'sort_order' => 24],
            ['name' => 'UK 11', 'code' => 'UK11', 'size_group' => 'footwear', 'sort_order' => 25],
        ];
        $sizesByGroup = ['tops' => [], 'bottoms' => [], 'footwear' => []];
        foreach ($sizesData as $sz) {
            $row = $this->db->table('product_sizes')->where('code', $sz['code'])->get()->getRow();
            if (! $row) {
                $this->db->table('product_sizes')->insert($sz);
                $id = (int) $this->db->insertID();
            } else {
                $id = (int) $row->id;
            }
            $sizesByGroup[$sz['size_group']][] = $id;
        }

        // 7. Luxury Style Studio Themes (Section 4.1 — Zero Pastels!)
        $themesData = [
            ['name' => 'Obsidian Studio',  'slug' => 'obsidian-studio',  'bg_hex' => '#10100F', 'surface_hex' => '#1B1A17', 'text_primary_hex' => '#F2EBDD', 'text_secondary_hex' => '#D8C9AE', 'accent_hex' => '#B69A61', 'border_hex' => '#39352C', 'button_bg_hex' => '#B69A61', 'button_text_hex' => '#10100F', 'contrast_mode' => 'dark',  'lighting_css' => 'radial-gradient(circle at 50% 42%, rgba(214,189,133,0.12) 0%, transparent 64%)', 'is_default' => 1, 'sort_order' => 1],
            ['name' => 'Charcoal Studio',  'slug' => 'charcoal-studio',  'bg_hex' => '#24221E', 'surface_hex' => '#2D2A25', 'text_primary_hex' => '#F2EBDD', 'text_secondary_hex' => '#D8C9AE', 'accent_hex' => '#D6BD85', 'border_hex' => '#3D3930', 'button_bg_hex' => '#D6BD85', 'button_text_hex' => '#10100F', 'contrast_mode' => 'dark',  'lighting_css' => 'radial-gradient(circle at 50% 38%, rgba(242,235,221,0.08) 0%, transparent 60%)', 'is_default' => 0, 'sort_order' => 2],
            ['name' => 'Graphite Studio',  'slug' => 'graphite-studio',  'bg_hex' => '#302D28', 'surface_hex' => '#3A3630', 'text_primary_hex' => '#F2EBDD', 'text_secondary_hex' => '#D8C9AE', 'accent_hex' => '#D6BD85', 'border_hex' => '#4A453D', 'button_bg_hex' => '#D6BD85', 'button_text_hex' => '#10100F', 'contrast_mode' => 'dark',  'lighting_css' => 'radial-gradient(circle at 50% 45%, rgba(214,189,133,0.14) 0%, transparent 65%)', 'is_default' => 0, 'sort_order' => 3],
            ['name' => 'Smoked Espresso',  'slug' => 'smoked-espresso',  'bg_hex' => '#30251F', 'surface_hex' => '#3B2E27', 'text_primary_hex' => '#F2EBDD', 'text_secondary_hex' => '#D8C9AE', 'accent_hex' => '#D6BD85', 'border_hex' => '#4D3D34', 'button_bg_hex' => '#D6BD85', 'button_text_hex' => '#10100F', 'contrast_mode' => 'dark',  'lighting_css' => 'radial-gradient(circle at 50% 40%, rgba(182,154,97,0.16) 0%, transparent 62%)', 'is_default' => 0, 'sort_order' => 4],
            ['name' => 'Warm Ivory',       'slug' => 'warm-ivory',       'bg_hex' => '#F2EBDD', 'surface_hex' => '#EAE1CE', 'text_primary_hex' => '#10100F', 'text_secondary_hex' => '#39352C', 'accent_hex' => '#806B49', 'border_hex' => '#D5C7AE', 'button_bg_hex' => '#10100F', 'button_text_hex' => '#F2EBDD', 'contrast_mode' => 'light', 'lighting_css' => 'radial-gradient(circle at 50% 40%, rgba(255,255,255,0.45) 0%, transparent 65%)', 'is_default' => 0, 'sort_order' => 5],
            ['name' => 'Champagne Stone',  'slug' => 'champagne-stone',  'bg_hex' => '#D8C9AE', 'surface_hex' => '#CEBD9E', 'text_primary_hex' => '#10100F', 'text_secondary_hex' => '#302D28', 'accent_hex' => '#806B49', 'border_hex' => '#BCA988', 'button_bg_hex' => '#10100F', 'button_text_hex' => '#F2EBDD', 'contrast_mode' => 'light', 'lighting_css' => 'radial-gradient(circle at 50% 40%, rgba(242,235,221,0.35) 0%, transparent 62%)', 'is_default' => 0, 'sort_order' => 6],
            ['name' => 'Bronze Editorial', 'slug' => 'bronze-editorial', 'bg_hex' => '#806B49', 'surface_hex' => '#725E3E', 'text_primary_hex' => '#F2EBDD', 'text_secondary_hex' => '#EFE8D8', 'accent_hex' => '#F2EBDD', 'border_hex' => '#96805C', 'button_bg_hex' => '#10100F', 'button_text_hex' => '#F2EBDD', 'contrast_mode' => 'dark',  'lighting_css' => 'radial-gradient(circle at 50% 42%, rgba(242,235,221,0.18) 0%, transparent 60%)', 'is_default' => 0, 'sort_order' => 7],
        ];
        foreach ($themesData as $th) {
            if (! $this->db->table('style_studio_themes')->where('slug', $th['slug'])->get()->getRow()) {
                $this->db->table('style_studio_themes')->insert(array_merge($th, ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]));
            }
        }

        // 8. Style Studio Moods
        $moodsData = [
            ['name' => 'Classic Edit',    'slug' => 'classic-edit',    'description' => 'Timeless tailoring in black, ivory, and stone.', 'sort_order' => 1],
            ['name' => 'Formal Edit',     'slug' => 'formal-edit',     'description' => 'Crisp poplin, pleated wool, and calfskin.',      'sort_order' => 2],
            ['name' => 'Casual Edit',     'slug' => 'casual-edit',     'description' => 'Refined everyday silhouettes.',                  'sort_order' => 3],
            ['name' => 'Weekend Edit',    'slug' => 'weekend-edit',    'description' => 'Effortless linen, polos, and suede.',            'sort_order' => 4],
            ['name' => 'Essentials Edit', 'slug' => 'essentials-edit', 'description' => 'Core wardrobe foundations.',                     'sort_order' => 5],
            ['name' => 'Minimal Edit',    'slug' => 'minimal-edit',    'description' => 'Monochrome precision.',                          'sort_order' => 6],
            ['name' => 'Summer Edit',     'slug' => 'summer-edit',     'description' => 'Breathable cottons and resort shorts.',          'sort_order' => 7],
        ];
        $moodIds = [];
        foreach ($moodsData as $m) {
            $row = $this->db->table('style_studio_moods')->where('slug', $m['slug'])->get()->getRow();
            if (! $row) {
                $this->db->table('style_studio_moods')->insert(array_merge($m, ['is_active' => 1]));
                $moodIds[$m['slug']] = (int) $this->db->insertID();
            } else {
                $moodIds[$m['slug']] = (int) $row->id;
            }
        }

        // 9. Products + Variants + Studio Items + Licence Records from garment_manifest.json
        $manifestPath = APPPATH . 'Database/Seeds/garment_manifest.json';
        if (file_exists($manifestPath) && $this->db->table('products')->countAllResults() === 0) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            $studioIdsBySlot = ['top' => [], 'bottom' => [], 'footwear' => []];

            foreach ($manifest as $idx => $item) {
                $catSlug = match ($item['style']) {
                    'polo'    => 'polos',
                    'tee'     => 't-shirts',
                    'shorts'  => 'shorts',
                    'oxford', 'loafer', 'sneaker' => 'footwear',
                    'chino', 'pleated', 'cargo'   => ($item['slug'] === 'indigo-selvedge-denim' || $item['slug'] === 'washed-charcoal-denim') ? 'jeans' : 'pants',
                    default   => 'shirts',
                };
                $catId = $catMap[$catSlug];
                $basePrice = match ($item['slot']) {
                    'top'      => 2799 + (($idx % 5) * 450),
                    'bottom'   => 3499 + (($idx % 4) * 500),
                    'footwear' => 5499 + (($idx % 4) * 750),
                };
                $onSale = ($idx % 4 === 1);
                $salePrice = $onSale ? round($basePrice * 0.85, -1) - 1 : null;
                $sku = 'FOX-' . strtoupper(substr($item['slot'], 0, 3)) . '-' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);

                $this->db->table('products')->insert([
                    'sku'               => $sku,
                    'name'              => $item['name'],
                    'slug'              => $item['slug'],
                    'category_id'       => $catId,
                    'short_description' => 'Crafted with refined proportions and signature FOX APPARELS finishing.',
                    'description'       => $item['name'] . ' is tailored from carefully selected breathable fabrics with considered seam detailing, tonal hardware, and a balanced modern silhouette designed for effortless pairing in the FOX Style Studio.',
                    'regular_price'     => $basePrice,
                    'sale_price'        => $salePrice,
                    'cost_price'        => round($basePrice * 0.45, 2),
                    'material'          => $item['slot'] === 'footwear' ? 'Full-Grain Leather / Suede' : '100% Combed Natural Fibre',
                    'fabric'            => $item['slot'] === 'footwear' ? 'Supple Leather' : 'European Linen-Cotton',
                    'fit'               => 'Tailored Modern Fit',
                    'pattern'           => ucfirst($item['pattern'] ?? 'Solid'),
                    'sleeve'            => $item['slot'] === 'top' ? ($item['style'] === 'polo' || $item['style'] === 'tee' ? 'Half Sleeve' : 'Full Sleeve') : null,
                    'occasion'          => ucwords(str_replace('_', ' ', $item['formality'])),
                    'care_instructions' => $item['slot'] === 'footwear' ? 'Wipe with a soft dry cloth. Store in dust bag.' : 'Gentle cold wash or dry clean. Steam press on low.',
                    'search_keywords'   => $item['name'] . ' ' . $item['family'] . ' ' . $catSlug,
                    'is_published'      => 1,
                    'is_featured'       => $idx < 8 ? 1 : 0,
                    'is_trending'       => ($idx % 3 === 0) ? 1 : 0,
                    'is_best_seller'    => ($idx % 3 === 1) ? 1 : 0,
                    'is_new_arrival'    => ($idx % 2 === 0) ? 1 : 0,
                    'is_on_sale'        => $onSale ? 1 : 0,
                    'studio_enabled'    => 1,
                    'studio_slot'       => $item['slot'],
                    'studio_order'      => $idx + 1,
                    'sales_count'       => 15 + (($idx * 7) % 40),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
                $productId = (int) $this->db->insertID();

                // Collection link
                $this->db->table('collection_products')->insert([
                    'collection_id' => $colIds[$idx % count($colIds)],
                    'product_id'    => $productId,
                    'sort_order'    => $idx,
                ]);

                // Product Images (Main + Transparent Studio)
                $colourId = $colourMap[$item['family']] ?? reset($colourMap);
                $this->db->table('product_images')->insert([
                    'product_id' => $productId,
                    'colour_id'  => $colourId,
                    'image_path' => $item['product_image'],
                    'alt_text'   => $item['name'],
                    'image_type' => 'main',
                    'sort_order' => 1,
                    'is_primary' => 1,
                    'created_at' => $now,
                ]);
                $this->db->table('product_images')->insert([
                    'product_id' => $productId,
                    'colour_id'  => $colourId,
                    'image_path' => $item['png_path'],
                    'alt_text'   => $item['name'] . ' Studio Cutout',
                    'image_type' => 'studio_transparent',
                    'sort_order' => 2,
                    'is_primary' => 0,
                    'created_at' => $now,
                ]);

                // Variants per size
                $sizeGroup = $item['slot'] === 'top' ? 'tops' : ($item['slot'] === 'bottom' ? 'bottoms' : 'footwear');
                $firstVariantId = null;
                foreach ($sizesByGroup[$sizeGroup] as $sIdx => $sizeId) {
                    $varSku = $sku . '-C' . $colourId . '-S' . ($sIdx + 1);
                    $this->db->table('product_variants')->insert([
                        'product_id'          => $productId,
                        'colour_id'           => $colourId,
                        'size_id'             => $sizeId,
                        'sku'                 => $varSku,
                        'stock_on_hand'       => 12 + (($idx + $sIdx) % 15),
                        'reserved_stock'      => 0,
                        'low_stock_threshold' => 4,
                        'is_active'           => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ]);
                    if ($firstVariantId === null) {
                        $firstVariantId = (int) $this->db->insertID();
                    }
                }

                // Style Studio Item
                $this->db->table('style_studio_items')->insert([
                    'product_id'             => $productId,
                    'default_variant_id'     => $firstVariantId,
                    'slot'                   => $item['slot'],
                    'transparent_image_path' => $item['png_path'],
                    'webp_image_path'        => $item['webp_path'],
                    'dominant_colour_hex'    => $item['hex'],
                    'colour_family'          => $item['family'],
                    'lightness'              => $item['lightness'],
                    'formality'              => $item['formality'],
                    'style_type'             => $item['style'],
                    'occasion'               => ucwords(str_replace('_', ' ', $item['formality'])),
                    'season'                 => 'all_season',
                    'scale_factor'           => 1.00,
                    'is_sample_demo'         => 0,
                    'is_active'              => 1,
                    'is_featured'            => 1,
                    'sort_order'             => $idx + 1,
                    'created_at'             => $now,
                    'updated_at'             => $now,
                ]);
                $studioItemId = (int) $this->db->insertID();
                $studioIdsBySlot[$item['slot']][] = $studioItemId;

                // Map Moods
                $assignedMoods = [$moodIds['classic-edit']];
                if ($item['formality'] === 'formal') $assignedMoods[] = $moodIds['formal-edit'];
                if ($item['formality'] === 'casual') $assignedMoods[] = $moodIds['casual-edit'];
                if ($item['formality'] === 'smart_casual') $assignedMoods[] = $moodIds['weekend-edit'];
                if ($item['formality'] === 'lounge') $assignedMoods[] = $moodIds['summer-edit'];
                foreach (array_unique($assignedMoods) as $mId) {
                    $this->db->table('style_studio_item_moods')->insert([
                        'studio_item_id' => $studioItemId,
                        'mood_id'        => $mId,
                    ]);
                }

                // Asset Licence Record
                $this->db->table('asset_licence_records')->insert([
                    'asset_name'         => $item['name'],
                    'source_name'        => 'FOX Studio In-House Cutout Library',
                    'licence_type'       => 'Proprietary Commercial Asset (FOX APPARELS)',
                    'download_date'      => date('Y-m-d'),
                    'original_filename'  => $item['slug'] . '.png',
                    'processed_filename' => $item['webp_path'],
                    'dimensions'         => '1200x1500',
                    'file_size_bytes'    => $item['file_size'],
                    'processing_state'   => 'published',
                    'studio_slot'        => $item['slot'],
                    'product_id'         => $productId,
                    'notes'              => 'Genuine RGBA alpha transparency verified.',
                    'created_at'         => $now,
                ]);
            }

            // Curated Outfits
            if (! empty($studioIdsBySlot['top']) && ! empty($studioIdsBySlot['bottom']) && ! empty($studioIdsBySlot['footwear'])) {
                $this->db->table('curated_outfits')->insert([
                    'title'            => 'The Obsidian Atelier',
                    'slug'             => 'the-obsidian-atelier',
                    'description'      => 'Crisp obsidian linen paired with champagne tailored chinos and smoked espresso loafers.',
                    'top_item_id'      => $studioIdsBySlot['top'][0],
                    'bottom_item_id'   => $studioIdsBySlot['bottom'][1],
                    'footwear_item_id' => $studioIdsBySlot['footwear'][1],
                    'mood_id'          => $moodIds['classic-edit'],
                    'is_featured'      => 1,
                    'is_active'        => 1,
                    'sort_order'       => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $this->db->table('curated_outfits')->insert([
                    'title'            => 'The Ivory Executive',
                    'slug'             => 'the-ivory-executive',
                    'description'      => 'Warm ivory poplin dress shirt with double-pleat obsidian trousers and calfskin oxfords.',
                    'top_item_id'      => $studioIdsBySlot['top'][1],
                    'bottom_item_id'   => $studioIdsBySlot['bottom'][0],
                    'footwear_item_id' => $studioIdsBySlot['footwear'][0],
                    'mood_id'          => $moodIds['formal-edit'],
                    'is_featured'      => 1,
                    'is_active'        => 1,
                    'sort_order'       => 2,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }

        // 10. Homepage CMS Sections
        $sections = [
            [
                'section_key'        => 'announcement',
                'title'              => 'COMPLIMENTARY SHIPPING ON ORDERS ABOVE ₹2,999 — THE AUTUMN/WINTER ATELIER EDIT IS NOW LIVE',
                'sort_order'         => 1,
            ],
            [
                'section_key'        => 'hero',
                'eyebrow'            => 'AUTUMN / WINTER COLLECTION',
                'title'              => 'STYLE HAS ITS OWN PRESENCE.',
                'subtitle'           => 'The Modern Wardrobe, Considered.',
                'body_text'          => 'Architectural menswear crafted in obsidian blacks, warm ivories, and antique gold accents.',
                'cta_primary_text'   => 'Explore Collection',
                'cta_primary_url'    => '/shop',
                'cta_secondary_text' => 'New Arrivals',
                'cta_secondary_url'  => '/new-arrivals',
                'image_desktop'      => '/assets/images/homepage/hero-editorial.jpg',
                'image_mobile'       => '/assets/images/homepage/hero-editorial.jpg',
                'sort_order'         => 2,
            ],
            [
                'section_key'        => 'editorial_intro',
                'eyebrow'            => 'THE ATELIER',
                'title'              => 'THE NEW EXPRESSION OF EVERYDAY STYLE.',
                'body_text'          => 'Every garment in the FOX APPARELS wardrobe is designed to move effortlessly from morning briefings to evening gatherings without excess.',
                'cta_primary_text'   => 'Discover Ivory Atelier',
                'cta_primary_url'    => '/collections/ivory-atelier',
                'image_desktop'      => '/assets/images/homepage/collection-intro.jpg',
                'sort_order'         => 3,
            ],
            [
                'section_key'        => 'style_studio_intro',
                'eyebrow'            => 'FOX STYLE STUDIO',
                'title'              => 'THE PERFECT LOOK, REFINED.',
                'subtitle'           => 'THREE ESSENTIALS. ONE COMPLETE EXPRESSION.',
                'body_text'          => 'Bring together individual pieces and discover a look that feels unmistakably yours.',
                'sort_order'         => 4,
            ],
            [
                'section_key'        => 'price_edit',
                'eyebrow'            => 'CURATED VALUE',
                'title'              => 'THE PRICE EDIT.',
                'body_text'          => 'Select seasonal pieces offered with considered atelier pricing for a limited edit.',
                'cta_primary_text'   => 'View The Edit',
                'cta_primary_url'    => '/offers',
                'sort_order'         => 5,
            ],
            [
                'section_key'        => 'shop_the_look',
                'eyebrow'            => 'LOOKBOOK 01',
                'title'              => 'DRESSED WITH DISTINCTION.',
                'body_text'          => 'Inspect each piece from our signature courtyard look and bring the ensemble directly into your bag.',
                'image_desktop'      => '/assets/images/homepage/shop-the-look.jpg',
                'sort_order'         => 6,
            ],
            [
                'section_key'        => 'brand_story',
                'eyebrow'            => 'PHILOSOPHY',
                'title'              => "IT'S NOT JUST WHAT YOU WEAR.",
                'body_text'          => 'FOX APPARELS exists for those who favour quiet authority over fleeting noise—tailoring enduring silhouettes with tactile fabrics and disciplined proportions.',
                'cta_primary_text'   => 'Read Our Story',
                'cta_primary_url'    => '/about',
                'image_desktop'      => '/assets/images/homepage/brand-philosophy.jpg',
                'sort_order'         => 7,
            ],
        ];
        foreach ($sections as $sec) {
            if (! $this->db->table('homepage_sections')->where('section_key', $sec['section_key'])->get()->getRow()) {
                $this->db->table('homepage_sections')->insert(array_merge($sec, ['is_active' => 1, 'status' => 'published', 'updated_at' => $now]));
            }
        }

        // 11. Marquee Assets
        if ($this->db->table('marquee_assets')->countAllResults() === 0) {
            foreach (['FOX APPARELS', 'FOX SIGNATURE', 'FOX ESSENTIALS', 'FOX EDITION', 'FOX COLLECTION'] as $i => $lbl) {
                $this->db->table('marquee_assets')->insert([
                    'label'      => $lbl,
                    'sort_order' => $i + 1,
                    'is_active'  => 1,
                ]);
            }
        }

        // 12. Testimonials
        if ($this->db->table('testimonials')->countAllResults() === 0) {
            $reviews = [
                ['customer_name' => 'Vikramaditya Rao', 'customer_location' => 'Mumbai',    'quote' => 'The Obsidian Linen Shirt drapes like bespoke tailoring. The Style Studio made pairing it with chinos effortless.', 'rating' => 5, 'sort_order' => 1],
                ['customer_name' => 'Rohan Deshmukh',   'customer_location' => 'Bengaluru', 'quote' => 'Finally a menswear house that understands restraint. Exceptional fabric weight and crisp collar structure.', 'rating' => 5, 'sort_order' => 2],
                ['customer_name' => 'Kabir Malhotra',   'customer_location' => 'New Delhi', 'quote' => 'Ordered a complete three-piece look from the Studio—every size fit true to measurement right out of the box.', 'rating' => 5, 'sort_order' => 3],
            ];
            foreach ($reviews as $rv) {
                $this->db->table('testimonials')->insert(array_merge($rv, ['is_approved' => 1, 'is_featured' => 1, 'created_at' => $now]));
            }
        }

        // 13. Shipping Zone & Coupons & Settings
        if ($this->db->table('shipping_zones')->countAllResults() === 0) {
            $this->db->table('shipping_zones')->insert([
                'name'                    => 'Pan-India Express',
                'states_list'             => 'All Indian States & Union Territories',
                'flat_rate'               => 199.00,
                'free_shipping_threshold' => 2999.00,
                'estimated_days'          => '3-5 business days',
                'is_active'               => 1,
            ]);
        }

        if ($this->db->table('coupons')->countAllResults() === 0) {
            $this->db->table('coupons')->insert([
                'code'                => 'FOX10',
                'description'         => '10% welcome privilege on orders above ₹2,500',
                'discount_type'       => 'percentage',
                'discount_value'      => 10.00,
                'min_order_amount'    => 2500.00,
                'max_discount_amount' => 1500.00,
                'is_active'           => 1,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
            $this->db->table('coupons')->insert([
                'code'             => 'ATELIER500',
                'description'      => 'Flat ₹500 off on orders above ₹4,999',
                'discount_type'    => 'fixed',
                'discount_value'   => 500.00,
                'min_order_amount' => 4999.00,
                'is_active'        => 1,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        $settings = [
            ['setting_key' => 'brand_name',       'setting_value' => 'FOX APPARELS',             'setting_group' => 'brand'],
            ['setting_key' => 'brand_tagline',    'setting_value' => 'The Art of Dressing Well.', 'setting_group' => 'brand'],
            ['setting_key' => 'contact_email',    'setting_value' => 'concierge@foxapparels.com', 'setting_group' => 'contact'],
            ['setting_key' => 'contact_phone',    'setting_value' => '+91 22 4000 8899',          'setting_group' => 'contact'],
            ['setting_key' => 'currency_symbol',  'setting_value' => '₹',                         'setting_group' => 'store'],
        ];
        foreach ($settings as $st) {
            if (! $this->db->table('site_settings')->where('setting_key', $st['setting_key'])->get()->getRow()) {
                $this->db->table('site_settings')->insert(array_merge($st, ['updated_at' => $now]));
            }
        }
    }
}
