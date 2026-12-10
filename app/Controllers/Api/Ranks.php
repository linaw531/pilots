<?php

namespace App\Controllers\Api;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\RESTful\ResourceController;

class Ranks extends ResourceController
{
    protected $modelName = 'App\Models\RankModel';
    protected $format    = 'json';

    private function idFirst(array $rank): array
    {
        $id = $rank['id'];
        unset($rank['id']);

        return ['id' => $id] + $rank;
    }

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
     * GET /api/ranks
     * GET /api/ranks?q=captain
     *
     * Mengambil semua rank atau mencari berdasarkan ID/nama.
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

        $builder = $this->model;

        if ($q !== '') {
            $builder->groupStart();

            if (ctype_digit($q)) {
                $builder->where('id', (int) $q)
                    ->orLike('rank_name', $q);
            } else {
                $builder->like('rank_name', $q);
            }

            $builder->groupEnd();
        }

        $data = $builder
            ->select('id, rank_name')
            ->orderBy('id', 'ASC')
            ->findAll();
        $data = array_map($this->idFirst(...), $data);

        return $this->respond([
            'status'  => 200,
            'message' => 'Daftar rank berhasil diambil.',
            'total'   => count($data),
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/ranks/{id}
     */
    public function show($id = null)
    {
        if (
            $id === null ||
            filter_var($id, FILTER_VALIDATE_INT) === false ||
            (int) $id < 1
        ) {
            return $this->fail(
                'id harus berupa bilangan bulat positif.',
                400
            );
        }

        $data = $this->model
            ->select('id, rank_name')
            ->find((int) $id);

        if (! $data) {
            return $this->failNotFound(
                "Rank dengan ID {$id} tidak ditemukan."
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => 'Detail rank berhasil diambil.',
            'data'    => $this->idFirst($data),
        ]);
    }

    /**
     * POST /api/ranks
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

        // ID dibuat otomatis oleh database.
        $rankName = $input['rank_name'] ?? null;

        if (! is_string($rankName) || trim($rankName) === '') {
            return $this->fail(
                'rank_name wajib diisi.',
                400
            );
        }

        // Abaikan field lain yang tidak diperlukan.
        $data = [
            'rank_name' => $rankName,
        ];

        try {
            if (! $this->model->insert($data)) {
                return $this->failValidationErrors(
                    $this->model->errors()
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Rank gagal ditambahkan karena terjadi masalah pada database.',
                $this->databaseErrorStatus($e)
            );
        }

        $id = $this->model->getInsertID();

        return $this->respondCreated([
            'status'  => 201,
            'message' => 'Rank berhasil ditambahkan.',
            'data'    => $this->idFirst(
                $this->model->select('id, rank_name')->find($id)
            ),
        ]);
    }

    /**
     * PUT /api/ranks/{id}
     * PATCH /api/ranks/{id}
     */
    public function update($id = null)
    {
        if (
            $id === null ||
            filter_var($id, FILTER_VALIDATE_INT) === false ||
            (int) $id < 1
        ) {
            return $this->fail(
                'id harus berupa bilangan bulat positif.',
                400
            );
        }

        $id = (int) $id;

        if (! $this->model->select('id')->find($id)) {
            return $this->failNotFound(
                "Rank dengan ID {$id} tidak ditemukan."
            );
        }

        $input = $this->getInput();

        if ($input === null) {
            return $this->fail(
                'Body request harus berupa JSON dan tidak boleh kosong.',
                400
            );
        }

        $rankName = $input['rank_name'] ?? null;

        if (! is_string($rankName) || trim($rankName) === '') {
            return $this->fail(
                'rank_name wajib diisi dan tidak boleh kosong.',
                400
            );
        }

        // Hanya rank_name yang boleh diperbarui.
        try {
            if (! $this->model->update($id, [
                'rank_name' => trim($rankName),
            ])) {
                return $this->failValidationErrors(
                    $this->model->errors()
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Rank gagal diperbarui karena terjadi masalah pada database.',
                $this->databaseErrorStatus($e)
            );
        }

        return $this->respond([
            'status'  => 200,
            'message' => 'Rank berhasil diperbarui.',
            'data'    => $this->idFirst(
                $this->model->select('id, rank_name')->find($id)
            ),
        ]);
    }

    /**
     * DELETE /api/ranks/{id}
     */
    public function delete($id = null)
    {
        if (
            $id === null ||
            filter_var($id, FILTER_VALIDATE_INT) === false ||
            (int) $id < 1
        ) {
            return $this->fail(
                'id harus berupa bilangan bulat positif.',
                400
            );
        }

        $id = (int) $id;

        if (! $this->model->select('id')->find($id)) {
            return $this->failNotFound(
                "Rank dengan ID {$id} tidak ditemukan."
            );
        }

        try {
            if (! $this->model->delete($id)) {
                return $this->fail(
                    'Rank gagal dihapus.',
                    500
                );
            }
        } catch (DatabaseException $e) {
            return $this->fail(
                'Rank tidak dapat dihapus karena mungkin masih digunakan oleh data pilot.',
                $this->databaseErrorStatus($e)
            );
        }

        return $this->respondDeleted([
            'status'  => 200,
            'message' => "Rank dengan ID {$id} berhasil dihapus.",
        ]);
    }
}
