<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

class PilotSeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['country_code' => 'IT', 'country_name' => 'Italy'],
            ['country_code' => 'ID', 'country_name' => 'Indonesia'],
            ['country_code' => 'DE', 'country_name' => 'Germany'],
        ];

        $pilots = [
            ['GVG024', 'Raiii', 'IT', 1096, 961255],
            ['GVG114', 'Rulizal Al Hafizh', 'ID', 1205, 574190],
            ['GVG122', 'Farel Akasya', 'ID', 206, 522750],
            ['GVG132', 'Mochamad fachri', 'ID', 368, 403526],
            ['GVG008', 'Astralis', 'DE', 161, 401444],
            ['GVG012', 'Fadzlan Ferdiansyah', 'ID', 277, 393687],
            ['GVG104', 'Muhammad Fauzan', 'ID', 246, 383765],
            ['GVG002', 'Aditprtm', 'ID', 142, 324841],
            ['GVG174', 'I Gede Wirya', 'ID', 288, 303105],
            ['GVG137', 'Darmawan', 'ID', 673, 293724],
        ];

        $this->db->transBegin();

        try {
            $countryIds = [];
            foreach ($countries as $country) {
                $existing = $this->db->table('countries')
                    ->select('id')
                    ->where('country_code', $country['country_code'])
                    ->get()
                    ->getRowArray();

                if ($existing === null) {
                    $this->db->table('countries')->insert($country);
                    $countryIds[$country['country_code']] = (int) $this->db->insertID();
                } else {
                    $countryIds[$country['country_code']] = (int) $existing['id'];
                }
            }

            $existingRank = $this->db->table('ranks')
                ->select('id')
                ->where('rank_name', 'Garuda Supreme')
                ->get()
                ->getRowArray();

            if ($existingRank === null) {
                $this->db->table('ranks')->insert(['rank_name' => 'Garuda Supreme']);
                $rankId = (int) $this->db->insertID();
            } else {
                $rankId = (int) $existingRank['id'];
            }

            foreach ($pilots as [$pilotId, $name, $countryCode, $pireps, $minutes]) {
                $exists = $this->db->table('pilots')
                    ->select('id')
                    ->where('pilot_id', $pilotId)
                    ->countAllResults() > 0;

                if (! $exists) {
                    $this->db->table('pilots')->insert([
                        'pilot_id'       => $pilotId,
                        'name'           => $name,
                        'country_id'     => $countryIds[$countryCode],
                        'pirep_filed'    => $pireps,
                        'flight_minutes' => $minutes,
                        'rank_id'        => $rankId,
                    ]);
                }
            }

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Pilot seed transaction failed.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
