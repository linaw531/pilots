<?php

namespace App\Controllers;

use App\Models\PilotModel;

class Home extends BaseController
{
    public function index(): string
    {
        $query = trim((string) $this->request->getGet('source'));
        $sourceResults = [];
        $sourceError = null;
        $storageAvailable = true;

        if ($query !== '') {
            try {
                $sourceResults = $this->lookupWikidata(mb_substr($query, 0, 80));
            } catch (\Throwable) {
                $sourceError = 'Wikidata sedang tidak tersedia. Coba lagi nanti.';
            }
        }

        try {
            $pilots = (new PilotModel())
                ->withRelations()
                ->where('pilots.source_url IS NOT NULL')
                ->orderBy('pilots.name', 'ASC')
                ->findAll();
        } catch (\Throwable) {
            $pilots = [];
            $storageAvailable = false;
        }

        $integration = $this->crossAppOverview(count($pilots));

        return view('pilot_registry', [
            'hubAppUrl' => rtrim((string) env('APPS_HUB_URL', 'http://localhost:8080/'), '/') . '/',
            'wisataAppUrl' => rtrim((string) env('APPS_WISATA_URL', 'http://localhost:8082/'), '/') . '/',
            'pilots' => $pilots,
            'storageAvailable' => $storageAvailable,
            'sourceQuery' => $query,
            'sourceResults' => $sourceResults,
            'sourceError' => $sourceError,
            'integration' => $integration,
            'notice' => session()->getFlashdata('workspaceNotice'),
            'error' => session()->getFlashdata('workspaceError'),
        ]);
    }

    private function crossAppOverview(int $localPilotCount): array
    {
        $cache = service('cache');
        $cached = $cache->get('pilot_cross_app_overview');
        if (is_array($cached)) {
            $cached['pilots'] = $localPilotCount;
            return $cached;
        }

        $overview = ['pilots' => $localPilotCount, 'wisataPlaces' => null, 'gsgSchedules' => null, 'wisataStatus' => 'Belum terhubung', 'gsgStatus' => 'Belum terhubung'];

        $gsgUrl = rtrim((string) env('GSG_API_URL', env('APPS_HUB_URL', 'http://localhost:8080/')), '/') . '/api/network/overview';
        $gsgToken = (string) env('GSG_API_TOKEN', env('API_BEARER_TOKEN', env('API_ACCESS_TOKEN', '')));
        if (strlen(trim($gsgToken)) >= 32) {
            try {
                $response = service('curlrequest', ['connect_timeout' => 4, 'timeout' => 8, 'headers' => ['Accept' => 'application/json', 'Authorization' => 'Bearer ' . trim($gsgToken), 'User-Agent' => 'PilotNetworkOverview/1.0']])->get($gsgUrl);
                $payload = json_decode($response->getBody(), true);
                $overview['gsgSchedules'] = is_numeric($payload['schedules'] ?? null) ? (int) $payload['schedules'] : null;
                $overview['gsgStatus'] = $response->getStatusCode() === 200 ? 'Terhubung' : 'Tidak tersedia';
            } catch (\Throwable) {
                $overview['gsgStatus'] = 'Tidak dapat dijangkau';
            }
        }

        $wisataUrl = rtrim((string) env('WISATA_API_URL', env('APPS_WISATA_URL', 'http://localhost:8082/')), '/') . '/api/places';
        $wisataKey = (string) env('WISATA_API_KEY', env('API_KEY', ''));
        if (strlen(trim($wisataKey)) >= 32) {
            try {
                $response = service('curlrequest', ['connect_timeout' => 4, 'timeout' => 8, 'headers' => ['Accept' => 'application/json', 'X-API-Key' => trim($wisataKey), 'User-Agent' => 'PilotNetworkOverview/1.0']])->get($wisataUrl);
                $payload = json_decode($response->getBody(), true);
                $overview['wisataPlaces'] = is_array($payload['data'] ?? null) ? count($payload['data']) : (is_numeric($payload['total'] ?? null) ? (int) $payload['total'] : null);
                $overview['wisataStatus'] = $response->getStatusCode() === 200 ? 'Terhubung' : 'Tidak tersedia';
            } catch (\Throwable) {
                $overview['wisataStatus'] = 'Tidak dapat dijangkau';
            }
        }

        $cache->save('pilot_cross_app_overview', $overview, 300);
        return $overview;
    }

    private function lookupWikidata(string $query): array
    {
        if (mb_strlen($query) < 2) {
            return [];
        }

        $literal = json_encode(mb_strtolower($query), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($literal)) {
            return [];
        }

        $sparql = <<<SPARQL
    PREFIX wd: <http://www.wikidata.org/entity/>
    PREFIX wdt: <http://www.wikidata.org/prop/direct/>
    PREFIX rdfs: <http://www.w3.org/2000/01/rdf-schema#>
    PREFIX schema: <http://schema.org/>
SELECT DISTINCT ?person ?personLabel ?personDescription WHERE {
  ?person wdt:P106 wd:Q122767683.
        ?person rdfs:label ?personLabel.
        FILTER(LANG(?personLabel) = "en")
        OPTIONAL { ?person schema:description ?personDescription. FILTER(LANG(?personDescription) = "en") }
  FILTER(CONTAINS(LCASE(STR(?personLabel)), {$literal}))
}
LIMIT 24
SPARQL;

        $client = service('curlrequest', [
            'connect_timeout' => 4,
            'timeout'         => 10,
            'headers'         => [
                'Accept'     => 'application/sparql-results+json',
                'User-Agent' => 'GSGPilotRegistry/1.0 (operator search)',
            ],
        ]);
        $response = $client->get('https://query.wikidata.org/sparql', [
            'query' => ['query' => $sparql, 'format' => 'json'],
        ]);
        $payload = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $results = [];

        foreach (($payload['results']['bindings'] ?? []) as $binding) {
            $uri = $binding['person']['value'] ?? '';
            $pilotId = basename((string) $uri);
            if (preg_match('/^Q[1-9][0-9]*$/', $pilotId) !== 1) {
                continue;
            }

            $results[] = [
                'pilot_id' => $pilotId,
                'name' => (string) ($binding['personLabel']['value'] ?? ''),
                'description' => 'Profesi airline pilot tercatat di Wikidata.',
                'source_url' => 'https://www.wikidata.org/wiki/' . $pilotId,
            ];
        }

        return $results;
    }
}
