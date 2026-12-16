<?php
$pageTitle = 'Commande ' . $commande['reference'];
$activePage = 'commandes-clients';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../../admin/partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div><p class="auth-eyebrow">Préparation de commande</p><h1><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?></h1></div>
                    <a class="button-secondary" href="/employe/commandes">Retour aux commandes</a>
                </div>
                <?php if ($notice !== null): ?><p class="notice" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($actionError !== null): ?><p class="auth-error" role="alert"><?= htmlspecialchars((string) $actionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <section class="data-card order-detail-card">
                    <h2>Livraison</h2>
                    <dl class="order-summary">
                        <div><dt>Client</dt><dd><?= htmlspecialchars($commande['client_prenom'] . ' ' . $commande['client_nom'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Téléphone</dt><dd><?= htmlspecialchars($commande['client_telephone'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Adresse</dt><dd><?= htmlspecialchars($commande['adresse_livraison'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Statut</dt><dd><?= htmlspecialchars([
                            'assignee' => 'À préparer',
                            'en_preparation' => 'En préparation',
                            'traitee' => 'Traitée',
                        ][$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                    </dl>
                </section>
                <section class="data-card order-detail-card">
                    <h2>Articles à préparer</h2>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th>Produit</th><th>Quantité</th><th>Mouvement de sortie</th></tr></thead>
                            <tbody>
                                <?php foreach ($commande['lignes'] as $line): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($line['nom_affiche'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $line['quantite'] ?></td>
                                        <td><?= $line['mouvement_id'] === null ? 'À créer' : '#' . (int) $line['mouvement_id'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($commande['statut'] === 'assignee'): ?>
                        <form action="/employe/commandes/<?= (int) $commande['id'] ?>/commencer" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="button-primary" type="submit">Commencer la préparation</button>
                        </form>
                    <?php elseif ($commande['statut'] === 'en_preparation'): ?>
                        <form action="/employe/commandes/<?= (int) $commande['id'] ?>/traiter" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="button-primary" type="submit">Créer les mouvements et terminer</button>
                        </form>
                        <p>Cette action vérifie le stock, crée une sortie pour chaque article et met à jour les quantités.</p>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
