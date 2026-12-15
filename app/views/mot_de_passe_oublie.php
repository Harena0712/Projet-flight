<?php $emailError = ($error ?? null) === 'Veuillez saisir une adresse e-mail valide.'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - EasyStock</title>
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
                <p class="auth-eyebrow">Récupération du compte</p>
                <h1>Retrouvez l'accès à <span>votre espace</span></h1>
                <p class="auth-description">
                    Un lien sécurisé et temporaire vous permettra de choisir un nouveau mot de passe.
                </p>
            </div>

            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <!-- <button class="history-back-button auth-history-back" type="button" data-history-back
                    data-history-fallback="/connexion">Retour</button>
                <nav class="breadcrumb auth-breadcrumb" aria-label="Fil d’Ariane">
                    <a href="/connexion">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Mot de passe oublié</span>
                </nav> -->
                <h2>Mot de passe oublié</h2>
                <p class="auth-form-subtitle">Saisissez l'adresse e-mail associée à votre compte</p>

                <?php if (!empty($error) && !$emailError): ?>
                    <p class="auth-error" role="alert">
                        <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status">
                        <?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($testResetLink)): ?>
                    <p class="auth-success" role="status">
                        Lien de test local :
                        <a href="<?= htmlspecialchars((string) $testResetLink, ENT_QUOTES, 'UTF-8') ?>">
                            ouvrir la réinitialisation
                        </a>
                    </p>
                <?php endif; ?>

                <form action="/mot-de-passe-oublie" method="post" class="auth-form" data-single-submit>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="email">Adresse e-mail</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="email"
                        placeholder="exemple@domaine.com"
                        maxlength="254"
                        value="<?= htmlspecialchars((string) ($email ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        <?= $emailError ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>
                        required
                    >
                    <?php if ($emailError): ?>
                        <p id="email-error" class="auth-error" role="alert">
                            <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>

                    <button type="submit">Envoyer le lien</button>
                </form>

                <a class="auth-secondary-link" href="/connexion">Retour à la connexion</a>
            </div>
        </section>
    </main>
    <script src="/js/history-back.js" defer></script>
    <script src="/js/password-reset.js" defer></script>
</body>
</html>
