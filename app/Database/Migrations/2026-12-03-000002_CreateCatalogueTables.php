<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCatalogueTables extends Migration
{
    public function up(): void
    {
        // Categories
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'parent_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 120, 'unique' => true],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'image_path'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'studio_slot'  => ['type' => 'ENUM', 'constraint' => ['none', 'top', 'bottom', 'footwear'], 'default' => 'none'],
            'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'show_in_menu' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('is_active');
        $this->forge->createTable('categories', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Collections
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 140, 'unique' => true],
            'subtitle'     => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'banner_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'mobile_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_featured'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('collections', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Products
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sku'               => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 180],
            'slug'              => ['type' => 'VARCHAR', 'constraint' => 200, 'unique' => true],
            'category_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'short_description' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'description'       => ['type' => 'TEXT', 'null' => true],
            'regular_price'     => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'sale_price'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'cost_price'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'material'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'fabric'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'fit'               => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'pattern'           => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'sleeve'            => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'collar'            => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'occasion'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'care_instructions' => ['type' => 'TEXT', 'null' => true],
            'search_keywords'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_published'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_featured'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_trending'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_best_seller'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_new_arrival'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_on_sale'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'studio_enabled'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'studio_slot'       => ['type' => 'ENUM', 'constraint' => ['none', 'top', 'bottom', 'footwear'], 'default' => 'none'],
            'studio_order'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'views_count'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'sales_count'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'meta_title'        => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'meta_description'  => ['type' => 'VARCHAR', 'constraint' => 320, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('category_id');
        $this->forge->addKey(['is_published', 'is_featured']);
        $this->forge->addKey(['is_published', 'is_trending']);
        $this->forge->addKey(['is_published', 'is_new_arrival']);
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('products', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Collection Products
        $this->forge->addField([
            'collection_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sort_order'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
        ]);
        $this->forge->addPrimaryKey(['collection_id', 'product_id']);
        $this->forge->addForeignKey('collection_id', 'collections', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('collection_products', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Product Colours
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 60],
            'slug'          => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'hex_code'      => ['type' => 'CHAR', 'constraint' => 7],
            'colour_family' => ['type' => 'VARCHAR', 'constraint' => 40],
            'lightness'     => ['type' => 'ENUM', 'constraint' => ['dark', 'medium', 'light'], 'default' => 'dark'],
            'sort_order'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('product_colours', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Product Sizes
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'size_group' => ['type' => 'ENUM', 'constraint' => ['tops', 'bottoms', 'footwear', 'accessories'], 'default' => 'tops'],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('product_sizes', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Product Variants
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'colour_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'size_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sku'                    => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'regular_price_override' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'sale_price_override'    => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'stock_on_hand'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reserved_stock'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'low_stock_threshold'    => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'is_active'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['product_id', 'colour_id', 'size_id']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('colour_id', 'product_colours', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('size_id', 'product_sizes', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('product_variants', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Product Images
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'colour_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'alt_text'   => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'image_type' => ['type' => 'ENUM', 'constraint' => ['main', 'alternate', 'back', 'detail', 'lifestyle', 'studio_transparent'], 'default' => 'main'],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('product_id');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('colour_id', 'product_colours', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('product_images', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Product Reviews
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reviewer_name'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'rating'               => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'title'                => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'comment'              => ['type' => 'TEXT'],
            'is_verified_purchase' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_approved'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('product_reviews', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('product_reviews', true);
        $this->forge->dropTable('product_images', true);
        $this->forge->dropTable('product_variants', true);
        $this->forge->dropTable('product_sizes', true);
        $this->forge->dropTable('product_colours', true);
        $this->forge->dropTable('collection_products', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('collections', true);
        $this->forge->dropTable('categories', true);
    }
}
