<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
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
                    <div>
                        <p class="auth-eyebrow">Fiche produit · REF-<?= (int) $product['id'] ?></p>
                        <h1><?= htmlspecialchars($product['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                    <a class="button-primary" href="/produits/<?= (int) $product['id'] ?>/modifier">Modifier le produit</a>
                </div>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php
                $quantity = (int) $product['quantite'];
                $threshold = (int) $product['seuil_minimum'];
                $stockLabel = $quantity === 0 ? 'Rupture' : ($quantity <= $threshold ? 'Stock faible' : 'Disponible');
                $stockClass = $quantity === 0 ? 'red' : ($quantity <= $threshold ? 'amber' : 'green');
                ?>
                <section class="data-card user-details">
                    <dl>
                        <dt>Référence</dt><dd>REF-<?= (int) $product['id'] ?></dd>
                        <dt>Catégorie</dt><dd><?= htmlspecialchars((string) ($product['categorie_nom'] ?? 'Catégorie supprimée'), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Description</dt><dd><?= nl2br(htmlspecialchars((string) ($product['description'] ?? 'Aucune description.'), ENT_QUOTES, 'UTF-8')) ?></dd>
                        <dt>Prix unitaire</dt><dd><?= number_format((float) $product['prix'], 0, ',', ' ') ?> Ar</dd>
                        <dt>Quantité disponible</dt><dd><?= $quantity ?></dd>
                        <dt>Seuil minimum</dt><dd><?= $threshold ?></dd>
                        <dt>État du stock</dt><dd><span class="tag <?= $stockClass ?>"><?= $stockLabel ?></span></dd>
                        <dt>Créé le</dt><dd><?= htmlspecialchars((string) ($product['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Dernière modification</dt><dd><?= htmlspecialchars((string) ($product['updated_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                    </dl>
                    <a class="text-link" href="/produits">Retour à la liste</a>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
