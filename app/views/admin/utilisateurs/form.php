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
    <div class="shell">
        <?php $activePage = 'utilisateurs'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
        <?php include __DIR__ . '/../partials/header.php'; ?>
        <main class="main admin-main" id="main">
            <div class="page-heading"><div><p class="auth-eyebrow">Administration</p><h1><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1></div></div>
            <?php if (!empty($error)): ?>
                <p class="auth-error" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <section class="data-card">
                <form class="user-form" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="user-form-heading">
                        <h2>Informations du compte</h2>
                        <p>Renseignez les informations et les accès de cet utilisateur.</p>
                    </div>
                    <div class="user-form-grid">
                        <div class="user-form-field">
                            <label for="prenom">Prénom</label>
                            <input id="prenom" name="prenom" value="<?= htmlspecialchars((string) ($user['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required maxlength="100" autocomplete="given-name">
                        </div>
                        <div class="user-form-field">
                            <label for="nom">Nom</label>
                            <input id="nom" name="nom" value="<?= htmlspecialchars((string) ($user['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required maxlength="100" autocomplete="family-name">
                        </div>
                        <div class="user-form-field user-form-field-wide">
                            <label for="email">Adresse e-mail</label>
                            <input id="email" name="email" type="email" value="<?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required maxlength="254" autocomplete="email">
                        </div>
                        <div class="user-form-field">
                            <label for="role">Rôle</label>
                            <select id="role" name="role" required>
                                <option value="employe" <?= ($user['role'] ?? 'employe') === 'employe' ? 'selected' : '' ?>>Employé</option>
                                <option value="gestionnaire" <?= ($user['role'] ?? '') === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                                <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                            </select>
                        </div>
                        <div class="user-form-field">
                            <label for="actif">Statut du compte</label>
                            <select id="actif" name="actif" required>
                                <option value="1" <?= (int) ($user['actif'] ?? 1) === 1 ? 'selected' : '' ?>>Actif</option>
                                <option value="0" <?= isset($user['actif']) && (int) $user['actif'] === 0 ? 'selected' : '' ?>>Inactif</option>
                            </select>
                        </div>
                        <div class="user-form-field user-form-field-wide">
                            <label for="password"><?= $userId === null ? 'Mot de passe' : 'Nouveau mot de passe (facultatif)' ?></label>
                            <input id="password" name="password" type="password" minlength="8" maxlength="1024" autocomplete="new-password" <?= $userId === null ? 'required' : '' ?>>
                            <small><?= $userId === null ? '8 caractères minimum.' : 'Laissez vide pour conserver le mot de passe actuel.' ?></small>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="button-primary" type="submit">Enregistrer</button>
                        <a class="button-secondary" href="<?= $userId === null ? '/utilisateurs' : '/utilisateurs/' . (int) $userId ?>">Annuler</a>
                    </div>
                </form>
            </section>
        </main>
        </div>
    </div>
</body>
</html>
