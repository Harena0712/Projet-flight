<?php
$formLines = $formData['lignes'] !== [] ? $formData['lignes'] : [['produit_id' => '', 'quantite' => '1']];
$renderProductOptions = static function ($selectedId) use ($produits): void {
    echo '<option value="">Choisir un produit</option>';
    foreach ($produits as $produit) {
        $id = (int) $produit['id'];
        $selected = (string) $selectedId === (string) $id ? ' selected' : '';
        $price = number_format((float) $produit['prix'], 2, '.', '');
        echo '<option value="' . $id . '"' . $selected . ' data-price="' . $price . '">'
            . htmlspecialchars($produit['nom'] . ' — stock : ' . (int) $produit['quantite'], ENT_QUOTES, 'UTF-8')
            . '</option>';
    }
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle commande - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'commandes'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Approvisionnement</p>
                        <h1>Réceptionner une commande</h1>
                        <p>L’enregistrement valide immédiatement la réception : le stock est augmenté et un mouvement d’entrée est créé pour chaque produit.</p>
                    </div>
                    <a class="button-secondary" href="/commandes">Retour aux commandes</a>
                </div>

                <?php if ($inputError !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card">
                    <form class="user-form" action="/commandes" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-form-grid">
                            <div class="user-form-field user-form-field-wide">
                                <label for="order-supplier">Fournisseur</label>
                                <input id="order-supplier" name="fournisseur" list="supplier-options"
                                    maxlength="100" required autocomplete="off"
                                    value="<?= htmlspecialchars($formData['fournisseur'], ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="Sélectionner ou saisir un fournisseur">
                                <datalist id="supplier-options">
                                    <?php foreach ($fournisseurs as $fournisseur): ?>
                                        <option value="<?= htmlspecialchars($fournisseur['nom'], ENT_QUOTES, 'UTF-8') ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                                <small>Un nouveau nom sera ajouté automatiquement à la liste des fournisseurs.</small>
                            </div>
                            <div class="user-form-field user-form-field-wide">
                                <label for="order-comment">Commentaire <span>(facultatif)</span></label>
                                <textarea id="order-comment" name="commentaire" maxlength="1000" rows="3"><?= htmlspecialchars($formData['commentaire'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </div>

                        <div class="order-lines-heading">
                            <div>
                                <h2>Produits reçus</h2>
                                <p>Indiquez le produit et la quantité réellement réceptionnée.</p>
                            </div>
                            <button class="button-secondary" id="add-order-line" type="button" <?= $produits === [] ? 'disabled' : '' ?>>+ Ajouter une ligne</button>
                        </div>

                        <?php if ($produits === []): ?>
                            <p class="auth-error" role="alert">Aucun produit actif n’est disponible. Ajoutez d’abord un produit dans <a href="/stock">le stock</a>.</p>
                        <?php endif; ?>

                        <div id="order-lines" class="order-lines">
                            <?php foreach ($formLines as $index => $line): ?>
                                <div class="order-line-row">
                                    <div class="user-form-field">
                                        <label for="order-product-<?= (int) $index ?>">Produit</label>
                                        <select id="order-product-<?= (int) $index ?>" name="lignes[<?= (int) $index ?>][produit_id]" required>
                                            <?php $renderProductOptions($line['produit_id'] ?? ''); ?>
                                        </select>
                                    </div>
                                    <div class="user-form-field order-quantity-field">
                                        <label for="order-quantity-<?= (int) $index ?>">Quantité reçue</label>
                                        <input id="order-quantity-<?= (int) $index ?>" type="number"
                                            name="lignes[<?= (int) $index ?>][quantite]" min="1" step="1" required
                                            value="<?= htmlspecialchars((string) ($line['quantite'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                    <div class="user-form-field order-price-field">
                                        <label for="order-price-<?= (int) $index ?>">Prix unitaire (Ar)</label>
                                        <input id="order-price-<?= (int) $index ?>" type="number"
                                            name="lignes[<?= (int) $index ?>][prix_unitaire]" min="0" step="0.01" required
                                            value="<?= htmlspecialchars((string) ($line['prix_unitaire'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                    <button class="button-secondary remove-order-line" type="button" aria-label="Retirer cette ligne">Retirer</button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <template id="order-line-template">
                            <div class="order-line-row">
                                <div class="user-form-field">
                                    <label for="order-product-__INDEX__">Produit</label>
                                    <select id="order-product-__INDEX__" name="lignes[__INDEX__][produit_id]" required>
                                        <?php $renderProductOptions(''); ?>
                                    </select>
                                </div>
                                <div class="user-form-field order-quantity-field">
                                    <label for="order-quantity-__INDEX__">Quantité reçue</label>
                                    <input id="order-quantity-__INDEX__" type="number" name="lignes[__INDEX__][quantite]"
                                        min="1" step="1" value="1" required>
                                </div>
                                <div class="user-form-field order-price-field">
                                    <label for="order-price-__INDEX__">Prix unitaire (Ar)</label>
                                    <input id="order-price-__INDEX__" type="number" name="lignes[__INDEX__][prix_unitaire]"
                                        min="0" step="0.01" value="0.00" required>
                                </div>
                                <button class="button-secondary remove-order-line" type="button" aria-label="Retirer cette ligne">Retirer</button>
                            </div>
                        </template>

                        <div class="order-total" aria-live="polite">
                            <span>Total de la commande</span>
                            <strong id="order-total">0,00 Ar</strong>
                        </div>

                        <div class="form-actions">
                            <button class="button-primary" type="submit" <?= $produits === [] ? 'disabled' : '' ?>>Enregistrer et ajouter au stock</button>
                            <a class="button-secondary" href="/commandes">Annuler</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
    <script src="/js/commandes.js" defer></script>
</body>
</html>
