<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStyleStudioTables extends Migration
{
    public function up(): void
    {
        // Style Studio Themes
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'               => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'bg_hex'             => ['type' => 'CHAR', 'constraint' => 7],
            'surface_hex'        => ['type' => 'CHAR', 'constraint' => 7],
            'text_primary_hex'   => ['type' => 'CHAR', 'constraint' => 7],
            'text_secondary_hex' => ['type' => 'CHAR', 'constraint' => 7],
            'accent_hex'         => ['type' => 'CHAR', 'constraint' => 7],
            'border_hex'         => ['type' => 'CHAR', 'constraint' => 7],
            'button_bg_hex'      => ['type' => 'CHAR', 'constraint' => 7],
            'button_text_hex'    => ['type' => 'CHAR', 'constraint' => 7],
            'contrast_mode'      => ['type' => 'ENUM', 'constraint' => ['dark', 'light'], 'default' => 'dark'],
            'lighting_css'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_default'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('style_studio_themes', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Style Studio Moods
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('style_studio_moods', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Style Studio Items
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'default_variant_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'slot'                   => ['type' => 'ENUM', 'constraint' => ['top', 'bottom', 'footwear']],
            'transparent_image_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'webp_image_path'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'dominant_colour_hex'    => ['type' => 'CHAR', 'constraint' => 7, 'default' => '#10100F'],
            'colour_family'          => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'black'],
            'lightness'              => ['type' => 'ENUM', 'constraint' => ['dark', 'medium', 'light'], 'default' => 'dark'],
            'formality'              => ['type' => 'ENUM', 'constraint' => ['formal', 'smart_casual', 'casual', 'lounge'], 'default' => 'smart_casual'],
            'style_type'             => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'occasion'               => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'season'                 => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'all_season'],
            'preferred_theme_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'scale_factor'           => ['type' => 'DECIMAL', 'constraint' => '4,2', 'default' => '1.00'],
            'offset_x'               => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'offset_y'               => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_sample_demo'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_featured'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order'             => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['slot', 'is_active']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('default_variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('preferred_theme_id', 'style_studio_themes', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('style_studio_items', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Compatibility Tags
        $this->forge->addField([
            'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('style_studio_compatibility_tags', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Item Tags
        $this->forge->addField([
            'studio_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tag_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addPrimaryKey(['studio_item_id', 'tag_id']);
        $this->forge->addForeignKey('studio_item_id', 'style_studio_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('tag_id', 'style_studio_compatibility_tags', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('style_studio_item_tags', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Item Moods
        $this->forge->addField([
            'studio_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'mood_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
        ]);
        $this->forge->addPrimaryKey(['studio_item_id', 'mood_id']);
        $this->forge->addForeignKey('studio_item_id', 'style_studio_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('mood_id', 'style_studio_moods', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('style_studio_item_moods', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Curated Outfits
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 140],
            'slug'             => ['type' => 'VARCHAR', 'constraint' => 160, 'unique' => true],
            'description'      => ['type' => 'TEXT', 'null' => true],
            'top_item_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bottom_item_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'footwear_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'mood_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'theme_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_featured'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('top_item_id', 'style_studio_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('bottom_item_id', 'style_studio_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('footwear_item_id', 'style_studio_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('curated_outfits', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Saved Looks
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'share_code'          => ['type' => 'VARCHAR', 'constraint' => 24, 'unique' => true],
            'user_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id'          => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'title'               => ['type' => 'VARCHAR', 'constraint' => 140, 'default' => 'My Signature Look'],
            'top_item_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'top_variant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bottom_item_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bottom_variant_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'footwear_item_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'footwear_variant_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'theme_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'mood_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('saved_looks', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Asset Licence Records
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_name'         => ['type' => 'VARCHAR', 'constraint' => 160],
            'source_name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'source_url'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'licence_type'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'download_date'      => ['type' => 'DATE', 'null' => true],
            'original_filename'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'processed_filename' => ['type' => 'VARCHAR', 'constraint' => 255],
            'dimensions'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => '1200x1500'],
            'file_size_bytes'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'processing_state'   => ['type' => 'ENUM', 'constraint' => ['raw', 'bg_removed', 'verified', 'published'], 'default' => 'verified'],
            'studio_slot'        => ['type' => 'ENUM', 'constraint' => ['top', 'bottom', 'footwear', 'editorial'], 'default' => 'top'],
            'product_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('asset_licence_records', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('asset_licence_records', true);
        $this->forge->dropTable('saved_looks', true);
        $this->forge->dropTable('curated_outfits', true);
        $this->forge->dropTable('style_studio_item_moods', true);
        $this->forge->dropTable('style_studio_item_tags', true);
        $this->forge->dropTable('style_studio_compatibility_tags', true);
        $this->forge->dropTable('style_studio_items', true);
        $this->forge->dropTable('style_studio_moods', true);
        $this->forge->dropTable('style_studio_themes', true);
    }
}
