<?php
$clientName = trim((string) $client['prenom'] . ' ' . (string) $client['nom']);
$clientInitials = '';
foreach ([$client['prenom'], $client['nom']] as $namePart) {
    $namePart = trim((string) $namePart);
    if ($namePart === '') {
        continue;
    }

    $initial = function_exists('mb_substr')
        ? mb_substr($namePart, 0, 1, 'UTF-8')
        : (preg_match('/^./u', $namePart, $matches) === 1 ? $matches[0] : substr($namePart, 0, 1));
    $clientInitials .= function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : strtoupper($initial);
}
$clientInitials = $clientInitials !== '' ? $clientInitials : 'C';
$orders = $client['commandes'] ?? [];
$orderCount = count($orders);
$activeOrderCount = 0;
$processedOrderCount = 0;
foreach ($orders as $order) {
    if (in_array($order['statut'], ['en_attente', 'assignee', 'en_preparation'], true)) {
        $activeOrderCount++;
    } elseif ($order['statut'] === 'traitee') {
        $processedOrderCount++;
    }
}
$orderStatusLabels = [
    'en_attente' => ['label' => 'En attente', 'class' => 'is-pending'],
    'assignee' => ['label' => 'Attribuée', 'class' => 'is-progress'],
    'en_preparation' => ['label' => 'En préparation', 'class' => 'is-progress'],
    'traitee' => ['label' => 'Traitée', 'class' => 'is-complete'],
    'annulee' => ['label' => 'Annulée', 'class' => 'is-cancelled'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fiche client - EasyStock</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/styles.css">
</head>
<body class="dashboard-page client-profile-page">
    <div class="shell">
        <?php $activePage = 'clients'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading user-profile-heading">
                    <div>
                        <p class="auth-eyebrow">Administration / Clients</p>
                        <h1>Fiche client</h1>
                        <p class="user-profile-subtitle">Coordonnées et historique des commandes de ce client.</p>
                    </div>
                    <div class="page-heading-actions">
                        <a class="button-secondary" href="/clients">Retour à la liste</a>
                    </div>
                </div>
                <?php if (!empty($notice)): ?>
                    <p class="auth-success" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <section class="data-card user-profile-card client-profile-card" aria-label="Informations du client">
                    <div class="user-profile-hero">
                        <span class="user-profile-avatar" aria-hidden="true"><?= htmlspecialchars($clientInitials, ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="user-profile-identity">
                            <p class="user-profile-caption">Profil client</p>
                            <h2><?= htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') ?></h2>
                            <p><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="user-profile-badges" aria-label="Activité du client">
                            <span class="user-profile-badge user-profile-role"><?= $orderCount ?> commande<?= $orderCount === 1 ? '' : 's' ?></span>
                            <span class="user-profile-badge <?= $activeOrderCount > 0 ? 'is-disabled' : 'is-enabled' ?>">
                                <?= $activeOrderCount > 0 ? $activeOrderCount . ' en cours' : 'Aucune commande en cours' ?>
                            </span>
                        </div>
                    </div>

                    <div class="user-profile-grid">
                        <section class="user-profile-group">
                            <h3>Coordonnées</h3>
                            <dl class="user-profile-fields">
                                <div class="user-profile-field">
                                    <dt>Téléphone</dt>
                                    <dd><?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Adresse de livraison</dt>
                                    <dd><?= nl2br(htmlspecialchars($client['adresse'], ENT_QUOTES, 'UTF-8')) ?></dd>
                                </div>
                            </dl>
                        </section>
                        <section class="user-profile-group">
                            <h3>Activité</h3>
                            <dl class="user-profile-fields">
                                <div class="user-profile-field">
                                    <dt>Commandes enregistrées</dt>
                                    <dd><?= $orderCount ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Commandes traitées</dt>
                                    <dd><?= $processedOrderCount ?></dd>
                                </div>
                                <div class="user-profile-field">
                                    <dt>Client depuis le</dt>
                                    <dd><?= htmlspecialchars((string) ($client['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                            </dl>
                        </section>
                    </div>
                    <div class="user-profile-footer client-profile-footer">
                        <span>Identifiant client <strong>#<?= (int) $client['id'] ?></strong></span>
                        <form method="post" action="/clients/<?= (int) $client['id'] ?>/archiver"
                            data-confirm="Archiver cette fiche client ? Les commandes garderont leurs coordonnées historiques.">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <button class="button-secondary client-archive-button" type="submit">Archiver le client</button>
                        </form>
                    </div>
                </section>

                <section class="data-card client-orders-card" aria-labelledby="client-orders-title">
                    <div class="client-orders-heading">
                        <div>
                            <p class="auth-eyebrow">Historique</p>
                            <h2 id="client-orders-title">Commandes du client</h2>
                        </div>
                        <span class="client-orders-count"><?= $orderCount ?> commande<?= $orderCount === 1 ? '' : 's' ?></span>
                    </div>
                    <?php if ($orders === []): ?>
                        <div class="client-orders-empty">
                            <strong>Aucune commande pour le moment</strong>
                            <p>Les nouvelles commandes de ce client apparaîtront ici.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-scroll">
                            <table class="users-table client-order-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Référence</th>
                                        <th scope="col">Date</th>
                                        <th scope="col">Statut</th>
                                        <th scope="col">Détail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <?php $status = $orderStatusLabels[$order['statut']] ?? ['label' => 'Inconnu', 'class' => 'is-neutral']; ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($order['reference'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($order['date_commande'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><span class="client-order-status <?= $status['class'] ?>"><?= $status['label'] ?></span></td>
                                            <td><a class="client-order-link" href="/gestionnaire/commandes/<?= (int) $order['id'] ?>">Voir la commande <span aria-hidden="true">&rarr;</span></a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
    <script src="/js/confirm-actions.js" defer></script>
</body>
</html>
