<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - EasyStock</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <?php if ($role === 'admin'): ?>
        <div class="admin-layout">
            <?php $activePage = 'dashboard'; include __DIR__ . '/admin_sidebar.php'; ?>
            <main class="admin-main">
                <?php
                    $breadcrumbs = [['label' => 'Tableau de bord', 'url' => '/dashboard']];
                    include __DIR__ . '/breadcrumb.php';
                ?>
                <header class="dashboard-header">
                    <a class="dashboard-brand" href="/dashboard">EasyStock</a>
                    <span><?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?></span>
                </header>
                <?php if (!empty($error)): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <section class="dashboard-card">
                    <p class="auth-eyebrow">EasyStock</p>
                    <h1>Tableau de bord</h1>
                    <p>Vous êtes connecté à votre espace de gestion.</p>
                </section>
            </main>
        </div>
    <?php else: ?>
        <header class="dashboard-header">
            <a class="dashboard-brand" href="/dashboard">EasyStock</a>
            <div class="dashboard-account">
                <span><?= htmlspecialchars((string) $email, ENT_QUOTES, 'UTF-8') ?></span>
                <form action="/deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="dashboard-logout">Se déconnecter</button>
                </form>
            </div>
        </header>
        <main class="dashboard-content">
            <?php if (!empty($error)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <nav class="breadcrumb" aria-label="Fil d’Ariane">
                <a href="/connexion">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Tableau de bord</span>
            </nav>
            <section class="dashboard-card">
                <p class="auth-eyebrow">EasyStock</p>
                <h1>Tableau de bord</h1>
                <p>Vous êtes connecté à votre espace de gestion.</p>
            </section>
        </main>
    <?php endif; ?>
</body>
</html>