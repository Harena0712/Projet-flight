<?php
$queryParams = ['search' => $search];
$urlFor = static function (array $changes = []) use ($queryParams): string {
    $params = array_merge($queryParams, $changes);
    if ($params['search'] === '') {
        unset($params['search']);
    }

    return '/categories' . ($params === [] ? '' : '?' . http_build_query($params));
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
$firstResult = $totalCategories === 0 ? 0 : (($currentPage - 1) * 10) + 1;
$lastResult = min($currentPage * 10, $totalCategories);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'categories'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Administration</p>
                        <h1>Gestion des catégories</h1>
                    </div>
                    <a class="button-primary" href="/categories/nouveau">+ Ajouter une catégorie</a>
                </div>

                <?php if ($inputError !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (is_string($notice) && $notice !== ''): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card">
                    <form class="users-toolbar" action="/categories" method="get">
                        <div class="users-search">
                            <label for="category-search">Rechercher une catégorie</label>
                            <input id="category-search" name="search" type="search"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="100" placeholder="Nom ou description">
                        </div>
                        <button class="button-primary users-filter-submit" type="submit">Rechercher</button>
                        <?php if ($search !== ''): ?>
                            <a class="button-secondary" href="/categories">Effacer</a>
                        <?php endif; ?>
                    </form>

                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">Nom</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Produits actifs</th>
                                    <th scope="col">Créée le</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($categories === []): ?>
                                    <tr>
                                        <td class="empty-state" colspan="5">Aucune catégorie ne correspond à cette recherche.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $category): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars((string) ($category['description'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) $category['produits_count'] ?></td>
                                            <td><?= htmlspecialchars(substr((string) ($category['created_at'] ?? ''), 0, 10) ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="table-actions">
                                                <a href="/categories/<?= (int) $category['id'] ?>/modifier">Modifier</a>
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
                            <span>Affichage de <?= $firstResult ?> à <?= $lastResult ?> sur <?= $totalCategories ?> catégories</span>
                        </div>
                        <nav class="pagination-controls" aria-label="Pagination des catégories">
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
                </section>
            </main>
        </div>
    </div>
</body>
</html>
