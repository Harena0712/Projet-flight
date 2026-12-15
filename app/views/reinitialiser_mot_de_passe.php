<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - EasyStock</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-intro" aria-label="Présentation d'EasyStock">
            <a class="auth-brand" href="/connexion">
                <span class="auth-brand-icon" aria-hidden="true">E</span>
                <span>
                    <strong>EasyStock</strong>
                    <small>Plateforme de gestion</small>
                </span>
            </a>

            <div class="auth-presentation">
                <p class="auth-eyebrow">Sécurité du compte</p>
                <h1>Choisissez un <span>nouveau mot de passe</span></h1>
                <p class="auth-description">
                    Votre nouveau mot de passe doit contenir au moins 8 caractères.
                </p>
            </div>

            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <!-- <button class="history-back-button auth-history-back" type="button" data-history-back
                    data-history-fallback="/connexion">Retour</button>
                <nav class="breadcrumb auth-breadcrumb" aria-label="Fil d’Ariane">
                    <a href="/connexion">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Réinitialisation</span>
                </nav> -->
                <h2>Réinitialisation</h2>
                <p class="auth-form-subtitle">Créez un nouveau mot de passe pour votre compte</p>

                <?php if (!empty($error)): ?>
                    <p class="auth-error" role="alert">
                        <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <?php if ($token !== null): ?>
                    <form action="/reinitialiser-mot-de-passe" method="post" class="auth-form" data-single-submit>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                        <label for="password">Nouveau mot de passe</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="1024"
                            required
                        >

                        <label for="password_confirmation">Confirmer le mot de passe</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="1024"
                            required
                        >

                        <button type="submit">Modifier le mot de passe</button>
                    </form>
                <?php else: ?>
                    <?php if (empty($error)): ?>
                        <p class="auth-error" role="alert">
                            Ce lien est invalide ou a expiré. Demandez-en un nouveau.
                        </p>
                    <?php endif; ?>
                    <a class="auth-secondary-link" href="/mot-de-passe-oublie">Demander un nouveau lien</a>
                <?php endif; ?>

                <a class="auth-secondary-link" href="/connexion">Retour à la connexion</a>
            </div>
        </section>
    </main>
    <script src="/js/history-back.js" defer></script>
    <script src="/js/password-reset.js" defer></script>
</body>
</html>
