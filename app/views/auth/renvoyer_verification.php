<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Renvoyer la vérification - EasyStock</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-intro">
            <a class="auth-brand" href="/boutique"><span class="auth-brand-icon" aria-hidden="true">E</span><span><strong>EasyStock</strong><small>Vérification de compte</small></span></a>
            <div class="auth-presentation">
                <p class="auth-eyebrow">Vérification</p>
                <h1>Confirmez <span>votre adresse</span></h1>
                <p class="auth-description">Saisissez l’adresse utilisée lors de votre candidature pour recevoir un nouveau lien de vérification.</p>
            </div>
            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>
        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <h2>Renvoyer le lien</h2>
                <?php if (!empty($error)): ?><p class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($notice)): ?><p class="auth-success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if (!empty($testLink)): ?><p class="auth-success">Lien de test local : <a href="<?= htmlspecialchars($testLink, ENT_QUOTES, 'UTF-8') ?>">confirmer l’adresse</a></p><?php endif; ?>
                <form action="/verification-email/renvoyer" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" maxlength="254" autocomplete="email" required>
                    <button type="submit">Renvoyer le lien</button>
                </form>
                <a class="auth-secondary-link" href="/inscription">Créer une candidature</a>
                <a class="auth-secondary-link" href="/connexion">Retour à la connexion</a>
            </div>
        </section>
    </main>
</body>
</html>
