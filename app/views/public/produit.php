<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $product ? htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') . ' - EasyStock' : 'Produit introuvable - EasyStock' ?></title>
    <link rel="stylesheet" href="/css/storefront.css">
</head>
<body class="store-page">
    <?php include __DIR__ . '/partials/nav.php'; ?>
    <main class="store-container store-detail-container">
        <a class="store-back-link" href="/boutique">← Retour au catalogue</a>
        <?php if (!empty($error)): ?><p class="store-alert store-alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($product): ?>
            <article class="store-detail">
                <div class="store-detail-mark" aria-hidden="true"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr((string) $product['nom'], 0, 1, 'UTF-8') : substr((string) $product['nom'], 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <p class="store-product-category"><?= htmlspecialchars((string) ($product['categorie_nom'] ?? 'Sans catégorie'), ENT_QUOTES, 'UTF-8') ?></p>
                    <h1><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="store-detail-description"><?= nl2br(htmlspecialchars((string) ($product['description'] ?? 'Aucune description.'), ENT_QUOTES, 'UTF-8')) ?></p>
                    <p class="store-detail-price"><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</p>
                    <p class="<?= (int) $product['quantite_disponible'] > 0 ? 'stock-available' : 'stock-empty' ?>">
                        <?= (int) $product['quantite_disponible'] > 0 ? (int) $product['quantite_disponible'] . ' article(s) disponible(s)' : 'Actuellement indisponible' ?>
                    </p>
                    <?php if ((int) $product['quantite_disponible'] > 0): ?>
                        <form class="store-add-form" method="post" action="/boutique/produit/<?= (int) $product['id'] ?>/ajouter">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <label for="quantite">Quantité</label>
                            <input id="quantite" type="number" name="quantite" min="1" max="<?= (int) $product['quantite_disponible'] ?>" value="1" required>
                            <button class="store-button" type="submit">Ajouter au panier</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endif; ?>
    </main>
</body>
</html>
