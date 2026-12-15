<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification de l’adresse - EasyStock</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-intro">
            <a class="auth-brand" href="/boutique"><span class="auth-brand-icon" aria-hidden="true">E</span><span><strong>EasyStock</strong><small>Confirmation d’adresse</small></span></a>
            <div class="auth-presentation">
                <p class="auth-eyebrow"><?= $verified ? 'Adresse confirmée' : 'Lien invalide' ?></p>
                <h1><?= $verified ? 'Merci !' : 'Vérification impossible' ?></h1>
                <p class="auth-description"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>
        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <h2><?= $verified ? 'Adresse e-mail vérifiée' : 'Lien à renouveler' ?></h2>
                <p class="<?= $verified ? 'auth-success' : 'auth-error' ?>" role="<?= $verified ? 'status' : 'alert' ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php if (!$verified): ?><a class="auth-secondary-link" href="/verification-email/renvoyer">Demander un nouveau lien</a><?php endif; ?>
                <a class="auth-secondary-link" href="/connexion"><?= $verified ? 'Se connecter' : 'Retour à la connexion' ?></a>
                <a class="auth-secondary-link" href="/boutique">Visiter la boutique</a>
            </div>
        </section>
    </main>
</body>
</html>
