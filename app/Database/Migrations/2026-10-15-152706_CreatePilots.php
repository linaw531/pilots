<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePilots extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'country_code' => [
                'type'       => 'CHAR',
                'constraint' => 2,
                'null'       => false,
            ],
            'country_name' => [
                'type' => 'TEXT',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id', 'pk_countries_id');
        $this->forge->addUniqueKey('country_code', 'countries_country_code_unique');
        $this->forge->createTable('countries');

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'rank_name' => [
                'type' => 'TEXT',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id', 'pk_ranks_id');
        $this->forge->createTable('ranks');

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'auto_increment' => true,
                'null'           => false,
            ],
            'pilot_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => false,
            ],
            'name' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'country_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'pirep_filed' => [
                'type' => 'INT',
                'null' => false,
            ],
            'flight_minutes' => [
                'type' => 'INT',
                'null' => false,
            ],
            'rank_id' => [
                'type' => 'INT',
                'null' => false,
            ],
        ]);

        $this->forge->addPrimaryKey('id', 'pk_pilots_id');
        $this->forge->addUniqueKey('pilot_id', 'pilots_pilot_id_unique');
        $this->forge->addKey('country_id', false, false, 'pilots_country_id_index');
        $this->forge->addKey('rank_id');

        $countryForeignKeyName = $this->db->DBDriver === 'SQLite3'
            ? ''
            : 'fk_pilots_country_id';
        $rankForeignKeyName = $this->db->DBDriver === 'SQLite3'
            ? ''
            : 'fk_pilots_rank_id';

        $this->forge->addForeignKey(
            'country_id',
            'countries',
            'id',
            'CASCADE',
            'RESTRICT',
            $countryForeignKeyName
        );

        $this->forge->addForeignKey(
            'rank_id',
            'ranks',
            'id',
            'CASCADE',
            'RESTRICT',
            $rankForeignKeyName
        );

        $this->forge->createTable('pilots');
    }

    public function down(): void
    {
        $this->forge->dropTable('pilots');
        $this->forge->dropTable('ranks');
        $this->forge->dropTable('countries');
    }
}
