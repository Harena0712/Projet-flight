<?php
$urlFor = static function (array $changes = []) use ($search): string {
    $params = array_merge(['search' => $search], $changes);
    if ($params['search'] === '') {
        unset($params['search']);
    }

    return '/commandes' . ($params === [] ? '' : '?' . http_build_query($params));
};
$firstResult = $totalCommandes === 0 ? 0 : (($currentPage - 1) * 10) + 1;
$lastResult = min($currentPage * 10, $totalCommandes);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes reçues - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page">
    <a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'commandes'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div>
                        <p class="auth-eyebrow">Approvisionnement</p>
                        <h1>Commandes reçues</h1>
                        <p>Enregistrer une réception augmente le stock et crée automatiquement les mouvements d’entrée associés.</p>
                    </div>
                    <div class="page-heading-actions">
                        <a class="button-secondary" href="/dashboard">Retour au tableau de bord</a>
                        <form class="order-refresh-form" action="/commandes" method="get">
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="page" value="<?= (int) $currentPage ?>">
                            <button class="button-secondary" type="submit">Rafraîchir la liste</button>
                        </form>
                        <a class="button-primary" href="/commandes/nouvelle">+ Réceptionner une commande</a>
                    </div>
                </div>

                <?php if ($inputError !== null): ?>
                    <p class="auth-error" role="alert"><?= htmlspecialchars($inputError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card">
                    <form class="users-toolbar" action="/commandes" method="get">
                        <div class="users-search">
                            <label for="order-search">Rechercher une commande</label>
                            <input id="order-search" name="search" type="search" maxlength="100"
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="Référence ou fournisseur">
                        </div>
                        <button class="button-primary users-filter-submit" type="submit">Rechercher</button>
                        <?php if ($search !== ''): ?>
                            <a class="button-secondary" href="/commandes">Effacer</a>
                        <?php endif; ?>
                    </form>

                    <div class="table-scroll">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th scope="col">Référence</th>
                                    <th scope="col">Fournisseur</th>
                                    <th scope="col">Date de réception</th>
                                    <th scope="col">Lignes</th>
                                    <th scope="col">Quantité totale</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Saisie par</th>
                                    <th scope="col">Détail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($commandes === []): ?>
                                    <tr>
                                        <td class="empty-state" colspan="8">Aucune commande reçue ne correspond à cette recherche.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($commandes as $commande): ?>
                                        <?php
                                        $userName = trim((string) ($commande['utilisateur_prenom'] ?? '') . ' ' . (string) ($commande['utilisateur_nom'] ?? ''));
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($commande['fournisseur_nom'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= (int) $commande['lignes_count'] ?></td>
                                            <td><?= (int) $commande['quantite_totale'] ?></td>
                                            <td><?= number_format((float) $commande['total'], 2, ',', ' ') ?> Ar</td>
                                            <td><?= htmlspecialchars($userName !== '' ? $userName : 'Utilisateur supprimé', ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="table-actions"><a href="/commandes/<?= (int) $commande['id'] ?>">Ouvrir</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="users-pagination">
                        <div class="pagination-summary">
                            <strong>Page <?= $currentPage ?> sur <?= $totalPages ?></strong>
                            <span>Affichage de <?= $firstResult ?> à <?= $lastResult ?> sur <?= $totalCommandes ?> commandes</span>
                        </div>
                        <nav class="pagination-controls" aria-label="Pagination des commandes">
                            <?php if ($currentPage > 1): ?>
                                <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage - 1]), ENT_QUOTES, 'UTF-8') ?>">‹ Précédent</a>
                            <?php else: ?>
                                <span class="pagination-link pagination-direction is-disabled" aria-disabled="true">‹ Précédent</span>
                            <?php endif; ?>
                            <?php if ($currentPage < $totalPages): ?>
                                <a class="pagination-link pagination-direction" href="<?= htmlspecialchars($urlFor(['page' => $currentPage + 1]), ENT_QUOTES, 'UTF-8') ?>">Suivant ›</a>
                            <?php else: ?>
                                <span class="pagination-link pagination-direction is-disabled" aria-disabled="true">Suivant ›</span>
                            <?php endif; ?>
                        </nav>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
