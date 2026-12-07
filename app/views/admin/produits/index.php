<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des produits - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'produits'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div><p class="auth-eyebrow">Inventaire</p><h1>Gestion des produits</h1></div>
                    <a class="button-primary" href="/produits/nouveau">Ajouter un produit</a>
                </div>
                <?php if (!empty($inputError)): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <section class="data-card">
                    <form class="users-toolbar" action="/produits" method="get">
                        <div class="users-search">
                            <label for="product-search">Recherche</label>
                            <input id="product-search" name="search" type="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nom, description, prix ou référence">
                        </div>
                        <div class="users-filter">
                            <label for="product-category">Catégorie</label>
                            <select id="product-category" name="categorie_id">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= (string) $categoryFilter === (string) $category['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="users-filter">
                            <label for="product-stock-status">État du stock</label>
                            <select id="product-stock-status" name="etat_stock">
                                <option value="">Tous les états</option>
                                <option value="disponible" <?= $stockStatus === 'disponible' ? 'selected' : '' ?>>Disponible</option>
                                <option value="faible" <?= $stockStatus === 'faible' ? 'selected' : '' ?>>Stock faible</option>
                                <option value="rupture" <?= $stockStatus === 'rupture' ? 'selected' : '' ?>>Rupture</option>
                            </select>
                        </div>
                        <div class="users-filter">
                            <label for="products-per-page">Par page</label>
                            <select id="products-per-page" name="per_page">
                                <?php foreach ([10, 25, 50] as $pageSize): ?>
                                    <option value="<?= $pageSize ?>" <?= $perPage === $pageSize ? 'selected' : '' ?>><?= $pageSize ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="direction" value="<?= htmlspecialchars($direction, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button-primary users-filter-submit" type="submit">Filtrer</button>
                        <a class="button-secondary" href="/produits">Réinitialiser</a>
                    </form>

                    <div class="table-scroll">
                        <table class="users-table products-table">
                            <thead>
                                <tr>
                                    <?php foreach (['nom' => 'Produit', 'categorie' => 'Catégorie', 'prix' => 'Prix', 'quantite' => 'Quantité', 'seuil_minimum' => 'Seuil minimum'] as $column => $label): ?>
                                        <?php $isSorted = $sort === $column; ?>
                                        <th scope="col" aria-sort="<?= $isSorted ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' ?>">
                                            <a class="sort-link" href="<?= htmlspecialchars($sortUrl($column), ENT_QUOTES, 'UTF-8') ?>">
                                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?><?= $isSorted ? ($direction === 'asc' ? ' ↑' : ' ↓') : '' ?>
                                            </a>
                                        </th>
                                    <?php endforeach; ?>
                                    <th scope="col">État</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($products === []): ?>
                                    <tr><td class="empty-state" colspan="7">Aucun produit ne correspond à ces critères.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($products as $product): ?>
                                        <?php
                                        $quantity = (int) $product['quantite'];
                                        $threshold = (int) $product['seuil_minimum'];
                                        $stockClass = $quantity === 0 ? 'red' : ($quantity <= $threshold ? 'amber' : 'green');
                                        $stockLabel = $quantity === 0 ? 'Rupture' : ($quantity <= $threshold ? 'Stock faible' : 'Disponible');
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <small>REF-<?= (int) $product['id'] ?></small>
                                            </td>
                                            <td><?= htmlspecialchars((string) ($product['categorie_nom'] ?? 'Catégorie supprimée'), ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</td>
                                            <td><?= $quantity ?></td>
                                            <td><?= $threshold ?></td>
                                            <td><span class="tag <?= $stockClass ?>"><?= $stockLabel ?></span></td>
                                            <td class="table-actions">
                                                <a href="/produits/<?= (int) $product['id'] ?>">Détail</a>
                                                <a href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier</a>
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
                            <span>Affichage de <?= $firstResult ?> à <?= $lastResult ?> sur <?= $totalProducts ?> produits</span>
                        </div>
                        <nav class="pagination-controls" aria-label="Pagination des produits">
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
