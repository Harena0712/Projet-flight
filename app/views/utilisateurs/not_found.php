<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateur introuvable - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <div class="shell">
        <?php $activePage = 'utilisateurs'; include __DIR__ . '/../sidebar.php'; ?>
        <div class="content">
        <main class="main admin-main" id="main">
            <?php include __DIR__ . '/../breadcrumb.php'; ?>
            <section class="data-card">
                <h1>Utilisateur introuvable</h1>
                <p class="empty-state">Cet utilisateur n’existe pas ou a été supprimé.</p>
                <a class="button-primary" href="/utilisateurs">Retour à la liste</a>
            </section>
        </main>
        </div>
    </div>
</body>
</html>
