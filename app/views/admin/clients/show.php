<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche client - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <div class="shell">
        <?php $activePage = 'clients'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div><p class="auth-eyebrow">Fiche client</p><h1><?= htmlspecialchars($client['prenom'] . ' ' . $client['nom'], ENT_QUOTES, 'UTF-8') ?></h1></div>
                    <a class="button-secondary" href="/clients">Retour à la liste</a>
                </div>
                <?php if (!empty($notice)): ?><p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <section class="data-card user-details">
                    <dl>
                        <dt>Téléphone</dt><dd><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Adresse</dt><dd><?= nl2br(htmlspecialchars($client['adresse'], ENT_QUOTES, 'UTF-8')) ?></dd>
                        <dt>Créé le</dt><dd><?= htmlspecialchars((string) $client['created_at'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </dl>
                    <h2>Commandes</h2>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th>Référence</th><th>Date</th><th>Statut</th><th>Détail</th></tr></thead>
                            <tbody>
                                <?php if ($client['commandes'] === []): ?>
                                    <tr><td class="empty-state" colspan="4">Aucune commande.</td></tr>
                                <?php else: foreach ($client['commandes'] as $order): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($order['reference'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($order['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($order['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><a href="/gestionnaire/commandes/<?= (int) $order['id'] ?>">Voir la commande</a></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <form method="post" action="/clients/<?= (int) $client['id'] ?>/archiver" data-confirm="Archiver cette fiche client ? Les commandes garderont leurs coordonnées historiques.">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button-secondary" type="submit">Archiver le client</button>
                    </form>
                </section>
            </main>
        </div>
    </div>
    <script src="/js/confirm-actions.js" defer></script>
</body>
</html>
