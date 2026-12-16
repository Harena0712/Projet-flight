<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Postuler - EasyStock</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-intro">
            <a class="auth-brand" href="/boutique"><span class="auth-brand-icon" aria-hidden="true">E</span><span><strong>EasyStock</strong><small>Rejoindre l’équipe</small></span></a>
            <div class="auth-presentation">
                <p class="auth-eyebrow">Candidature</p>
                <h1>Rejoignez <span>notre équipe</span></h1>
                <p class="auth-description">Chaque inscription reçoit le rôle employé par défaut. Confirmez votre adresse e-mail pour activer votre compte ; aucune approbation par un administrateur n’est nécessaire.</p>
            </div>
            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>
        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <h2>Créer une candidature</h2>
                <p class="auth-form-subtitle">Confirmez votre adresse e-mail après l’inscription.</p>
                <?php if (!empty($error)): ?><p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($notice)): ?><p class="auth-success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($testLink)): ?>
                    <p class="auth-success">Lien de test local : <a href="<?= htmlspecialchars($testLink, ENT_QUOTES, 'UTF-8') ?>">confirmer l’adresse</a></p>
                <?php endif; ?>
                <form action="/inscription" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" name="prenom" value="<?= htmlspecialchars((string) ($input['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="100" autocomplete="given-name" required>
                    <label for="nom">Nom</label>
                    <input id="nom" name="nom" value="<?= htmlspecialchars((string) ($input['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="100" autocomplete="family-name" required>
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars((string) ($input['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="254" autocomplete="email" required>
                    <label for="password">Mot de passe</label>
                    <input id="password" name="password" type="password" minlength="8" maxlength="1024" autocomplete="new-password" aria-describedby="password-match-message" required>
                    <label for="password-confirmation">Confirmer le mot de passe</label>
                    <input id="password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="1024" autocomplete="new-password" aria-describedby="password-match-message" required>
                    <p id="password-match-message" class="auth-error" role="alert" aria-live="polite" hidden></p>
                    <button type="submit">Envoyer ma candidature</button>
                </form>
                <a class="auth-secondary-link" href="/verification-email/renvoyer">J’ai déjà une candidature : renvoyer le lien</a>
                <a class="auth-secondary-link" href="/connexion">Déjà membre ? Se connecter</a>
            </div>
        </section>
    </main>
    <script src="/js/password-confirmation.js" defer></script>
</body>
</html>
