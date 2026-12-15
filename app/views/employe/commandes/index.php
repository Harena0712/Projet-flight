<?php
$statusLabels = [
    'assignee' => 'À préparer',
    'en_preparation' => 'En préparation',
    'traitee' => 'Traitée',
];
$pageTitle = 'Mes commandes clients';
$activePage = 'commandes-clients';
$baseUrl = '/employe/commandes';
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
                    <div><p class="auth-eyebrow">Espace employé</p><h1>Mes commandes clients</h1><p>Préparez les commandes qui vous ont été attribuées.</p></div>
                </div>
                <?php if ($notice !== null): ?><p class="notice" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($actionError !== null): ?><p class="auth-error" role="alert"><?= htmlspecialchars((string) $actionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <section class="data-card">
                    <form class="users-toolbar" action="<?= $baseUrl ?>" method="get">
                        <div class="users-search">
                            <label for="status">Statut</label>
                            <select id="status" name="status">
                                <option value="">Toutes mes commandes</option>
                                <?php foreach ($statusLabels as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="button-primary" type="submit">Filtrer</button>
                    </form>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th>Référence</th><th>Client</th><th>Articles</th><th>Date</th><th>Statut</th><th></th></tr></thead>
                            <tbody>
                                <?php if ($commandes === []): ?>
                                    <tr><td class="empty-state" colspan="6">Aucune commande ne vous est attribuée pour ce filtre.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($commandes as $commande): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($commande['client_prenom'] . ' ' . $commande['client_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) $commande['quantite_totale'] ?></td>
                                            <td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="table-actions"><a href="<?= $baseUrl ?>/<?= (int) $commande['id'] ?>">Détail</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <nav class="pagination-controls" aria-label="Pagination">
                        <?php if ($currentPage > 1): ?><a class="pagination-link pagination-direction" href="<?= $baseUrl . '?' . http_build_query(['status' => $status, 'page' => $currentPage - 1]) ?>">‹ Précédent</a><?php endif; ?>
                        <span>Page <?= (int) $currentPage ?> / <?= (int) $totalPages ?> — <?= (int) $totalCommandes ?> commande(s)</span>
                        <?php if ($currentPage < $totalPages): ?><a class="pagination-link pagination-direction" href="<?= $baseUrl . '?' . http_build_query(['status' => $status, 'page' => $currentPage + 1]) ?>">Suivant ›</a><?php endif; ?>
                    </nav>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
