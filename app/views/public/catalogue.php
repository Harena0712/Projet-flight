<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Boutique - EasyStock</title>
    <link rel="stylesheet" href="/css/storefront.css">
</head>
<body class="store-page">
    <?php include __DIR__ . '/partials/nav.php'; ?>
    <main class="store-container">
        <section class="store-hero">
            <p class="store-eyebrow">Catalogue EasyStock</p>
            <h1>Découvrez nos produits</h1>
            <p>Choisissez vos articles, ajoutez-les au panier et validez votre commande sans créer de compte.</p>
        </section>
        <?php if (!empty($error)): ?><p class="store-alert store-alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if (!empty($_SESSION['store_error'])): ?>
            <p class="store-alert store-alert-error" role="alert"><?= htmlspecialchars((string) $_SESSION['store_error'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php unset($_SESSION['store_error']); ?>
        <?php endif; ?>
        <form class="store-filters" method="get" action="/boutique">
            <label>Rechercher
                <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" placeholder="Nom ou description">
            </label>
            <label>Catégorie
                <select name="category">
                    <option value="">Toutes les catégories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) ($categoryId ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Trier par
                <select name="sort">
                    <option value="nom" <?= $sort === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="prix" <?= $sort === 'prix' ? 'selected' : '' ?>>Prix</option>
                    <option value="quantite" <?= $sort === 'quantite' ? 'selected' : '' ?>>Disponibilité</option>
                </select>
            </label>
            <label>Ordre
                <select name="direction">
                    <option value="asc" <?= $direction === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= $direction === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </label>
            <button class="store-button" type="submit">Appliquer</button>
        </form>

        <div class="store-results-heading">
            <h2>Catalogue</h2>
            <span><?= (int) $totalProducts ?> produit<?= $totalProducts > 1 ? 's' : '' ?></span>
        </div>
        <?php if ($products === []): ?>
            <p class="store-empty">Aucun produit ne correspond à votre recherche.</p>
        <?php else: ?>
            <div class="store-grid">
                <?php foreach ($products as $product): ?>
                    <article class="store-product-card">
                        <div class="store-product-mark" aria-hidden="true"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr((string) $product['nom'], 0, 1, 'UTF-8') : substr((string) $product['nom'], 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                        <p class="store-product-category"><?= htmlspecialchars((string) ($product['categorie_nom'] ?? 'Sans catégorie'), ENT_QUOTES, 'UTF-8') ?></p>
                        <h3><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="store-product-description"><?= htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="store-product-bottom">
                            <strong><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</strong>
                            <span class="<?= (int) $product['quantite_disponible'] > 0 ? 'stock-available' : 'stock-empty' ?>">
                                <?= (int) $product['quantite_disponible'] > 0 ? (int) $product['quantite_disponible'] . ' disponible(s)' : 'Rupture de stock' ?>
                            </span>
                        </div>
                        <a class="store-button store-button-secondary" href="/boutique/produit/<?= (int) $product['id'] ?>">Voir le détail</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <nav class="store-pagination" aria-label="Pagination">
                <?php for ($page = 1; $page <= $totalPages; $page++): ?>
                    <a class="<?= $page === (int) $currentPage ? 'is-current' : '' ?>"
                       href="/boutique?<?= http_build_query(['search' => $search, 'category' => $categoryId, 'sort' => $sort, 'direction' => $direction, 'page' => $page]) ?>"
                       <?= $page === (int) $currentPage ? 'aria-current="page"' : '' ?>><?= $page ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
