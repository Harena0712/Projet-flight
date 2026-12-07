<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail utilisateur - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <div class="shell">
        <?php $activePage = 'utilisateurs'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
        <?php include __DIR__ . '/../partials/header.php'; ?>
        <main class="main admin-main" id="main">
            <div class="page-heading">
                <div><p class="auth-eyebrow">Fiche utilisateur</p><h1><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom'], ENT_QUOTES, 'UTF-8') ?></h1></div>
                <a class="button-primary" href="/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier</a>
            </div>
            <?php if (!empty($notice)): ?>
                <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <section class="data-card user-details">
                <dl>
                    <dt>Adresse e-mail</dt><dd><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Rôle</dt><dd><?= $user['role'] === 'admin' ? 'Administrateur' : 'Employé' ?></dd>
                    <dt>Statut</dt><dd><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></dd>
                    <dt>Langue</dt><dd><?= htmlspecialchars($user['langue'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Notifications</dt><dd><?= (int) $user['notifications_actives'] === 1 ? 'Activées' : 'Désactivées' ?></dd>
                    <dt>Créé le</dt><dd><?= htmlspecialchars((string) ($user['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Dernière modification</dt><dd><?= htmlspecialchars((string) ($user['updated_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                </dl>
                <a class="text-link" href="/utilisateurs">Retour à la liste</a>
            </section>
        </main>
        </div>
    </div>
</body>
</html>
