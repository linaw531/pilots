<?php

namespace App\Controllers;

use App\Models\PilotModel;

class PilotRecords extends BaseController
{
    public function create()
    {
        $model = new PilotModel();
        $data = $this->input();
        if (! $this->validInput($data)) {
            return $this->backWithError('ID, nama, dan URL sumber yang valid wajib diisi.');
        }

        try {
            if (! $model->insert($data)) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Profil pilot tidak dapat disimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; profil pilot belum disimpan.');
        }

        session()->setFlashdata('workspaceNotice', 'Profil pilot bersumber berhasil ditambahkan.');
        return redirect()->to('/');
    }

    public function update(int $id)
    {
        $model = new PilotModel();
        if (! $model->find($id)) {
            return $this->backWithError('Profil pilot tidak ditemukan.');
        }

        $data = $this->input();
        unset($data['pilot_id']);
        if (! $this->validInput($data, false)) {
            return $this->backWithError('Nama dan URL sumber yang valid wajib diisi.');
        }

        try {
            if (! $model->update($id, $data)) {
                return $this->backWithError(implode(' ', $model->errors()) ?: 'Perubahan profil tidak tersimpan.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; perubahan profil belum disimpan.');
        }

        session()->setFlashdata('workspaceNotice', 'Profil pilot diperbarui.');
        return redirect()->to('/');
    }

    public function delete(int $id)
    {
        try {
            if (! (new PilotModel())->delete($id)) {
                return $this->backWithError('Profil pilot tidak dapat dihapus.');
            }
        } catch (\Throwable) {
            return $this->backWithError('Database belum tersedia; profil pilot belum dihapus.');
        }

        session()->setFlashdata('workspaceNotice', 'Profil pilot dihapus.');
        return redirect()->to('/');
    }

    private function input(): array
    {
        $input = [];
        foreach (['pilot_id', 'name', 'source_url'] as $field) {
            $input[$field] = trim((string) $this->request->getPost($field));
        }

        foreach (['country_id', 'rank_id', 'pirep_filed', 'flight_minutes'] as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) && trim($value) !== '' ? (int) $value : null;
        }

        return $input;
    }

    private function validInput(array $input, bool $creating = true): bool
    {
        if ($creating && (trim((string) ($input['pilot_id'] ?? '')) === '' || strlen((string) $input['pilot_id']) > 20)) {
            return false;
        }

        return trim((string) ($input['name'] ?? '')) !== ''
            && filter_var($input['source_url'] ?? '', FILTER_VALIDATE_URL) !== false;
    }

    private function backWithError(string $message)
    {
        session()->setFlashdata('workspaceError', $message);
        return redirect()->to('/');
    }
}