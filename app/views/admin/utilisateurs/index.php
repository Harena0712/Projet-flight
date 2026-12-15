<?php
$queryParams = [
    'search' => $search,
    'role' => $roleFilter,
    'status' => $statusFilter,
    'sort' => $sort,
    'direction' => $direction,
    'per_page' => $perPage,
];
$urlFor = static function (array $changes = []) use ($queryParams): string {
    return '/utilisateurs?' . http_build_query(array_merge($queryParams, $changes));
};
$sortUrl = static function (string $column) use ($sort, $direction, $urlFor): string {
    $nextDirection = $sort === $column && $direction === 'asc' ? 'desc' : 'asc';
    return $urlFor(['sort' => $column, 'direction' => $nextDirection, 'page' => 1]);
};

if ($totalPages <= 7) {
    $pageItems = range(1, $totalPages);
} elseif ($currentPage <= 4) {
    $pageItems = [1, 2, 3, 'ellipsis', $totalPages - 2, $totalPages - 1, $totalPages];
} elseif ($currentPage >= $totalPages - 3) {
    $pageItems = [1, 'ellipsis', $totalPages - 2, $totalPages - 1, $totalPages];
} else {
    $pageItems = [1, 'ellipsis', $currentPage - 1, $currentPage, $currentPage + 1, 'ellipsis', $totalPages];
}
$firstResult = $totalUsers === 0 ? 0 : (($currentPage - 1) * $perPage) + 1;
$lastResult = min($currentPage * $perPage, $totalUsers);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <div class="shell">
        <?php $activePage = 'utilisateurs'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
        <?php include __DIR__ . '/../partials/header.php'; ?>
        <main class="main admin-main" id="main">
            <div class="page-heading">
                <div><p class="auth-eyebrow">Administration</p><h1>Gestion des utilisateurs</h1></div>
                <a class="button-primary" href="/utilisateurs/nouveau">Ajouter un utilisateur</a>
            </div>
            <?php if (!empty($inputError)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($notice)): ?>
                <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <section class="data-card">
                <form class="users-toolbar" action="/utilisateurs" method="get">
                    <div class="users-search">
                        <label for="user-search">Recherche</label>
                        <input id="user-search" name="search" type="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, prénom ou e-mail">
                    </div>
                    <div class="users-filter">
                        <label for="user-role">Rôle</label>
                        <select id="user-role" name="role">
                            <option value="">Tous les rôles</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                            <option value="gestionnaire" <?= $roleFilter === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                            <option value="employe" <?= $roleFilter === 'employe' ? 'selected' : '' ?>>Employé</option>
                        </select>
                    </div>
                    <div class="users-filter">
                        <label for="user-status">Statut</label>
                        <select id="user-status" name="status">
                            <option value="">Tous les statuts</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Actif</option>
                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactif</option>
                        </select>
                    </div>
                    <div class="users-filter">
                        <label for="users-per-page">Par page</label>
                        <select id="users-per-page" name="per_page">
                            <?php foreach ([10, 25, 50] as $pageSize): ?>
                                <option value="<?= $pageSize ?>" <?= $perPage === $pageSize ? 'selected' : '' ?>><?= $pageSize ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="direction" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button-primary users-filter-submit" type="submit">Appliquer</button>
                </form>

                <div class="table-scroll">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th scope="col" aria-sort="<?= $sort === 'nom' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a class="sort-link" href="<?= htmlspecialchars($sortUrl('nom'), ENT_QUOTES, 'UTF-8') ?>">Nom<?= $sort === 'nom' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                <th scope="col" aria-sort="<?= $sort === 'email' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a class="sort-link" href="<?= htmlspecialchars($sortUrl('email'), ENT_QUOTES, 'UTF-8') ?>">E-mail<?= $sort === 'email' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                <th scope="col" aria-sort="<?= $sort === 'role' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a class="sort-link" href="<?= htmlspecialchars($sortUrl('role'), ENT_QUOTES, 'UTF-8') ?>">Rôle<?= $sort === 'role' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                <th scope="col" aria-sort="<?= $sort === 'actif' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><a class="sort-link" href="<?= htmlspecialchars($sortUrl('actif'), ENT_QUOTES, 'UTF-8') ?>">Statut<?= $sort === 'actif' ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?></a></th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users === []): ?>
                                <tr><td class="empty-state" colspan="5">Aucun utilisateur ne correspond à ces critères.</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= ['admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire', 'employe' => 'Employé'][$user['role']] ?? 'Inconnu' ?></td>
                                        <td><span class="status-badge <?= (int) $user['actif'] === 1 ? 'is-enabled' : 'is-disabled' ?>"><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                                        <td class="table-actions">
                                            <a href="/utilisateurs/<?= (int) $user['id'] ?>">Détail</a>
                                            <a href="/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="users-pagination">
                    <div class="pagination-summary">
                        <strong>Page <?= $currentPage ?> sur <?= $totalPages ?></strong>
                        <span>Affichage de <?= $firstResult ?> à <?= $lastResult ?> sur <?= $totalUsers ?> utilisateurs</span>
                    </div>
                    <nav class="pagination-controls" aria-label="Pagination des utilisateurs">
                        <?php if ($currentPage > 1): ?>
                            <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage - 1]), ENT_QUOTES, 'UTF-8') ?>"><span aria-hidden="true">&lsaquo;</span> Précédent</a>
                        <?php else: ?>
                            <span class="pagination-link pagination-direction is-disabled" aria-disabled="true"><span aria-hidden="true">&lsaquo;</span> Précédent</span>
                        <?php endif; ?>
                        <?php foreach ($pageItems as $pageItem): ?>
                            <?php if ($pageItem === 'ellipsis'): ?>
                                <span class="pagination-link pagination-ellipsis" aria-hidden="true">&hellip;</span>
                            <?php else: ?>
                                <a class="pagination-link pagination-number <?= $pageItem === $currentPage ? 'is-current' : '' ?>" href="<?= htmlspecialchars($urlFor(['page' => $pageItem]), ENT_QUOTES, 'UTF-8') ?>" <?= $pageItem === $currentPage ? 'aria-current="page"' : '' ?>><?= $pageItem ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($currentPage < $totalPages): ?>
                            <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant <span aria-hidden="true">&rsaquo;</span></a>
                        <?php else: ?>
                            <span class="pagination-link pagination-direction is-disabled" aria-disabled="true">Suivant <span aria-hidden="true">&rsaquo;</span></span>
                        <?php endif; ?>
                    </nav>
                </div>
            </section>
        </main>
        </div>
    </div>
</body>
</html>
