<?php
$statusLabels = [
    'en_attente' => 'En attente',
    'assignee' => 'Attribuée',
    'en_preparation' => 'En préparation',
    'traitee' => 'Traitée',
    'annulee' => 'Annulée',
];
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
        <?php include __DIR__ . '/../../admin/partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../../admin/partials/header.php'; ?>
            <main class="main admin-main" id="main">
                <div class="page-heading">
                    <div><p class="auth-eyebrow">Commande client</p><h1><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?></h1></div>
                    <a class="button-secondary" href="/gestionnaire/commandes">Retour à la liste</a>
                </div>
                <?php if ($notice !== null): ?><p class="notice" role="status"><?= htmlspecialchars((string) $notice, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($actionError !== null): ?><p class="auth-error" role="alert"><?= htmlspecialchars((string) $actionError, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <section class="data-card order-detail-card">
                    <h2>Coordonnées du client</h2>
                    <dl class="order-summary">
                        <div><dt>Nom</dt><dd><?= htmlspecialchars($commande['client_nom'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Prénom</dt><dd><?= htmlspecialchars($commande['client_prenom'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Téléphone</dt><dd><?= htmlspecialchars($commande['client_telephone'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Adresse</dt><dd><?= htmlspecialchars($commande['adresse_livraison'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Date</dt><dd><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <?php if (!empty($commande['date_assignation'])): ?><div><dt>Attribuée le</dt><dd><?= htmlspecialchars($commande['date_assignation'], ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                        <?php if (!empty($commande['date_preparation'])): ?><div><dt>Préparation commencée le</dt><dd><?= htmlspecialchars($commande['date_preparation'], ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                        <?php if (!empty($commande['date_traitement'])): ?><div><dt>Traitée le</dt><dd><?= htmlspecialchars($commande['date_traitement'], ENT_QUOTES, 'UTF-8') ?></dd></div><?php endif; ?>
                        <div><dt>Statut</dt><dd><?= htmlspecialchars($statusLabels[$commande['statut']] ?? $commande['statut'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                    </dl>
                </section>

                <section class="data-card order-detail-card">
                    <h2>Articles commandés</h2>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Total</th><th>Mouvement</th></tr></thead>
                            <tbody>
                                <?php foreach ($commande['lignes'] as $line): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($line['nom_affiche'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $line['quantite'] ?></td>
                                        <td><?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?> Ar</td>
                                        <td><?= number_format((float) $line['total_ligne'], 2, ',', ' ') ?> Ar</td>
                                        <td><?= $line['mouvement_id'] === null ? 'En attente' : '#' . (int) $line['mouvement_id'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot><tr><th colspan="3">Total</th><th><?= number_format((float) $commande['total'], 2, ',', ' ') ?> Ar</th><td></td></tr></tfoot>
                        </table>
                    </div>
                </section>

                <?php if (in_array($commande['statut'], ['en_attente', 'assignee'], true)): ?>
                    <section class="data-card">
                        <h2>Attribuer à un employé</h2>
                        <?php if ($employees === []): ?>
                            <p>Aucun employé actif n’est disponible pour cette commande.</p>
                        <?php else: ?>
                            <form action="/gestionnaire/commandes/<?= (int) $commande['id'] ?>/attribuer" method="post">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <label for="employee_id">Employé</label>
                                <select id="employee_id" name="employee_id" required>
                                    <?php foreach ($employees as $employee): ?>
                                        <option value="<?= (int) $employee['id'] ?>" <?= (int) $commande['employe_id'] === (int) $employee['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($employee['prenom'] . ' ' . $employee['nom'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button-primary" type="submit">Attribuer la commande</button>
                            </form>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
