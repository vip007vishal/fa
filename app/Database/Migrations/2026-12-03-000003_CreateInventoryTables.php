<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInventoryTables extends Migration
{
    public function up(): void
    {
        // Inventory Movements
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'variant_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'movement_type'   => ['type' => 'ENUM', 'constraint' => ['addition', 'reduction', 'correction', 'order_reserve', 'order_release', 'order_deduct', 'return_restock'], 'default' => 'addition'],
            'quantity_change' => ['type' => 'INT', 'constraint' => 11],
            'previous_stock'  => ['type' => 'INT', 'constraint' => 11],
            'new_stock'       => ['type' => 'INT', 'constraint' => 11],
            'reason'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reference_type'  => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'reference_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'admin_user_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('variant_id');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('admin_user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('inventory_movements', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // Inventory Reservations
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'variant_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id' => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'quantity'   => ['type' => 'INT', 'constraint' => 11],
            'status'     => ['type' => 'ENUM', 'constraint' => ['active', 'committed', 'released', 'expired'], 'default' => 'active'],
            'expires_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['variant_id', 'status']);
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('inventory_reservations', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down(): void
    {
        $this->forge->dropTable('inventory_reservations', true);
        $this->forge->dropTable('inventory_movements', true);
    }
}
