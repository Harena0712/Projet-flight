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

    public function recordRequestIfAllowed(
        string $requesterHash,
        string $now,
        string $threshold,
        int $limit
    ): bool
    {
        $delete = $this->db->prepare(
            'DELETE FROM password_reset_attempts WHERE created_at < :threshold'
        );
        $delete->execute([':threshold' => $threshold]);

        $stmt = $this->db->prepare(
            'INSERT INTO password_reset_attempts (requester_hash, created_at)
             SELECT :insert_hash, :now
             WHERE (
                 SELECT COUNT(*) FROM password_reset_attempts
                 WHERE requester_hash = :count_hash AND created_at >= :threshold
             ) < CAST(:limit AS INTEGER)'
        );
        $stmt->execute([
            ':insert_hash' => $requesterHash,
            ':now' => $now,
            ':count_hash' => $requesterHash,
            ':threshold' => $threshold,
            ':limit' => $limit,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function replaceForUser(
        int $userId,
        string $email,
        string $token,
        string $expiresAt,
        string $createdAt
    ): void {
        $this->db->beginTransaction();
        try {
            $invalidate = $this->db->prepare(
                'UPDATE password_resets SET used_at = :used_at
                 WHERE (user_id = :user_id OR (user_id IS NULL AND email = :email))
                   AND used_at IS NULL'
            );
            $invalidate->execute([
                ':used_at' => $createdAt,
                ':user_id' => $userId,
                ':email' => $email,
            ]);

            $insert = $this->db->prepare(
                'INSERT INTO password_resets (user_id, email, token_hash, expires_at, created_at)
                 VALUES (:user_id, :email, :token_hash, :expires_at, :created_at)'
            );
            $insert->execute([
                ':user_id' => $userId,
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
            'SELECT u.id, u.prenom, u.nom, u.email, u.role
             FROM password_resets AS reset
             JOIN utilisateurs AS u ON u.id = reset.user_id
             WHERE reset.token_hash = :token_hash
               AND reset.used_at IS NULL
               AND reset.expires_at > :now
               AND u.actif = 1
               AND u.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function tokenExists(string $token): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT 1 FROM password_resets WHERE token_hash = :token_hash LIMIT 1'
        );
        $stmt->execute([':token_hash' => hash('sha256', $token)]);

        return $stmt->fetchColumn() !== false;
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
