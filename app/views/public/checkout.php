<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Valider la commande - EasyStock</title>
    <link rel="stylesheet" href="/css/storefront.css">
</head>
<body class="store-page">
    <?php include __DIR__ . '/partials/nav.php'; ?>
    <main class="store-container">
        <a class="store-back-link" href="/panier">← Retour au panier</a>
        <section class="store-checkout-layout">
            <div class="store-panel">
                <p class="store-eyebrow">Dernière étape</p>
                <h1>Vos coordonnées</h1>
                <p>Ces informations seront utilisées pour organiser la livraison de votre commande.</p>
                <?php if (!empty($error)): ?><p class="store-alert store-alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <form class="store-checkout-form" method="post" action="/commande/valider">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="checkout_nonce" value="<?= htmlspecialchars($checkoutNonce, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" value="<?= htmlspecialchars((string) ($input['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="100" autocomplete="given-name" required>
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" value="<?= htmlspecialchars((string) ($input['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="100" autocomplete="family-name" required>
                    <label for="telephone">Numéro de téléphone</label>
                    <input id="telephone" name="telephone" type="tel" value="<?= htmlspecialchars((string) ($input['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="30" autocomplete="tel" required>
                    <label for="adresse">Adresse (logement)</label>
                    <textarea id="adresse" name="adresse" rows="4" maxlength="500" autocomplete="street-address" required><?= htmlspecialchars((string) ($input['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    <button class="store-button" type="submit">Valider la commande</button>
                </form>
            </div>
            <aside class="store-panel store-order-summary">
                <h2>Récapitulatif</h2>
                <?php foreach ($items as $item): ?>
                    <div class="store-summary-row">
                        <span><?= htmlspecialchars($item['product']['nom'], ENT_QUOTES, 'UTF-8') ?> × <?= (int) $item['quantity'] ?></span>
                        <strong><?= number_format((float) $item['subtotal'], 0, ',', ' ') ?> Ar</strong>
                    </div>
                <?php endforeach; ?>
                <div class="store-cart-summary"><span>Total</span><strong><?= number_format((float) $total, 0, ',', ' ') ?> Ar</strong></div>
            </aside>
        </section>
    </main>
</body>
</html>
