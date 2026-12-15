<?php
$profileInput = $profileInput ?? [];
$profileValue = static function (string $field) use ($profileInput, $user): string {
    return htmlspecialchars((string) ($profileInput[$field] ?? $user[$field] ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'profil'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div><p class="auth-eyebrow">Compte</p><h1>Mon profil et mes paramètres</h1></div>
                </div>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (!empty($_SESSION['pending_email_test_link'])): ?>
                    <p class="auth-success">Lien de test local : <a href="<?= htmlspecialchars((string) $_SESSION['pending_email_test_link'], ENT_QUOTES, 'UTF-8') ?>">confirmer la nouvelle adresse</a></p>
                    <?php unset($_SESSION['pending_email_test_link']); ?>
                <?php endif; ?>

                <div class="profile-grid">
                    <section class="data-card">
                        <form class="user-form" action="/profil/informations" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="user-form-heading">
                                <h2>Mon profil</h2>
                                <p>Modifiez votre nom et votre adresse e-mail.</p>
                            </div>
                            <?php if (!empty($profileError)): ?>
                                <p class="auth-error" role="alert"><?= htmlspecialchars($profileError, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <div class="user-form-grid">
                                <div class="user-form-field">
                                    <label for="profile-prenom">Prénom</label>
                                    <input id="profile-prenom" name="prenom" value="<?= $profileValue('prenom') ?>" maxlength="100" autocomplete="given-name" required>
                                </div>
                                <div class="user-form-field">
                                    <label for="profile-nom">Nom</label>
                                    <input id="profile-nom" name="nom" value="<?= $profileValue('nom') ?>" maxlength="100" autocomplete="family-name" required>
                                </div>
                                <div class="user-form-field user-form-field-wide">
                                    <label for="profile-email">Adresse e-mail</label>
                                    <input id="profile-email" name="email" type="email" value="<?= $profileValue('email') ?>" maxlength="254" autocomplete="email" required>
                                    <?php if (!empty($user['email_en_attente'])): ?>
                                        <small>Nouvelle adresse en attente de confirmation : <?= htmlspecialchars($user['email_en_attente'], ENT_QUOTES, 'UTF-8') ?>. L’adresse actuelle reste utilisée jusque-là.</small>
                                        <a class="text-link" href="/verification-email/renvoyer">Renvoyer le lien de vérification</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="form-actions">
                                <button class="button-primary" type="submit">Enregistrer le profil</button>
                            </div>
                        </form>
                    </section>

                    <section class="data-card">
                        <form class="user-form" action="/profil/parametres" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="user-form-heading">
                                <h2>Paramètres</h2>
                                <p>Choisissez vos préférences de compte.</p>
                            </div>
                            <?php if (!empty($preferencesError)): ?>
                                <p class="auth-error" role="alert"><?= htmlspecialchars($preferencesError, ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <div class="user-form-grid">
                                <div class="user-form-field user-form-field-wide">
                                    <label for="profile-language">Langue préférée</label>
                                    <select id="profile-language" name="langue" required>
                                        <option value="fr" <?= ($user['langue'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Français</option>
                                        <option value="en" <?= ($user['langue'] ?? '') === 'en' ? 'selected' : '' ?>>English</option>
                                        <option value="mg" <?= ($user['langue'] ?? '') === 'mg' ? 'selected' : '' ?>>Malagasy</option>
                                    </select>
                                </div>
                                <div class="user-form-field user-form-field-wide">
                                    <label for="profile-notifications">Notifications</label>
                                    <select id="profile-notifications" name="notifications_actives" required>
                                        <option value="1" <?= (int) ($user['notifications_actives'] ?? 1) === 1 ? 'selected' : '' ?>>Activées</option>
                                        <option value="0" <?= (int) ($user['notifications_actives'] ?? 1) === 0 ? 'selected' : '' ?>>Désactivées</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-actions">
                                <button class="button-primary" type="submit">Enregistrer les paramètres</button>
                            </div>
                        </form>
                    </section>
                </div>

                <section class="data-card profile-password">
                    <form class="user-form" action="/profil/mot-de-passe" method="post" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-form-heading">
                            <h2>Changer le mot de passe</h2>
                            <p>Confirmez votre mot de passe actuel avant d’en choisir un nouveau.</p>
                        </div>
                        <?php if (!empty($passwordError)): ?>
                            <p class="auth-error" role="alert"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="user-form-grid">
                            <div class="user-form-field user-form-field-wide">
                                <label for="current-password">Mot de passe actuel</label>
                                <input id="current-password" name="mot_de_passe_actuel" type="password" autocomplete="off" readonly data-manual-entry required>
                            </div>
                            <div class="user-form-field">
                                <label for="new-password">Nouveau mot de passe</label>
                                <input id="new-password" name="nouveau_mot_de_passe" type="password" minlength="8" maxlength="1024" autocomplete="new-password" required>
                                <small>8 caractères minimum.</small>
                            </div>
                            <div class="user-form-field">
                                <label for="confirm-password">Confirmer le nouveau mot de passe</label>
                                <input id="confirm-password" name="confirmation_mot_de_passe" type="password" minlength="8" maxlength="1024" autocomplete="new-password" required>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button-primary" type="submit">Modifier le mot de passe</button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
