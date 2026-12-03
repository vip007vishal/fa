<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAudienceToStyleStudioItems extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('style_studio_items', [
            'audience' => [
                'type'       => 'ENUM',
                'constraint' => ['women', 'men', 'unisex'],
                'default'    => 'unisex',
                'after'      => 'slot',
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('style_studio_items', 'audience');
    }
}
