<?php

namespace app\models;

use PDO;

class JournalActivite
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function record(
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $actor = null,
        ?string $createdAt = null
    ): void {
        $actor = $actor ?? ($_SESSION['auth_user'] ?? []);
        $prenom = is_string($actor['prenom'] ?? null) ? trim($actor['prenom']) : '';
        $nom = is_string($actor['nom'] ?? null) ? trim($actor['nom']) : '';
        $name = trim($prenom . ' ' . $nom);
        $email = is_string($actor['email'] ?? null) ? trim($actor['email']) : '';
        if ($name === '') {
            $name = $email !== '' ? $email : 'Système';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO journal_activites (
                action, entity_type, entity_id, description,
                utilisateur_id, utilisateur_nom, utilisateur_email, utilisateur_role, created_at
            ) VALUES (
                :action, :entity_type, :entity_id, :description,
                :utilisateur_id, :utilisateur_nom, :utilisateur_email, :utilisateur_role, :created_at
            )'
        );
        $stmt->execute([
            ':action' => $action,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':description' => $description,
            ':utilisateur_id' => isset($actor['id']) ? (int) $actor['id'] : null,
            ':utilisateur_nom' => $name,
            ':utilisateur_email' => $email,
            ':utilisateur_role' => is_string($actor['role'] ?? null) ? $actor['role'] : 'systeme',
            ':created_at' => $createdAt ?? gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function getPaginated(string $search, string $action, int $page, int $perPage): array
    {
        if ($page < 1 || $perPage < 1) {
            throw new \InvalidArgumentException('La page et la limite doivent être positives.');
        }

        $conditions = ["action NOT IN ('connexion', 'deconnexion')"];
        $params = [];
        if ($action !== '') {
            $conditions[] = 'action = :action';
            $params[':action'] = $action;
        }
        if ($search !== '') {
            $conditions[] = '(
                description LIKE :search_description
                OR utilisateur_nom LIKE :search_nom
                OR utilisateur_email LIKE :search_email
                OR entity_type LIKE :search_type
            )';
            $params[':search_description'] = '%' . $search . '%';
            $params[':search_nom'] = '%' . $search . '%';
            $params[':search_email'] = '%' . $search . '%';
            $params[':search_type'] = '%' . $search . '%';
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare('SELECT COUNT(*) FROM journal_activites' . $where);
        $count->execute($params);
        $totalActions = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalActions / $perPage));
        $page = min($page, $totalPages);

        $query = $this->db->prepare(
            'SELECT id, action, entity_type, entity_id, description,
                    utilisateur_id, utilisateur_nom, utilisateur_email, utilisateur_role, created_at
             FROM journal_activites' . $where . '
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $query->bindValue($name, $value, PDO::PARAM_STR);
        }
        $query->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $query->execute();

        return [
            'actions' => $query->fetchAll(PDO::FETCH_ASSOC),
            'totalActions' => $totalActions,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }
}
