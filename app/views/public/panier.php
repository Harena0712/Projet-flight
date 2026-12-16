<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Votre panier - EasyStock</title>
    <link rel="stylesheet" href="/css/storefront.css">
</head>
<body class="store-page">
    <?php include __DIR__ . '/partials/nav.php'; ?>
    <main class="store-container">
        <div class="store-page-heading"><div><p class="store-eyebrow">Votre sélection</p><h1>Panier</h1></div><a class="store-back-link" href="/boutique">Continuer les achats</a></div>
        <?php if (!empty($error)): ?><p class="store-alert store-alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if (!empty($notice)): ?><p class="store-alert store-alert-success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($items === []): ?>
            <p class="store-empty">Votre panier est vide. Parcourez le catalogue pour sélectionner des produits.</p>
            <a class="store-button" href="/boutique">Voir les produits</a>
        <?php else: ?>
            <form method="post" action="/panier/mettre-a-jour">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="store-cart-table">
                    <?php foreach ($items as $item): ?>
                        <div class="store-cart-row">
                            <div>
                                <?php if ($item['product']): ?>
                                    <a class="store-cart-title" href="/boutique/produit/<?= (int) $item['id'] ?>"><?= htmlspecialchars($item['product']['nom'], ENT_QUOTES, 'UTF-8') ?></a>
                                    <span><?= number_format((float) $item['product']['prix'], 0, ',', ' ') ?> Ar l’unité</span>
                                    <span>Stock disponible : <?= (int) $item['product']['quantite_disponible'] ?></span>
                                <?php else: ?>
                                    <strong>Produit indisponible</strong>
                                    <span>Supprimez cet article pour continuer.</span>
                                <?php endif; ?>
                            </div>
                            <label>Quantité
                                <input type="number" name="quantites[<?= (int) $item['id'] ?>]" min="0"
                                    max="<?= $item['product'] ? (int) $item['product']['quantite_disponible'] : 0 ?>"
                                    value="<?= (int) $item['quantity'] ?>" <?= $item['product'] ? '' : 'disabled' ?>>
                            </label>
                            <strong><?= number_format((float) $item['subtotal'], 0, ',', ' ') ?> Ar</strong>
                            <button class="store-link-button" type="submit" form="remove-<?= (int) $item['id'] ?>">Supprimer</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="store-cart-summary">
                    <span>Total estimé</span><strong><?= number_format((float) $total, 0, ',', ' ') ?> Ar</strong>
                </div>
                <div class="store-actions">
                    <button class="store-button store-button-secondary" type="submit">Mettre à jour</button>
                    <a class="store-button" href="/commande/coordonnees">Continuer vers les coordonnées</a>
                </div>
            </form>
            <?php foreach ($items as $item): ?>
                <form id="remove-<?= (int) $item['id'] ?>" method="post" action="/panier/supprimer/<?= (int) $item['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
