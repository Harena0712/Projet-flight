<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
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
                    <div><p class="auth-eyebrow">Gestion des produits</p><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div>
                </div>
                <?php if (!empty($error)): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <section class="data-card">
                    <form class="user-form" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-form-heading">
                            <h2>Informations du produit</h2>
                            <p>Renseignez le produit, sa catégorie et les informations de stock.</p>
                        </div>
                        <div class="user-form-grid">
                            <div class="user-form-field user-form-field-wide">
                                <label for="product-name">Nom du produit</label>
                                <input id="product-name" name="nom" value="<?= htmlspecialchars((string) ($product['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="150" required>
                            </div>
                            <div class="user-form-field user-form-field-wide">
                                <label for="product-description">Description</label>
                                <textarea id="product-description" name="description" maxlength="2000"><?= htmlspecialchars((string) ($product['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div class="user-form-field user-form-field-wide">
                                <label for="product-category">Catégorie</label>
                                <select id="product-category" name="categorie_id" required>
                                    <option value="">Choisir une catégorie</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= (int) $category['id'] ?>" <?= (string) ($product['categorie_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['nom'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($categories === []): ?>
                                    <small>Aucune catégorie n’est disponible. Créez d’abord une catégorie.</small>
                                <?php endif; ?>
                            </div>
                            <div class="user-form-field">
                                <label for="product-price">Prix unitaire (Ar)</label>
                                <input id="product-price" name="prix" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string) ($product['prix'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="user-form-field">
                                <label for="product-quantity">Quantité disponible</label>
                                <input id="product-quantity" name="quantite" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($product['quantite'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="user-form-field">
                                <label for="product-threshold">Seuil minimum</label>
                                <input id="product-threshold" name="seuil_minimum" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($product['seuil_minimum'] ?? '5'), ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button-primary" type="submit">Enregistrer</button>
                            <a class="button-secondary" href="<?= isset($product['id']) ? '/produits/' . (int) $product['id'] : '/produits' ?>">Annuler</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
