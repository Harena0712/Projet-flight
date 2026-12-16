<?php
$userName = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
$userInitials = '';
foreach ([$user['prenom'], $user['nom']] as $namePart) {
    $namePart = trim((string) $namePart);
    if ($namePart === '') {
        continue;
    }

    $initial = function_exists('mb_substr')
        ? mb_substr($namePart, 0, 1, 'UTF-8')
        : (preg_match('/^./u', $namePart, $matches) === 1 ? $matches[0] : substr($namePart, 0, 1));
    $userInitials .= function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
}
$userInitials = $userInitials !== '' ? $userInitials : 'U';
$roleLabels = ['admin' => 'Administrateur', 'gestionnaire' => 'Gestionnaire', 'employe' => 'Employé'];
$emailIsVerified = !empty($user['email_verified_at']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiche utilisateur - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page user-profile-page">
    <div class="shell">
        <?php $activePage = 'utilisateurs'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
        <?php include __DIR__ . '/../partials/header.php'; ?>
        <main class="main admin-main" id="main">
            <div class="page-heading user-profile-heading">
                <div>
                    <p class="auth-eyebrow">Administration / Utilisateurs</p>
                    <h1>Fiche utilisateur</h1>
                    <p class="user-profile-subtitle">Consultez les informations du compte et son état de vérification.</p>
                </div>
                <div class="page-heading-actions">
                    <a class="button-secondary" href="/utilisateurs">Retour à la liste</a>
                    <a class="button-primary" href="/utilisateurs/<?= (int) $user['id'] ?>/modifier">Modifier le compte</a>
                </div>
            </div>
            <?php if (!empty($notice)): ?>
                <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (!empty($_SESSION['pending_email_test_link'])): ?>
                <p class="auth-success" role="status">
                    Lien de test local :
                    <a href="<?= htmlspecialchars((string) $_SESSION['pending_email_test_link'], ENT_QUOTES, 'UTF-8') ?>">confirmer la nouvelle adresse e-mail</a>
                </p>
                <?php unset($_SESSION['pending_email_test_link']); ?>
            <?php endif; ?>

            <section class="data-card user-profile-card" aria-label="Informations de l'utilisateur">
                <header class="user-profile-hero">
                    <span class="user-profile-avatar" aria-hidden="true"><?= htmlspecialchars($userInitials, ENT_QUOTES, 'UTF-8') ?></span>
                    <div class="user-profile-identity">
                        <p class="user-profile-caption">Profil utilisateur</p>
                        <h2><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="user-profile-badges" aria-label="Statut du compte">
                        <span class="user-profile-badge user-profile-role"><?= htmlspecialchars($roleLabels[$user['role']] ?? 'Inconnu', ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="user-profile-badge <?= (int) $user['actif'] === 1 ? 'is-enabled' : 'is-disabled' ?>">
                            <?= (int) $user['actif'] === 1 ? 'Compte actif' : 'Compte inactif' ?>
                        </span>
                        <span class="user-profile-badge <?= $emailIsVerified ? 'is-enabled' : 'is-disabled' ?>">
                            <?= $emailIsVerified ? 'E-mail vérifié' : 'E-mail non vérifié' ?>
                        </span>
                    </div>
                </header>

                <?php if (!empty($user['email_en_attente'])): ?>
                    <div class="user-profile-pending-email" role="status">
                        <strong>Changement d’adresse en attente</strong>
                        <span><?= htmlspecialchars($user['email_en_attente'], ENT_QUOTES, 'UTF-8') ?></span>
                        <small>L’adresse actuelle reste utilisée jusqu’à la vérification de la nouvelle.</small>
                    </div>
                <?php endif; ?>

                <div class="user-profile-grid">
                    <section class="user-profile-group">
                        <h3>Coordonnées</h3>
                        <dl class="user-profile-fields">
                            <div class="user-profile-field">
                                <dt>Adresse e-mail</dt>
                                <dd><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <?php if ($emailIsVerified): ?>
                                <div class="user-profile-field">
                                    <dt>E-mail vérifié le</dt>
                                    <dd><?= htmlspecialchars((string) $user['email_verified_at'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>
                    </section>

                    <section class="user-profile-group">
                        <h3>Accès au compte</h3>
                        <dl class="user-profile-fields">
                            <div class="user-profile-field">
                                <dt>Rôle attribué</dt>
                                <dd><?= htmlspecialchars($roleLabels[$user['role']] ?? 'Inconnu', ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div class="user-profile-field">
                                <dt>État du compte</dt>
                                <dd><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="user-profile-group">
                        <h3>Préférences</h3>
                        <dl class="user-profile-fields">
                            <div class="user-profile-field">
                                <dt>Langue</dt>
                                <dd><?= htmlspecialchars((string) $user['langue'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div class="user-profile-field">
                                <dt>Notifications</dt>
                                <dd><?= (int) $user['notifications_actives'] === 1 ? 'Activées' : 'Désactivées' ?></dd>
                            </div>
                        </dl>
                    </section>

                    <section class="user-profile-group">
                        <h3>Historique du compte</h3>
                        <dl class="user-profile-fields">
                            <div class="user-profile-field">
                                <dt>Créé le</dt>
                                <dd><?= htmlspecialchars((string) ($user['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div class="user-profile-field">
                                <dt>Dernière modification</dt>
                                <dd><?= htmlspecialchars((string) ($user['updated_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                        </dl>
                    </section>
                </div>
                <footer class="user-profile-footer">
                    <span>Identifiant utilisateur <strong>#<?= (int) $user['id'] ?></strong></span>
                    <a class="text-link" href="/utilisateurs">Retour à la liste des utilisateurs</a>
                </footer>
            </section>
        </main>
        </div>
    </div>
</body>
</html>
