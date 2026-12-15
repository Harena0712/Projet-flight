<?php

namespace app\models;

use PDO;

class Utilisateur
{
    private PDO $db;

    private const FILLABLE = [
        'nom',
        'prenom',
        'email',
        'mot_de_passe',
        'role',
        'actif',
        'langue',
        'notifications_actives',
        'deleted_at',
        'created_at',
        'updated_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM utilisateurs WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM utilisateurs');

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActiveEmployees(): array
    {
        $stmt = $this->db->query(
            "SELECT id, nom, prenom
             FROM utilisateurs
             WHERE role = 'employe' AND actif = 1 AND deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC, prenom COLLATE NOCASE ASC, id ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUnverifiedApplicantByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, email
             FROM utilisateurs
             WHERE email = :email AND role = 'employe'
               AND statut_candidature = 'acceptee' AND actif = 0
               AND email_verified_at IS NULL AND deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getUserWithPendingEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, email_en_attente AS email
             FROM utilisateurs
             WHERE email_en_attente = :email AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getPaginatedUsers(
        string $search,
        string $role,
        string $status,
        string $sort,
        string $direction,
        int $page,
        int $perPage
    ): array {
        $sortOptions = [
            'nom' => 'nom',
            'email' => 'email',
            'role' => 'role',
            'actif' => 'actif',
            'created_at' => 'created_at',
        ];
        if (!isset($sortOptions[$sort]) || !in_array($direction, ['asc', 'desc'], true)) {
            throw new \InvalidArgumentException('Critère ou sens de tri invalide.');
        }
        if ($page < 1 || $perPage < 1) {
            throw new \InvalidArgumentException('La page et le nombre de résultats doivent être positifs.');
        }

        $conditions = ['deleted_at IS NULL', "statut_candidature != 'en_attente'"];
        $params = [];
        if ($search !== '') {
            $conditions[] = '(nom LIKE :search_nom OR prenom LIKE :search_prenom OR email LIKE :search_email)';
            $params[':search_nom'] = '%' . $search . '%';
            $params[':search_prenom'] = '%' . $search . '%';
            $params[':search_email'] = '%' . $search . '%';
        }
        if ($role !== '') {
            $conditions[] = 'role = :role';
            $params[':role'] = $role;
        }
        if ($status !== '') {
            $conditions[] = 'actif = :actif';
            $params[':actif'] = $status === 'active' ? 1 : 0;
        }
        $where = implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM utilisateurs WHERE ' . $where);
        foreach ($params as $name => $value) {
            $count->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $count->execute();
        $totalUsers = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalUsers / $perPage));
        $page = min($page, $totalPages);

        $query = $this->db->prepare(
            'SELECT id, nom, prenom, email, role, actif, created_at
             FROM utilisateurs WHERE ' . $where
            . ' ORDER BY ' . $sortOptions[$sort] . ' ' . strtoupper($direction) . ', id ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $query->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();

        return [
            'users' => $query->fetchAll(PDO::FETCH_ASSOC),
            'totalUsers' => $totalUsers,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }

    public function getActiveById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom, email, email_verified_at, email_en_attente,
                    role, actif, langue, notifications_actives, created_at, updated_at
             FROM utilisateurs WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getPasswordHashById(int $id): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT mot_de_passe FROM utilisateurs
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $passwordHash = $stmt->fetchColumn();

        return is_string($passwordHash) ? $passwordHash : null;
    }

    public function updateProfile(int $id, string $prenom, string $nom): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET prenom = :prenom, nom = :nom, updated_at = :updated_at
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );

        return $stmt->execute([
            ':prenom' => $prenom,
            ':nom' => $nom,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updatePreferences(int $id, string $langue, int $notificationsActives): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET langue = :langue, notifications_actives = :notifications_actives, updated_at = :updated_at
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );

        return $stmt->execute([
            ':langue' => $langue,
            ':notifications_actives' => $notificationsActives,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function updatePasswordById(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET mot_de_passe = :mot_de_passe, updated_at = :updated_at
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );

        $stmt->execute([
            ':mot_de_passe' => $passwordHash,
            ':updated_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM utilisateurs
                WHERE (email = :current_email OR email_en_attente = :pending_email)';
        $params = [
            ':current_email' => $email,
            ':pending_email' => $email,
        ];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public function stageEmailChange(int $id, string $email, string $updatedAt): bool
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || $this->emailExists($email, $id)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET email_en_attente = :new_email, updated_at = :updated_at
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL AND email != :current_email'
        );
        $stmt->execute([
            ':new_email' => $email,
            ':updated_at' => $updatedAt,
            ':id' => $id,
            ':current_email' => $email,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function getPendingEmail(int $id): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT email_en_attente FROM utilisateurs
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        $email = $stmt->fetchColumn();

        return is_string($email) ? $email : null;
    }

    public function verifyEmail(int $id, string $email, string $verifiedAt, bool $activateAccount = false): bool
    {
        $sql = $activateAccount
            ? "UPDATE utilisateurs
               SET email_verified_at = :verified_at, actif = 1, updated_at = :updated_at
               WHERE id = :id AND email = :email AND email_verified_at IS NULL
                 AND role = 'employe' AND statut_candidature = 'acceptee'
                 AND actif = 0 AND deleted_at IS NULL"
            : "UPDATE utilisateurs
               SET email_verified_at = :verified_at, updated_at = :updated_at
               WHERE id = :id AND email = :email AND email_verified_at IS NULL
                 AND actif = 1 AND statut_candidature = 'acceptee' AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':verified_at' => $verifiedAt,
            ':updated_at' => $verifiedAt,
            ':id' => $id,
            ':email' => $email,
        ]);
        if ($stmt->rowCount() === 1) {
            return true;
        }

        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET email = email_en_attente, email_en_attente = NULL,
                 email_verified_at = :verified_at, updated_at = :updated_at
             WHERE id = :id AND email_en_attente = :email
               AND actif = 1 AND statut_candidature = \'acceptee\' AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':verified_at' => $verifiedAt,
            ':updated_at' => $verifiedAt,
            ':id' => $id,
            ':email' => $email,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function createAccount(array $data): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateurs (
                nom, prenom, email, email_verified_at, email_en_attente,
                mot_de_passe, role, statut_candidature, actif, created_at, updated_at
             ) VALUES (
                :nom, :prenom, :email, :email_verified_at, NULL,
                :mot_de_passe, :role, \'acceptee\', :actif, :created_at, :updated_at
             )'
        );

        return $stmt->execute([
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'],
            ':email' => $data['email'],
            ':email_verified_at' => $now,
            ':mot_de_passe' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':role' => $data['role'],
            ':actif' => (int) $data['actif'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
    }

    public function createApplicantAccount(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            "INSERT INTO utilisateurs (
                nom, prenom, email, email_verified_at, email_en_attente,
                mot_de_passe, role, statut_candidature, actif, created_at, updated_at
             ) VALUES (
                :nom, :prenom, :email, NULL, NULL,
                :mot_de_passe, 'employe', 'acceptee', 0, :created_at, :updated_at
             )"
        );
        $stmt->execute([
            ':nom' => $data['nom'],
            ':prenom' => $data['prenom'],
            ':email' => $data['email'],
            ':mot_de_passe' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateAccount(int $id, array $data): bool
    {
        $fields = [
            'nom' => $data['nom'],
            'prenom' => $data['prenom'],
            'role' => $data['role'],
            'actif' => (int) $data['actif'],
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if ($data['password'] !== '') {
            $fields['mot_de_passe'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return $this->update($id, $fields);
    }

    public function getLoginCredentials(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, prenom, nom, email, email_verified_at, mot_de_passe, role,
                    actif, statut_candidature, session_version
             FROM utilisateurs
             WHERE email = :email AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function hasActiveEmail(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM utilisateurs
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    public function getActiveByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, email, email_verified_at FROM utilisateurs
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function updateActivePassword(string $email, string $passwordHash, string $updatedAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs SET mot_de_passe = :password, updated_at = :updated_at
             WHERE email = :email AND actif = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':password' => $passwordHash,
            ':updated_at' => $updatedAt,
            ':email' => $email,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function updatePasswordAndRevokeSessions(int $id, string $passwordHash, string $updatedAt): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateurs
             SET mot_de_passe = :password,
                 updated_at = :updated_at,
                 session_version = session_version + 1
             WHERE id = :id AND actif = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([
            ':password' => $passwordHash,
            ':updated_at' => $updatedAt,
            ':id' => $id,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM utilisateurs WHERE id = :id');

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
            'UPDATE utilisateurs SET ' . implode(', ', $set) . ' WHERE id = :id'
        );

        return $stmt->execute($params);
    }
}
