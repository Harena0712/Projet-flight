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
        <?php $activePage = 'categories'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Administration</p>
                        <h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                </div>

                <?php if ($error !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card">
                    <form class="user-form" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-form-heading">
                            <h2>Informations de la catégorie</h2>
                            <p>Renseignez le nom et la description de la catégorie.</p>
                        </div>
                        <div class="user-form-grid">
                            <div class="user-form-field user-form-field-wide">
                                <label for="category-name">Nom</label>
                                <input id="category-name" name="nom"
                                    value="<?= htmlspecialchars((string) ($category['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                    maxlength="100" required autofocus>
                            </div>
                            <div class="user-form-field user-form-field-wide">
                                <label for="category-description">Description</label>
                                <textarea id="category-description" name="description"
                                    maxlength="1000" rows="5"><?= htmlspecialchars((string) ($category['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                                <small>1 000 caractères maximum.</small>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button-primary" type="submit">Enregistrer</button>
                            <a class="button-secondary" href="/categories">Annuler</a>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
