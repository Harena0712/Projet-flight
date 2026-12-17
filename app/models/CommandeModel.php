<?php

namespace app\models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

class CommandeModel
{
    private PDO $db;

    private const STATUSES = ['en_attente', 'assignee', 'en_preparation', 'traitee', 'annulee'];
    private const COLUMNS = [
        'reference',
        'client_id',
        'client_nom',
        'client_prenom',
        'client_telephone',
        'adresse_livraison',
        'statut',
        'assigne_par_id',
        'employe_id',
        'date_commande',
        'date_assignation',
        'date_preparation',
        'date_traitement',
        'created_at',
        'updated_at',
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function lister(): array
    {
        return $this->db
            ->query('SELECT * FROM commandes_clients ORDER BY id')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trouver(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM commandes_clients WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        return $commande ?: null;
    }

    public static function valider(array $data): array
    {
        $erreurs = [];
        $unknownColumns = array_diff(array_keys($data), self::COLUMNS);
        foreach ($unknownColumns as $column) {
            $erreurs[$column] = 'champ inconnu';
        }

        foreach ([
            'client_nom' => 100,
            'client_prenom' => 100,
            'client_telephone' => 30,
            'adresse_livraison' => 500,
        ] as $field => $maxLength) {
            if (!isset($data[$field]) || !is_string($data[$field]) || trim($data[$field]) === '') {
                $erreurs[$field] = 'obligatoire';
                continue;
            }

            $value = trim($data[$field]);
            if (strlen($value) > $maxLength) {
                $erreurs[$field] = 'longueur invalide';
            }
        }

        if (
            isset($data['client_telephone'])
            && is_string($data['client_telephone'])
            && trim($data['client_telephone']) !== ''
        ) {
            $digits = preg_replace('/\D+/', '', $data['client_telephone']);
            if (!is_string($digits) || strlen($digits) < 7 || strlen($digits) > 15) {
                $erreurs['client_telephone'] = 'format invalide';
            }
        }

        if (array_key_exists('adresse_livraison', $data) && is_string($data['adresse_livraison'])) {
            $addressLength = strlen(trim($data['adresse_livraison']));
            if ($addressLength < 5 || $addressLength > 500) {
                $erreurs['adresse_livraison'] = 'longueur invalide';
            }
        }

        if (
            array_key_exists('statut', $data)
            && (!is_string($data['statut']) || !in_array($data['statut'], self::STATUSES, true))
        ) {
            $erreurs['statut'] = 'valeur non autorisée';
        }

        if (array_key_exists('date_commande', $data) && !self::dateCommandeValide($data['date_commande'])) {
            $erreurs['date_commande'] = 'format AAAA-MM-JJ attendu';
        }

        return $erreurs;
    }

    public function creer(array $data): int
    {
        self::validateColumns($data);
        $erreurs = self::valider($data);
        if ($erreurs !== []) {
            throw new InvalidArgumentException(self::formaterErreurs($erreurs));
        }

        foreach (['client_nom', 'client_prenom', 'client_telephone', 'adresse_livraison'] as $field) {
            $data[$field] = trim($data[$field]);
        }

        $now = gmdate('Y-m-d H:i:s');
        $data += [
            'reference' => 'CLI-' . strtoupper(bin2hex(random_bytes(6))),
            'statut' => 'en_attente',
            'date_commande' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $columns = array_keys($data);
        $placeholders = array_map(static fn(string $column): string => ':' . $column, $columns);
        $stmt = $this->db->prepare(
            'INSERT INTO commandes_clients (' . implode(', ', $columns) . ')
             VALUES (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute(array_combine($placeholders, array_values($data)));

        return (int) $this->db->lastInsertId();
    }

    public function modifier(int $id, array $data): bool
    {
        self::validateColumns($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée à modifier.');
        }

        $data['updated_at'] = $data['updated_at'] ?? gmdate('Y-m-d H:i:s');
        $assignments = [];
        $params = [':id' => $id];
        foreach ($data as $column => $value) {
            $placeholder = ':' . $column;
            $assignments[] = $column . ' = ' . $placeholder;
            $params[$placeholder] = $value;
        }

        $stmt = $this->db->prepare(
            'UPDATE commandes_clients SET ' . implode(', ', $assignments) . ' WHERE id = :id'
        );
        $stmt->execute($params);

        return $stmt->rowCount() === 1;
    }

    public function supprimer(int $id): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM commandes_clients WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() === 1;
    }

    public function createHeader(
        string $nom,
        string $prenom,
        string $telephone,
        string $adresse,
        string $now,
        ?int $clientId = null
    ): int {
        return $this->creer([
            'client_id' => $clientId,
            'client_nom' => $nom,
            'client_prenom' => $prenom,
            'client_telephone' => $telephone,
            'adresse_livraison' => $adresse,
            'date_commande' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function getPaginated(
        string $search,
        string $status,
        int $page,
        int $perPage,
        ?int $employeeId = null
    ): array {
        if ($page < 1 || $perPage < 1) {
            throw new InvalidArgumentException('La page et la limite doivent être positives.');
        }
        if ($status !== '' && !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Le statut de commande est invalide.');
        }
        if ($employeeId !== null && $employeeId < 1) {
            throw new InvalidArgumentException('L’identifiant de l’employé est invalide.');
        }

        $conditions = [];
        $params = [];
        if ($employeeId !== null) {
            $conditions[] = 'c.employe_id = :employee_id';
            $params[':employee_id'] = $employeeId;
        }
        if ($status !== '') {
            $conditions[] = 'c.statut = :statut';
            $params[':statut'] = $status;
        }
        if ($search !== '') {
            $conditions[] = '(c.reference LIKE :reference OR c.client_nom LIKE :nom
                              OR c.client_prenom LIKE :prenom OR c.client_telephone LIKE :telephone)';
            $term = '%' . $search . '%';
            $params[':reference'] = $term;
            $params[':nom'] = $term;
            $params[':prenom'] = $term;
            $params[':telephone'] = $term;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM commandes_clients AS c' . $where
        );
        $count->execute($params);
        $totalCommandes = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCommandes / $perPage));
        $page = min($page, $totalPages);

        $stmt = $this->db->prepare(
            'SELECT c.id, c.reference, c.client_nom, c.client_prenom, c.client_telephone,
                    c.statut, c.employe_id, c.date_commande,
                    employee.nom AS employe_nom, employee.prenom AS employe_prenom,
                    COUNT(cl.id) AS lignes_count,
                    COALESCE(SUM(cl.quantite), 0) AS quantite_totale,
                    COALESCE(SUM(cl.quantite * cl.prix_unitaire), 0) AS total
             FROM commandes_clients AS c
             LEFT JOIN utilisateurs AS employee ON employee.id = c.employe_id
             LEFT JOIN commande_client_lignes AS cl ON cl.commande_client_id = c.id'
            . $where . '
             GROUP BY c.id
             ORDER BY c.date_commande DESC, c.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'commandes' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'totalCommandes' => $totalCommandes,
            'totalPages' => $totalPages,
            'currentPage' => $page,
        ];
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, assigner.nom AS assigneur_nom, assigner.prenom AS assigneur_prenom,
                    employee.nom AS employe_nom, employee.prenom AS employe_prenom
             FROM commandes_clients AS c
             LEFT JOIN utilisateurs AS assigner ON assigner.id = c.assigne_par_id
             LEFT JOIN utilisateurs AS employee ON employee.id = c.employe_id
             WHERE c.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$commande) {
            return null;
        }

        $lines = $this->db->prepare(
            'SELECT cl.id, cl.produit_id, cl.produit_nom,
                    COALESCE(p.nom, cl.produit_nom) AS nom_affiche,
                    cl.quantite, cl.prix_unitaire,
                    cl.quantite * cl.prix_unitaire AS total_ligne,
                    cl.mouvement_id
             FROM commande_client_lignes AS cl
             LEFT JOIN produits AS p ON p.id = cl.produit_id
             WHERE cl.commande_client_id = :commande_id
             ORDER BY cl.id ASC'
        );
        $lines->execute([':commande_id' => $id]);
        $commande['lignes'] = $lines->fetchAll(PDO::FETCH_ASSOC);
        $commande['total'] = array_sum(array_map(
            static fn(array $line): float => (float) $line['total_ligne'],
            $commande['lignes']
        ));

        return $commande;
    }

    public function countPendingForEmployee(int $employeeId): int
    {
        if ($employeeId < 1) {
            throw new InvalidArgumentException('L’identifiant de l’employé est invalide.');
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM commandes_clients
             WHERE employe_id = :employee_id AND statut IN ('assignee', 'en_preparation')"
        );
        $stmt->execute([':employee_id' => $employeeId]);

        return (int) $stmt->fetchColumn();
    }

    public function assignToEmployee(int $commandeId, int $employeeId, int $managerId, string $assignedAt): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commandes_clients
             SET employe_id = :employee_id, assigne_par_id = :manager_id,
                 statut = 'assignee', date_assignation = :assigned_at, updated_at = :updated_at
             WHERE id = :id AND statut IN ('en_attente', 'assignee')
               AND EXISTS (
                   SELECT 1 FROM utilisateurs
                   WHERE id = :eligible_employee_id AND role = 'employe'
                     AND actif = 1 AND deleted_at IS NULL
               )
               AND EXISTS (
                   SELECT 1 FROM utilisateurs
                   WHERE id = :eligible_manager_id AND role IN ('admin', 'gestionnaire')
                     AND actif = 1 AND deleted_at IS NULL
               )"
        );
        $stmt->execute([
            ':employee_id' => $employeeId,
            ':eligible_employee_id' => $employeeId,
            ':manager_id' => $managerId,
            ':eligible_manager_id' => $managerId,
            ':assigned_at' => $assignedAt,
            ':updated_at' => $assignedAt,
            ':id' => $commandeId,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function markProcessed(int $commandeId, int $employeeId, string $processedAt): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commandes_clients
             SET statut = 'traitee', date_traitement = :processed_at, updated_at = :updated_at
             WHERE id = :id AND employe_id = :assigned_employee_id AND statut = 'en_preparation'
               AND EXISTS (
                   SELECT 1 FROM utilisateurs
                   WHERE id = :eligible_employee_id AND role = 'employe'
                     AND actif = 1 AND deleted_at IS NULL
               )
               AND EXISTS (
                   SELECT 1 FROM commande_client_lignes
                   WHERE commande_client_id = :commande_id
               )
               AND NOT EXISTS (
                   SELECT 1 FROM commande_client_lignes
                   WHERE commande_client_id = :commande_id_with_missing_movement
                     AND mouvement_id IS NULL
               )"
        );
        $stmt->execute([
            ':processed_at' => $processedAt,
            ':updated_at' => $processedAt,
            ':id' => $commandeId,
            ':assigned_employee_id' => $employeeId,
            ':eligible_employee_id' => $employeeId,
            ':commande_id' => $commandeId,
            ':commande_id_with_missing_movement' => $commandeId,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function markInPreparation(int $commandeId, int $employeeId, string $startedAt): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE commandes_clients
             SET statut = 'en_preparation', date_preparation = :started_at, updated_at = :updated_at
             WHERE id = :id AND employe_id = :employee_id AND statut = 'assignee'
               AND EXISTS (
                   SELECT 1 FROM utilisateurs
                   WHERE id = :eligible_employee_id AND role = 'employe'
                     AND actif = 1 AND deleted_at IS NULL
               )"
        );
        $stmt->execute([
            ':started_at' => $startedAt,
            ':updated_at' => $startedAt,
            ':id' => $commandeId,
            ':employee_id' => $employeeId,
            ':eligible_employee_id' => $employeeId,
        ]);

        return $stmt->rowCount() === 1;
    }

    private static function validateColumns(array $data): void
    {
        $unknownColumns = array_diff(array_keys($data), self::COLUMNS);
        if ($unknownColumns !== []) {
            throw new InvalidArgumentException('Une ou plusieurs colonnes de commande sont invalides.');
        }
    }

    private static function dateCommandeValide($value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if ($date !== false && $date->format('Y-m-d') === $value) {
            return true;
        }

        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

        return $dateTime !== false && $dateTime->format('Y-m-d H:i:s') === $value;
    }

    private static function formaterErreurs(array $erreurs): string
    {
        $messages = [];
        foreach ($erreurs as $field => $message) {
            $messages[] = $field . ' : ' . $message;
        }

        return implode('; ', $messages);
    }
}
