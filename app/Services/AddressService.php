<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Customer delivery addresses. Every read and write is scoped to the owner, and a
 * customer with addresses always has exactly one default.
 */
class AddressService
{
    /** column => [label, required, maximum length] */
    public const FIELDS = [
        'label'         => ['Label', false, 60],
        'full_name'     => ['Full name', true, 120],
        'phone'         => ['Phone', true, 20],
        'address_line1' => ['Address line 1', true, 255],
        'address_line2' => ['Address line 2', false, 255],
        'city'          => ['City', true, 100],
        'state'         => ['State', true, 100],
        'pin_code'      => ['PIN code', true, 12],
        'country'       => ['Country', false, 80],
    ];

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /** Default first. Older data may flag several rows; only the first is reported as default. */
    public function all(int $userId): array
    {
        $rows = $this->db->table('user_addresses')->where('user_id', $userId)
            ->orderBy('is_default', 'DESC')->orderBy('updated_at', 'DESC')->orderBy('id', 'DESC')
            ->get()->getResultArray();
        foreach ($rows as $i => &$row) {
            $row['is_default'] = $i === 0 ? 1 : 0;
        }

        return $rows;
    }

    public function find(int $userId, int $id): ?array
    {
        return $this->db->table('user_addresses')->where('id', $id)->where('user_id', $userId)->get()->getRowArray() ?: null;
    }

    /** @return array{success: bool, id?: int, errors?: list<string>} */
    public function save(int $userId, array $input, ?int $id = null): array
    {
        if ($id !== null && ! $this->find($userId, $id)) {
            return ['success' => false, 'errors' => ['That address was not found.']];
        }

        $data = [];
        $errors = [];
        foreach (self::FIELDS as $column => [$label, $required, $max]) {
            $value = trim((string) ($input[$column] ?? ''));
            if ($required && $value === '') {
                $errors[] = "{$label} is required.";
            } elseif (mb_strlen($value) > $max) {
                $errors[] = "{$label} must be {$max} characters or fewer.";
            }
            $data[$column] = $value;
        }
        if ($data['phone'] !== '' && ! preg_match('/^\+?[0-9 ()\-]{8,20}$/', $data['phone'])) {
            $errors[] = 'Enter a valid phone number.';
        }
        if ($data['pin_code'] !== '' && ! preg_match('/^[A-Za-z0-9 \-]{4,12}$/', $data['pin_code'])) {
            $errors[] = 'Enter a valid PIN code.';
        }
        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }
        $data['label'] = $data['label'] ?: 'Home';
        $data['country'] = $data['country'] ?: 'India';
        $data['updated_at'] = date('Y-m-d H:i:s');

        $this->db->transBegin();
        $current = $this->all($userId)[0]['id'] ?? null;
        if ($id === null) {
            $this->db->table('user_addresses')->insert($data + ['user_id' => $userId, 'is_default' => 0, 'created_at' => $data['updated_at']]);
            $id = (int) $this->db->insertID();
        } else {
            $this->db->table('user_addresses')->where('id', $id)->where('user_id', $userId)->update($data);
        }
        // the first address is the default; otherwise only on request
        $this->markDefault($userId, ! empty($input['is_default']) || $current === null ? $id : (int) $current);

        return $this->finish() ? ['success' => true, 'id' => $id] : ['success' => false, 'errors' => ['The address could not be saved.']];
    }

    public function setDefault(int $userId, int $id): bool
    {
        if (! $this->find($userId, $id)) {
            return false;
        }
        $this->db->transBegin();
        $this->markDefault($userId, $id);

        return $this->finish();
    }

    /** Deleting the default passes it to the most recently used remaining address. */
    public function delete(int $userId, int $id): bool
    {
        if (! $this->find($userId, $id)) {
            return false;
        }
        $this->db->transBegin();
        $this->db->table('user_addresses')->where('id', $id)->where('user_id', $userId)->delete();
        $remaining = $this->all($userId);
        if ($remaining) {
            $this->markDefault($userId, (int) $remaining[0]['id']);
        }

        return $this->finish();
    }

    private function markDefault(int $userId, int $id): void
    {
        $this->db->table('user_addresses')->where('user_id', $userId)->where('id !=', $id)->update(['is_default' => 0]);
        $this->db->table('user_addresses')->where('user_id', $userId)->where('id', $id)->update(['is_default' => 1]);
    }

    private function finish(): bool
    {
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        return $this->db->transCommit();
    }
}
