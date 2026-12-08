<?php
$activePage = 'not-found';
$backUrl = !empty($isAuthenticated) ? '/dashboard' : '/connexion';
$backLabel = !empty($isAuthenticated) ? 'Retour au tableau de bord' : 'Retour à la connexion';
$message = $message ?? 'La page demandée n’existe pas ou a été déplacée.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell <?= empty($isAuthenticated) ? 'public-error-shell' : '' ?>">
        <?php if (!empty($isAuthenticated)): ?>
            <?php include __DIR__ . '/../partials/sidebar.php'; ?>
        <?php endif; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main not-found-main" id="main">
                <section class="panel not-found-panel" aria-labelledby="not-found-title">
                    <div class="pad not-found-content">
                        <p class="eyebrow">Erreur 404</p>
                        <h1 id="not-found-title">Page introuvable</h1>
                        <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                        <a class="button primary" href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($backLabel, ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
