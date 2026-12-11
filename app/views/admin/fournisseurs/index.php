<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fournisseurs - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'fournisseurs'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Administration</p>
                        <h1>Gestion des fournisseurs</h1>
                    </div>
                </div>

                <?php if ($inputError !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php if (is_string($notice) && $notice !== ''): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card supplier-form-card">
                    <h2>Ajouter un fournisseur</h2>
                    <form class="user-form" action="/fournisseurs" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="user-form-grid">
                            <div class="user-form-field">
                                <label for="supplier-name">Nom du fournisseur</label>
                                <input id="supplier-name" name="nom" maxlength="100" required
                                    value="<?= htmlspecialchars((string) ($formData['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="user-form-field">
                                <label for="supplier-phone">Téléphone <span>(facultatif)</span></label>
                                <input id="supplier-phone" name="telephone" maxlength="40"
                                    value="<?= htmlspecialchars((string) ($formData['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="user-form-field">
                                <label for="supplier-email">E-mail <span>(facultatif)</span></label>
                                <input id="supplier-email" name="email" type="email" maxlength="254"
                                    value="<?= htmlspecialchars((string) ($formData['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="user-form-field">
                                <label for="supplier-address">Adresse <span>(facultatif)</span></label>
                                <input id="supplier-address" name="adresse" maxlength="500"
                                    value="<?= htmlspecialchars((string) ($formData['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="button-primary" type="submit">Enregistrer le fournisseur</button>
                        </div>
                    </form>
                </section>

                <section class="data-card supplier-list-card">
                    <h2>Fournisseurs enregistrés</h2>
                    <form class="users-toolbar" action="/fournisseurs" method="get">
                        <div class="users-search">
                            <label for="supplier-search">Rechercher</label>
                            <input id="supplier-search" name="search" type="search" maxlength="100"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Nom, e-mail ou téléphone">
                        </div>
                        <button class="button-primary users-filter-submit" type="submit">Rechercher</button>
                        <?php if ($search !== ''): ?>
                            <a class="button-secondary" href="/fournisseurs">Effacer</a>
                        <?php endif; ?>
                    </form>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th scope="col">Fournisseur</th>
                                    <th scope="col">Téléphone</th>
                                    <th scope="col">E-mail</th>
                                    <th scope="col">Commandes reçues</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($fournisseurs === []): ?>
                                    <tr>
                                        <td class="empty-state" colspan="4">Aucun fournisseur ne correspond à cette recherche.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($fournisseurs as $fournisseur): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($fournisseur['nom'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars((string) ($fournisseur['telephone'] ?? '—') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars((string) ($fournisseur['email'] ?? '—') ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) $fournisseur['commandes_count'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
