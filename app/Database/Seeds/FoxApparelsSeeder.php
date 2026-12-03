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

        // 14. Photographic catalogue, studio themes and curated looks
        $this->call(StockCatalogueSeeder::class);
    }
}
