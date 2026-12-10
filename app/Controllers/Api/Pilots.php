<?php

namespace App\Controllers\Api;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\RESTful\ResourceController;

class Pilots extends ResourceController
{
    protected $modelName = 'App\Models\PilotModel';
    protected $format    = 'json';

    /**
     * Membaca body JSON.
     */
    private function getInput(): ?array
    {
        $contentType = strtolower(trim(explode(';', $this->request->getHeaderLine('Content-Type'))[0]));
        $body = (string) $this->request->getBody();
        $isJson = $contentType === 'application/json' || (
            str_starts_with($contentType, 'application/') &&
            str_ends_with($contentType, '+json')
        );

        if (
            ! $isJson ||
            strlen($body) > 65536
        ) {
            return null;
        }

        try {
            $input = $this->request->getJSON(true);
        } catch (HTTPException $e) {
            return null;
        }

        return is_array($input) && ! empty($input) && ! array_is_list($input)
            ? $input
            : null;
    }

    /**
     * Field yang boleh dikirim melalui API.
     */
    private function allowedInput(array $input): array
    {
        return array_intersect_key($input, array_flip([
            'pilot_id',
            'name',
            'country_id',
            'rank_id',
            'pirep_filed',
            'flight_minutes',
            'source_url',
        ]));
    }

    private function parseId($id): ?int
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false || (int) $id < 1) {
            return null;
        }

        return (int) $id;
    }

    /**
     * Validasi data pilot.
     */
    private function validatePilot(
        array $input,
        bool $creating = true
    ): ?string {
        foreach (['pilot_id', 'name', 'source_url'] as $field) {
            if ($creating && ! array_key_exists($field, $input)) {
                return "{$field} wajib diisi.";
            }
        }

        foreach (
            ['country_id', 'rank_id', 'pirep_filed', 'flight_minutes'] as $field
        ) {
            if (
                array_key_exists($field, $input) &&
                (
                    $input[$field] !== null && $input[$field] !== '' &&
                    ((! is_int($input[$field]) && ! is_string($input[$field])) ||
                    filter_var($input[$field], FILTER_VALIDATE_INT) === false ||
                    (int) $input[$field] < (
                        in_array($field, ['country_id', 'rank_id'], true) ? 1 : 0
                    ))
                )
            ) {
                return in_array($field, ['country_id', 'rank_id'], true)
                    ? "{$field} harus berupa bilangan bulat positif."
                    : "{$field} harus berupa bilangan bulat positif atau nol.";
            }
        }

        if (array_key_exists('pilot_id', $input)) {
            if (! is_string($input['pilot_id']) || trim($input['pilot_id']) === '') {
                return 'pilot_id wajib berupa teks dan tidak boleh kosong.';
            }

            if (strlen(trim($input['pilot_id'])) > 20) {
                return 'pilot_id maksimal 20 karakter.';
            }
        }

        if (array_key_exists('name', $input)) {
            if (! is_string($input['name']) || trim($input['name']) === '') {
                return 'name wajib berupa teks dan tidak boleh kosong.';
            }
        }

        if (array_key_exists('source_url', $input)) {
            if (! is_string($input['source_url']) || filter_var($input['source_url'], FILTER_VALIDATE_URL) === false) {
                return 'source_url harus berupa URL yang valid.';
            }
        }

        return null;
    }

    private function databaseErrorStatus(DatabaseException $e): int
    {
        $code = (string) $e->getCode();
        $previous = $e->getPrevious();

        if ($previous instanceof \PDOException && isset($previous->errorInfo[0])) {
            $code = (string) $previous->errorInfo[0];
        }

        return str_starts_with($code, '23') || in_array($code, ['1062', '1451', '1452'], true)
            ? 409
            : 500;
    }

    /**
     * Mengambil satu pilot beserta nama negara dan rank.
     */
    private function findPilot($id): ?array
    {
        $data = $this->model
            ->withRelations()
            ->where('pilots.id', $id)
            ->first();

        return $data ?: null;
    }

    /**
     * GET /api/pilots
     * GET /api/pilots?q=kata_kunci
     */
    public function index()
    {
        $query = $this->request->getGet('q');

        if ($query !== null && ! is_string($query)) {
            return $this->fail('q harus berupa teks.', 400);
        }

        $q = trim((string) $query);

        if (strlen($q) > 100) {
            return $this->fail('q maksimal 100 karakter.', 400);
        }

        $builder = $this->model->withRelations();

        if ($q !== '') {
            $builder->groupStart();

            if (ctype_digit($q)) {
                $builder->where('pilots.id', (int) $q)
                    ->orLike('pilots.pilot_id', $q);
            } else {
                $builder->like('pilots.pilot_id', $q);
            }

            $builder
                ->orLike('pilots.name', $q)
                ->orLike('countries.country_name', $q)
                ->orLike('countries.country_code', $q)
                ->orLike('ranks.rank_name', $q)
                ->groupEnd();
        }

        $data = $builder
            ->orderBy('pilots.id', 'ASC')
            ->findAll();

        return $this->respond([
            'status'  => 200,
            'message' => 'Daftar pilot berhasil diambil.',
            'total'   => count($data),
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/pilots/{id}
     */
    public function show($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        $data = $this->findPilot($id);

        if (! $data) {
            return $this->failNotFound(
                "Pilot dengan ID {$id} tidak ditemukan."
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => 'Detail pilot berhasil diambil.',
            'data'    => $data,
        ]);
    }

    /**
     * POST /api/pilots
     */
    public function create()
    {
        $input = $this->getInput();

        if ($input === null) {
            return $this->fail(
                'Body request harus berupa JSON dan tidak boleh kosong.',
                400
            );
        }

        $input = $this->allowedInput($input);

        $error = $this->validatePilot($input);

        if ($error !== null) {
            return $this->fail($error, 400);
        }

        $input['pilot_id'] = trim((string) $input['pilot_id']);
        $input['name'] = trim((string) $input['name']);
        foreach (['country_id', 'rank_id', 'pirep_filed', 'flight_minutes'] as $field) {
            $input[$field] = isset($input[$field]) && $input[$field] !== '' ? (int) $input[$field] : null;
        }
        $input['source_url'] = trim((string) ($input['source_url'] ?? '')) ?: null;

        try {
            if (! $this->model->insert($input)) {
                return $this->failValidationErrors(
                    $this->model->errors()
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Pilot gagal ditambahkan. Periksa data yang dikirim dan coba lagi.',
                $this->databaseErrorStatus($e)
            );
        }

        $id = (int) $this->model->getInsertID();

        return $this->respondCreated([
            'status'  => 201,
            'message' => 'Pilot berhasil ditambahkan.',
            'data'    => $this->findPilot($id),
        ]);
    }

    /**
     * PUT /api/pilots/{id}
     * PATCH /api/pilots/{id}
     */
    public function update($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        $existing = $this->model->find($id);

        if (! $existing) {
            return $this->failNotFound(
                "Pilot dengan ID {$id} tidak ditemukan."
            );
        }

        $input = $this->getInput();

        if ($input === null) {
            return $this->fail(
                'Body request harus berupa JSON dan tidak boleh kosong.',
                400
            );
        }

        // Identifiers are immutable through this endpoint.
        unset($input['id'], $input['pilot_id']);

        $input = $this->allowedInput($input);

        if (empty($input)) {
            return $this->fail(
                'Tidak ada field valid yang dikirim untuk diperbarui.',
                400
            );
        }

        $error = $this->validatePilot($input, false);

        if ($error !== null) {
            return $this->fail($error, 400);
        }

        if (isset($input['name'])) {
            $input['name'] = trim((string) $input['name']);
        }

        foreach (['country_id', 'rank_id', 'pirep_filed', 'flight_minutes'] as $field) {
            if (array_key_exists($field, $input)) {
                if ($input[$field] === '') {
                    $input[$field] = null;
                }
                if ($input[$field] === null) {
                    continue;
                }
                $input[$field] = (int) $input[$field];
            }
        }

        if (isset($input['source_url'])) {
            $input['source_url'] = trim((string) $input['source_url']) ?: null;
        }

        try {
            if (! $this->model->update($id, $input)) {
                return $this->failValidationErrors(
                    $this->model->errors()
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Pilot gagal diperbarui. Periksa data yang dikirim dan coba lagi.',
                $this->databaseErrorStatus($e)
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => 'Pilot berhasil diperbarui.',
            'data'    => $this->findPilot($id),
        ]);
    }

    /**
     * DELETE /api/pilots/{id}
     */
    public function delete($id = null)
    {
        $id = $this->parseId($id);

        if ($id === null) {
            return $this->fail('id harus berupa bilangan bulat positif.', 400);
        }

        if (! $this->model->find($id)) {
            return $this->failNotFound(
                "Pilot dengan ID {$id} tidak ditemukan."
            );
        }

        try {
            if (! $this->model->delete($id)) {
                return $this->fail(
                    'Pilot gagal dihapus.',
                    500
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Pilot gagal dihapus karena terjadi masalah pada database.',
                $this->databaseErrorStatus($e)
            );
        }

        return $this->respondDeleted([
            'status'  => 200,
            'message' => "Pilot dengan ID {$id} berhasil dihapus.",
        ]);
    }
}
