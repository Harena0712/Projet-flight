<?php

namespace app\models;

use PDO;

class PasswordReset
{
    private PDO $db;

    private const FILLABLE = [
        'email',
        'token_hash',
        'expires_at',
        'used_at',
        'created_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM password_resets WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM password_resets');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function hasRecentRequest(string $email, string $threshold): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM password_resets
             WHERE email = :email AND created_at >= :threshold
             LIMIT 1'
        );
        $stmt->execute([
            ':email' => $email,
            ':threshold' => $threshold,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    public function replaceForEmail(
        string $email,
        string $token,
        string $expiresAt,
        string $createdAt
    ): void {
        $this->db->beginTransaction();
        try {
            $delete = $this->db->prepare('DELETE FROM password_resets WHERE email = :email');
            $delete->execute([':email' => $email]);

            $insert = $this->db->prepare(
                'INSERT INTO password_resets (email, token_hash, expires_at, created_at)
                 VALUES (:email, :token_hash, :expires_at, :created_at)'
            );
            $insert->execute([
                ':email' => $email,
                ':token_hash' => hash('sha256', $token),
                ':expires_at' => $expiresAt,
                ':created_at' => $createdAt,
            ]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function getValidByToken(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT email FROM password_resets
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function markUsed(string $token, string $usedAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE password_resets SET used_at = :used_at
             WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > :now'
        );
        $stmt->execute([
            ':used_at' => $usedAt,
            ':token_hash' => hash('sha256', $token),
            ':now' => $usedAt,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function deleteByToken(string $token): bool
    {
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE token_hash = :token_hash');

        return $stmt->execute([':token_hash' => hash('sha256', $token)]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE id = :id');

        return $stmt->execute([':id' => $id]);
    }

    public function update(int $id, array $data): bool
    {
        $fields = array_intersect_key($data, array_flip(self::FILLABLE));
        if ($fields === []) {
            return false;
        }

        $set = [];
        $params = [':id' => $id];
        foreach ($fields as $column => $value) {
            $set[] = $column . ' = :' . $column;
            $params[':' . $column] = $value;
        }

        $stmt = $this->db->prepare(
            'UPDATE password_resets SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }
}
