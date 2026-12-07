<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - EasyStock</title>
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
                <p class="auth-eyebrow">Bienvenue sur votre espace</p>
                <h1>Gérez votre stock <span>en toute simplicité</span></h1>
                <p class="auth-description">
                    Retrouvez vos produits et suivez votre activité depuis un seul tableau de bord.
                </p>
                <div class="auth-highlight">
                    <span class="auth-highlight-dot" aria-hidden="true"></span>
                    <span>Une gestion claire, à portée de main.</span>
                </div>
            </div>

            <p class="auth-copyright">&copy; <?= date('Y') ?> EasyStock</p>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form-wrap">
                <nav class="breadcrumb auth-breadcrumb" aria-label="Fil d’Ariane">
                    <a href="/connexion">Accueil</a><span aria-hidden="true">/</span><span aria-current="page">Connexion</span>
                </nav>
                <h2>Connexion</h2>
                <p class="auth-form-subtitle">Entrez vos identifiants pour accéder au tableau de bord</p>

                <?php if (!empty($error)): ?>
                    <p class="auth-error" role="alert">
                        <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status">
                        <?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>

                <form action="/connexion" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <label for="email">Adresse e-mail</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="username"
                        placeholder="exemple@domaine.com"
                        required
                    >

                    <label for="password">Mot de passe</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        placeholder="Votre mot de passe"
                        required
                    >

                    <button type="submit">Se connecter</button>
                </form>

                <a class="auth-secondary-link" href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
                <p class="auth-note">Accès réservé aux utilisateurs autorisés</p>
            </div>
        </section>
    </main>
</body>
</html>
