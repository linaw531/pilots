<?php

use App\Database\Seeds\PilotSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * @internal
 */
final class PilotSchemaTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';

    public function testMigrationsCreateSchemaAndSeederIsRepeatable(): void
    {
        $countryFields = $this->db->getFieldNames('countries');
        $rankFields    = $this->db->getFieldNames('ranks');
        $pilotFields   = $this->db->getFieldNames('pilots');

        $this->assertContains('id', $countryFields);
        $this->assertContains('country_code', $countryFields);
        $this->assertContains('id', $rankFields);
        $this->assertContains('id', $pilotFields);
        $this->assertContains('country_id', $pilotFields);
        $this->assertNotContains('country_code', $pilotFields);

        $this->seed(PilotSeeder::class);
        $this->seed(PilotSeeder::class);

        $this->assertSame(3, $this->db->table('countries')->countAllResults());
        $this->assertSame(1, $this->db->table('ranks')->countAllResults());
        $this->assertSame(10, $this->db->table('pilots')->countAllResults());
    }
}
