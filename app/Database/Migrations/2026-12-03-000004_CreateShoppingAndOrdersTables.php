<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateShoppingAndOrdersTables extends Migration
{
    public function up(): void
    {
        // Coupons
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'                => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'description'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'discount_type'       => ['type' => 'ENUM', 'constraint' => ['percentage', 'fixed'], 'default' => 'percentage'],
            'discount_value'      => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'min_order_amount'    => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'max_discount_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'usage_limit'         => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'used_count'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'starts_at'           => ['type' => 'DATETIME', 'null' => true],
            'expires_at'          => ['type' => 'DATETIME', 'null' => true],
            'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('coupons', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Carts
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'coupon_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('session_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('coupon_id', 'coupons', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('carts', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Cart Items
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cart_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'quantity'          => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'added_from_studio' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['cart_id', 'variant_id']);
        $this->forge->addForeignKey('cart_id', 'carts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cart_items', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Wishlists
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('session_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wishlists', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Wishlist Items
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'wishlist_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['wishlist_id', 'product_id']);
        $this->forge->addForeignKey('wishlist_id', 'wishlists', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('wishlist_items', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Orders (STRICTLY NO PAYMENT COLUMNS)
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_reference'        => ['type' => 'VARCHAR', 'constraint' => 32, 'unique' => true],
            'user_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'customer_name'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_email'         => ['type' => 'VARCHAR', 'constraint' => 191],
            'customer_phone'         => ['type' => 'VARCHAR', 'constraint' => 25],
            'shipping_address_line1' => ['type' => 'VARCHAR', 'constraint' => 255],
            'shipping_address_line2' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'shipping_city'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'shipping_state'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'shipping_pin_code'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'shipping_country'       => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'India'],
            'customer_note'          => ['type' => 'TEXT', 'null' => true],
            'coupon_code'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'subtotal'               => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'discount_amount'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'shipping_amount'        => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'total_amount'           => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'status'                 => ['type' => 'ENUM', 'constraint' => ['pending_confirmation', 'confirmed', 'processing', 'packed', 'shipped', 'out_for_delivery', 'delivered', 'cancelled', 'rejected', 'return_requested', 'return_approved', 'exchanged'], 'default' => 'pending_confirmation'],
            'courier_name'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'tracking_number'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'tracking_url'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'confirmed_at'           => ['type' => 'DATETIME', 'null' => true],
            'shipped_at'             => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'           => ['type' => 'DATETIME', 'null' => true],
            'cancelled_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('status');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('orders', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Order Items (Snapshot)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'variant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'product_name'    => ['type' => 'VARCHAR', 'constraint' => 180],
            'sku'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'image_path'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'colour_name'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'size_name'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'unit_price'      => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'quantity'        => ['type' => 'INT', 'constraint' => 11],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'line_total'      => ['type' => 'DECIMAL', 'constraint' => '10,2'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('order_items', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Order Status History
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'from_status'        => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'to_status'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'note'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'changed_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('changed_by_user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('order_status_history', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Order Notes
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'note'        => ['type' => 'TEXT'],
            'is_internal' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('order_notes', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Return Requests
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'request_type' => ['type' => 'ENUM', 'constraint' => ['return', 'exchange'], 'default' => 'return'],
            'reason'       => ['type' => 'TEXT'],
            'status'       => ['type' => 'ENUM', 'constraint' => ['requested', 'approved', 'rejected', 'completed'], 'default' => 'requested'],
            'admin_note'   => ['type' => 'TEXT', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('return_requests', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('return_requests', true);
        $this->forge->dropTable('order_notes', true);
        $this->forge->dropTable('order_status_history', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('orders', true);
        $this->forge->dropTable('wishlist_items', true);
        $this->forge->dropTable('wishlists', true);
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
        $this->forge->dropTable('coupons', true);
    }
}
