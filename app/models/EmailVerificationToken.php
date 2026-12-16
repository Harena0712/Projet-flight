<?php

namespace app\models;

use InvalidArgumentException;
use PDO;

class EmailVerificationToken
{
    private PDO $db;

    private const REASONS = ['inscription', 'changement_email'];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function replaceForUser(
        int $userId,
        string $email,
        string $reason,
        string $token,
        string $expiresAt,
        string $createdAt
    ): void {
        if (
            $userId < 1
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || !in_array($reason, self::REASONS, true)
            || !preg_match('/\A[a-f0-9]{64}\z/', $token)
        ) {
            throw new InvalidArgumentException('Les données du jeton de vérification sont invalides.');
        }

        $user = $this->db->prepare(
            'SELECT 1 FROM utilisateurs
             WHERE id = :id AND deleted_at IS NULL
               AND (
                   (:motif_inscription = \'inscription\' AND email = :email_inscription
                    AND role = \'employe\' AND statut_candidature = \'acceptee\'
                    AND actif = 0 AND email_verified_at IS NULL)
                   OR (:motif_changement = \'changement_email\' AND email_en_attente = :email_changement
                       AND actif = 1)
               )
             LIMIT 1'
        );
        $user->execute([
            ':id' => $userId,
            ':motif_inscription' => $reason,
            ':email_inscription' => $email,
            ':motif_changement' => $reason,
            ':email_changement' => $email,
        ]);
        if ($user->fetchColumn() === false) {
            throw new InvalidArgumentException('L’adresse ne correspond pas à l’état actuel du compte.');
        }

        $invalidate = $this->db->prepare(
            'UPDATE email_verification_tokens
             SET invalidated_at = :invalidated_at
             WHERE utilisateur_id = :utilisateur_id AND motif = :motif
               AND used_at IS NULL AND invalidated_at IS NULL'
        );
        $invalidate->execute([
            ':invalidated_at' => $createdAt,
            ':utilisateur_id' => $userId,
            ':motif' => $reason,
        ]);

        $stmt = $this->db->prepare(
            'INSERT INTO email_verification_tokens (
                utilisateur_id, email_cible, motif, token_hash,
                expires_at, created_at
             ) VALUES (
                :utilisateur_id, :email_cible, :motif, :token_hash,
                :expires_at, :created_at
             )'
        );
        $stmt->execute([
            ':utilisateur_id' => $userId,
            ':email_cible' => $email,
            ':motif' => $reason,
            ':token_hash' => hash('sha256', $token),
            ':expires_at' => $expiresAt,
            ':created_at' => $createdAt,
        ]);
    }

    public function getValidByToken(string $token, ?string $now = null): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT t.id, t.utilisateur_id, t.email_cible, t.motif, t.expires_at,
                    u.email, u.email_en_attente
             FROM email_verification_tokens AS t
             INNER JOIN utilisateurs AS u ON u.id = t.utilisateur_id
             WHERE t.token_hash = :token_hash
               AND t.used_at IS NULL AND t.invalidated_at IS NULL
               AND t.expires_at > :now
               AND u.deleted_at IS NULL
               AND (
                   (t.motif = \'inscription\' AND u.email = t.email_cible
                    AND u.role = \'employe\' AND u.statut_candidature = \'acceptee\'
                    AND u.actif = 0 AND u.email_verified_at IS NULL)
                   OR (t.motif = \'changement_email\' AND u.email_en_attente = t.email_cible
                       AND u.actif = 1)
               )
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => $now ?? gmdate('Y-m-d H:i:s'),
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function markUsed(string $token, string $usedAt): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE email_verification_tokens
             SET used_at = :used_at
             WHERE token_hash = :token_hash AND used_at IS NULL
               AND invalidated_at IS NULL AND expires_at > :now'
        );
        $stmt->execute([
            ':used_at' => $usedAt,
            ':token_hash' => hash('sha256', $token),
            ':now' => $usedAt,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function invalidateForUser(int $userId, string $reason, string $invalidatedAt): int
    {
        if ($userId < 1 || !in_array($reason, self::REASONS, true)) {
            throw new InvalidArgumentException('Paramètres de révocation du jeton invalides.');
        }

        $stmt = $this->db->prepare(
            'UPDATE email_verification_tokens
             SET invalidated_at = :invalidated_at
             WHERE utilisateur_id = :utilisateur_id AND motif = :motif
               AND used_at IS NULL AND invalidated_at IS NULL'
        );
        $stmt->execute([
            ':invalidated_at' => $invalidatedAt,
            ':utilisateur_id' => $userId,
            ':motif' => $reason,
        ]);

        return $stmt->rowCount();
    }
}
