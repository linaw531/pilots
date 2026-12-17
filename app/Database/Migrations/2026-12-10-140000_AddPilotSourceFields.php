<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPilotSourceFields extends Migration
{
    public function up(): void
    {
        $this->forge->modifyColumn('pilots', [
            'pilot_id' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false],
            'country_id' => ['type' => 'INT', 'null' => true],
            'rank_id' => ['type' => 'INT', 'null' => true],
            'pirep_filed' => ['type' => 'INT', 'null' => true],
            'flight_minutes' => ['type' => 'INT', 'null' => true],
        ]);
        $this->forge->addColumn('pilots', [
            'source_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('pilots', 'source_url');
    }
}