<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceCmsAndEspressoTheme extends Migration
{
    public function up(): void
    {
        // 1. Add image_alt and image_position to homepage_sections if missing
        $fields = [];
        if (! $this->db->fieldExists('image_alt', 'homepage_sections')) {
            $fields['image_alt'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'image_mobile'];
        }
        if (! $this->db->fieldExists('image_position', 'homepage_sections')) {
            $fields['image_position'] = ['type' => 'VARCHAR', 'constraint' => 40, 'default' => '50% 25%', 'after' => 'image_alt'];
        }
        if ($fields !== []) {
            $this->forge->addColumn('homepage_sections', $fields);
        }

        $now = date('Y-m-d H:i:s');

        // 2. Update homepage hero default image if still on legacy hero-editorial.jpg
        $this->db->table('homepage_sections')
            ->where('section_key', 'hero')
            ->where('image_desktop', '/assets/images/homepage/hero-editorial.jpg')
            ->update([
                'image_desktop'  => '/assets/images/homepage/campaign-hero.jpg',
                'image_mobile'   => '/assets/images/homepage/collection-intro.jpg',
                'image_alt'      => 'FOX APPARELS seasonal luxury fashion campaign',
                'image_position' => '50% 25%',
                'updated_at'     => $now,
            ]);

        // 3. Seed new_arrivals_hero CMS section if not present
        $hasNewIn = $this->db->table('homepage_sections')->where('section_key', 'new_arrivals_hero')->countAllResults();
        if (! $hasNewIn) {
            $this->db->table('homepage_sections')->insert([
                'section_key'      => 'new_arrivals_hero',
                'eyebrow'          => 'THE NEW SEASON / FOX EDIT 01',
                'title'            => 'A fresh point of view.',
                'subtitle'         => 'Seasonal Arrivals',
                'body_text'        => 'New pieces. New ways to wear them.',
                'cta_primary_text' => 'Explore the latest',
                'cta_primary_url'  => '#catalogue',
                'image_desktop'    => '/assets/images/homepage/new-arrivals-campaign.jpg',
                'image_mobile'     => '/assets/images/homepage/new-arrivals-campaign.jpg',
                'image_alt'        => 'FOX APPARELS New Season Campaign in warm walnut and travertine gallery',
                'image_position'   => '65% 18%',
                'sort_order'       => 0,
                'is_active'        => 1,
                'status'           => 'published',
                'updated_at'       => $now,
            ]);
        }

        // 4. Seed Espresso Atelier Style Studio theme if not present
        $hasEspresso = $this->db->table('style_studio_themes')->where('slug', 'espresso-atelier')->countAllResults();
        if (! $hasEspresso) {
            $this->db->table('style_studio_themes')->insert([
                'name'               => 'Espresso Atelier',
                'slug'               => 'espresso-atelier',
                'bg_hex'             => '#30221D',
                'surface_hex'        => '#3D2B24',
                'text_primary_hex'   => '#F3ECE4',
                'text_secondary_hex' => '#C7B6A8',
                'accent_hex'         => '#B58A69',
                'border_hex'         => '#664B3D',
                'button_bg_hex'      => '#B58A69',
                'button_text_hex'    => '#241813',
                'contrast_mode'      => 'dark',
                'lighting_css'       => 'radial-gradient(ellipse 80% 70% at 50% 35%, rgba(181,138,105,0.14), transparent 72%)',
                'is_default'         => 0,
                'is_active'          => 1,
                'sort_order'         => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
        }

        // 5. Seed organised Global Settings & Appearance Customisation keys
        $defaults = [
            ['store_name', 'FOX APPARELS', 'general'],
            ['store_tagline', 'Considered tailoring, knitwear and footwear.', 'general'],
            ['contact_email', 'concierge@foxapparels.com', 'general'],
            ['contact_phone', '+91 22 4000 8899', 'general'],
            ['store_address', 'Kala Ghoda, Fort, Mumbai 400001', 'general'],
            ['brand_primary_hex', '#171715', 'appearance'],
            ['brand_secondary_hex', '#30221D', 'appearance'],
            ['brand_accent_hex', '#C3AE7D', 'appearance'],
            ['page_bg_hex', '#F5F2EA', 'appearance'],
            ['header_bg_hex', '#FAF9F5', 'appearance'],
            ['btn_bg_hex', '#171715', 'appearance'],
            ['btn_text_hex', '#F5F2EA', 'appearance'],
            ['border_hex', '#DCDAD1', 'appearance'],
            ['heading_font', 'Cormorant Garamond', 'appearance'],
            ['body_font', 'Manrope', 'appearance'],
            ['button_style', 'sharp', 'appearance'],
            ['card_style', 'editorial', 'appearance'],
            ['header_style', 'floating', 'appearance'],
            ['studio_default_audience', 'all', 'studio'],
            ['storefront_maintenance', '0', 'system'],
        ];

        foreach ($defaults as [$key, $val, $group]) {
            if (! $this->db->table('site_settings')->where('setting_key', $key)->countAllResults()) {
                $this->db->table('site_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'setting_group' => $group,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->db->table('homepage_sections')->where('section_key', 'new_arrivals_hero')->delete();
        $this->db->table('style_studio_themes')->where('slug', 'espresso-atelier')->delete();
    }
}
