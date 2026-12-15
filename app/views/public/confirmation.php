<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Commande confirmée - EasyStock</title>
    <link rel="stylesheet" href="/css/storefront.css">
</head>
<body class="store-page">
    <?php $cartCount = 0; include __DIR__ . '/partials/nav.php'; ?>
    <main class="store-container store-confirmation">
        <div class="store-confirmation-icon" aria-hidden="true">✓</div>
        <p class="store-eyebrow">Commande transmise</p>
        <h1>Merci pour votre commande !</h1>
        <p>Votre commande a été enregistrée et transmise à notre équipe.</p>
        <p class="store-order-reference">Référence : <strong><?= htmlspecialchars($reference, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <a class="store-button" href="/boutique">Retourner à la boutique</a>
    </main>
</body>
</html>
