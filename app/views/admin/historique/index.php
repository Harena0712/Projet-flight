<?php
$queryParams = ['search' => $search, 'action' => $actionFilter];
$urlFor = static function (array $changes = []) use ($queryParams): string {
    $params = array_merge($queryParams, $changes);
    foreach ($params as $key => $value) {
        if ($value === '') {
            unset($params[$key]);
        }
    }

    return '/historique' . ($params === [] ? '' : '?' . http_build_query($params));
};

if ($totalPages <= 7) {
    $pageItems = range(1, $totalPages);
} elseif ($currentPage <= 4) {
    $pageItems = [1, 2, 3, 4, 'ellipsis', $totalPages];
} elseif ($currentPage >= $totalPages - 3) {
    $pageItems = [1, 'ellipsis', $totalPages - 3, $totalPages - 2, $totalPages - 1, $totalPages];
} else {
    $pageItems = [1, 'ellipsis', $currentPage - 1, $currentPage, $currentPage + 1, 'ellipsis', $totalPages];
}
$perPage = 20;
$firstResult = $totalActions === 0 ? 0 : (($currentPage - 1) * $perPage) + 1;
$lastResult = min($currentPage * $perPage, $totalActions);
$roleLabels = ['admin' => 'Administrateur', 'employe' => 'Employé', 'systeme' => 'Système', 'inconnu' => 'Inconnu'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des actions - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'historique'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Administration</p>
                        <h1>Historique des actions</h1>
                        <p>Consultez les mouvements de stock et les actions effectuées par les utilisateurs.</p>
                    </div>
                </div>

                <?php if ($filterError !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card">
                    <form class="users-toolbar" action="/historique" method="get" data-history-filters>
                        <div class="users-search">
                            <label for="activity-search">Rechercher dans les actions</label>
                            <input id="activity-search" name="search" type="search"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="100" placeholder="Auteur, description ou type">
                        </div>
                        <div class="users-search">
                            <label for="activity-action">Type d’action</label>
                            <select id="activity-action" name="action">
                                <option value="">Toutes les actions</option>
                                <?php foreach ($actionLabels as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $actionFilter === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="button-secondary" type="button" data-clear-history
                            <?= $search === '' && $actionFilter === '' ? 'hidden' : '' ?>>Effacer</button>
                    </form>

                    <p class="auth-error" role="alert" data-history-error hidden></p>

                    <div data-history-results>
                    <div class="table-scroll" data-history-table>
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Date et heure</th>
                                    <th scope="col">Auteur</th>
                                    <th scope="col">Rôle</th>
                                    <th scope="col">Action</th>
                                    <th scope="col">Détail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($actions === []): ?>
                                    <tr>
                                        <td class="empty-state" colspan="5">Aucune action ne correspond aux filtres.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($actions as $activity): ?>
                                        <?php
                                        $timestamp = strtotime((string) $activity['created_at']);
                                        $formattedDate = $timestamp === false
                                            ? (string) $activity['created_at']
                                            : date('d/m/Y H:i:s', $timestamp);
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($formattedDate, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($activity['utilisateur_nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <?php if ($activity['utilisateur_email'] !== ''): ?>
                                                    <br><small><?= htmlspecialchars($activity['utilisateur_email'], ENT_QUOTES, 'UTF-8') ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($roleLabels[$activity['utilisateur_role']] ?? $activity['utilisateur_role'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($actionLabels[$activity['action']] ?? $activity['action'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($activity['description'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="users-pagination" data-history-pagination>
                        <div class="pagination-summary">
                            <strong>Page <?= $currentPage ?> sur <?= $totalPages ?></strong>
                            <span>Affichage de <?= $firstResult ?> à <?= $lastResult ?> sur <?= $totalActions ?> actions</span>
                        </div>
                        <nav class="pagination-controls" aria-label="Pagination de l’historique">
                            <?php if ($currentPage > 1): ?>
                                <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage - 1]), ENT_QUOTES, 'UTF-8') ?>"><span aria-hidden="true">&lsaquo;</span> Précédent</a>
                            <?php else: ?>
                                <span class="pagination-link pagination-direction is-disabled" aria-disabled="true"><span aria-hidden="true">&lsaquo;</span> Précédent</span>
                            <?php endif; ?>
                            <?php foreach ($pageItems as $pageItem): ?>
                                <?php if ($pageItem === 'ellipsis'): ?>
                                    <span class="pagination-link pagination-ellipsis" aria-hidden="true">&hellip;</span>
                                <?php else: ?>
                                    <a class="pagination-link pagination-number <?= $pageItem === $currentPage ? 'is-current' : '' ?>"
                                        href="<?= htmlspecialchars($urlFor(['page' => $pageItem]), ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $pageItem === $currentPage ? 'aria-current="page"' : '' ?>><?= $pageItem ?></a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant <span aria-hidden="true">&rsaquo;</span></a>
                            <?php else: ?>
                                <span class="pagination-link pagination-direction is-disabled" aria-disabled="true">Suivant <span aria-hidden="true">&rsaquo;</span></span>
                            <?php endif; ?>
                        </nav>
                    </div>
                    </div>
                </section>
            </main>
        </div>
    </div>
    <script src="/js/historique.js" defer></script>
</body>
</html>
