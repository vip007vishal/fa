<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCmsAndSettingsTables extends Migration
{
    public function up(): void
    {
        // Homepage Sections
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'section_key'        => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'title'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'subtitle'           => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'eyebrow'            => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'body_text'          => ['type' => 'TEXT', 'null' => true],
            'cta_primary_text'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'cta_primary_url'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cta_secondary_text' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'cta_secondary_url'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_desktop'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image_mobile'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'extra_json'         => ['type' => 'TEXT', 'null' => true],
            'sort_order'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'status'             => ['type' => 'ENUM', 'constraint' => ['published', 'draft'], 'default' => 'published'],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('homepage_sections', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Marquee Assets
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'label'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'sublabel'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('marquee_assets', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Testimonials
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'customer_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_location' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'quote'             => ['type' => 'TEXT'],
            'rating'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'product_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_approved'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_featured'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('testimonials', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Newsletter Subscribers
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 191, 'unique' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['subscribed', 'unsubscribed'], 'default' => 'subscribed'],
            'subscribed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('newsletter_subscribers', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Site Settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'setting_group' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('site_settings', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Shipping Zones
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'                    => ['type' => 'VARCHAR', 'constraint' => 100],
            'states_list'             => ['type' => 'TEXT', 'null' => true],
            'flat_rate'               => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '0.00'],
            'free_shipping_threshold' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '2999.00'],
            'estimated_days'          => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => '3-5 business days'],
            'is_active'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('shipping_zones', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Admin Activity Logs
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'entity_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'details'     => ['type' => 'TEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->createTable('admin_activity_logs', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('admin_activity_logs', true);
        $this->forge->dropTable('shipping_zones', true);
        $this->forge->dropTable('site_settings', true);
        $this->forge->dropTable('newsletter_subscribers', true);
        $this->forge->dropTable('testimonials', true);
        $this->forge->dropTable('marquee_assets', true);
        $this->forge->dropTable('homepage_sections', true);
    }
}
