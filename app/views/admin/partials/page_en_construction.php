<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/header.php'; ?>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        <p class="eyebrow"><?= ($_SESSION['auth_user']['role'] ?? '') === 'admin' ? 'Administration' : 'Espace employé' ?></p>
                        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p>Cette page sera disponible prochainement.</p>
                    </div>
                </div>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Page en construction</h2>
                    </div>
                    <div class="pad">
                        <p>La fonctionnalité n’est pas encore disponible.</p>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
