<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?> - EasyStock</title>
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
                        <p class="auth-eyebrow">Commande reçue</p>
                        <h1><?= htmlspecialchars($commande['reference'], ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                    <a class="button-secondary" href="/commandes">Retour aux commandes</a>
                </div>

                <section class="data-card order-detail-card">
                    <dl class="order-summary">
                        <div><dt>Fournisseur</dt><dd><?= htmlspecialchars($commande['fournisseur_nom'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div><dt>Date de réception</dt><dd><?= htmlspecialchars($commande['date_commande'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <div>
                            <dt>Saisie par</dt>
                            <?php $userName = trim((string) ($commande['utilisateur_prenom'] ?? '') . ' ' . (string) ($commande['utilisateur_nom'] ?? '')); ?>
                            <dd><?= htmlspecialchars($userName !== '' ? $userName : 'Utilisateur supprimé', ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <?php if (($commande['fournisseur_telephone'] ?? '') !== ''): ?>
                            <div><dt>Téléphone fournisseur</dt><dd><?= htmlspecialchars($commande['fournisseur_telephone'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <?php endif; ?>
                        <?php if (($commande['fournisseur_email'] ?? '') !== ''): ?>
                            <div><dt>E-mail fournisseur</dt><dd><?= htmlspecialchars($commande['fournisseur_email'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                        <?php endif; ?>
                    </dl>
                    <?php if (($commande['commentaire'] ?? '') !== ''): ?>
                        <p><strong>Commentaire :</strong> <?= htmlspecialchars($commande['commentaire'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>

                <section class="data-card order-detail-card">
                    <h2>Produits réceptionnés</h2>
                    <div class="table-scroll">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th scope="col">Produit</th>
                                    <th scope="col">Quantité reçue</th>
                                    <th scope="col">Prix unitaire</th>
                                    <th scope="col">Total ligne</th>
                                    <th scope="col">Mouvement d’entrée</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($commande['lignes'] as $ligne): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($ligne['nom_affiche'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) $ligne['quantite'] ?></td>
                                        <td><?= number_format((float) $ligne['prix_unitaire'], 2, ',', ' ') ?> Ar</td>
                                        <td><?= number_format((float) $ligne['total_ligne'], 2, ',', ' ') ?> Ar</td>
                                        <td><?= $ligne['mouvement_id'] === null ? 'Mouvement supprimé' : '#' . (int) $ligne['mouvement_id'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" scope="row">Total de la commande</th>
                                    <th><?= number_format((float) $commande['total'], 2, ',', ' ') ?> Ar</th>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
