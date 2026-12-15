<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>Vue d'ensemble · EasyStock</title>

    <meta name="description"
        content="Vue d'ensemble de votre stock et des derniers mouvements.">

    <meta name="theme-color" content="#176454">

    <link rel="icon" href="/img/favicon.svg" type="image/svg+xml">

    <link rel="stylesheet" href="/css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="/css/style.css">

    <script src="/js/theme.js"></script>
</head>

<body class="<?= ($role ?? '') === 'admin' ? 'admin-dashboard-page' : (($role ?? '') === 'gestionnaire' ? 'manager-dashboard-page' : '') ?>" data-app="stockroom" data-name="Stockroom" data-page="dashboard"><a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'dashboard'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        <?php if (($role ?? '') === 'admin'): ?>
                            <h1>Vue d’ensemble de l’entreprise</h1>
                            <p>Suivez les ventes, les commandes, les stocks et les opérations clés.</p>
                        <?php elseif (($role ?? '') === 'gestionnaire'): ?>
                            <h1>Pilotage des opérations</h1>
                            <p>Suivez les commandes clients, la charge des équipes et les priorités de stock.</p>
                        <?php else: ?>
                            <h1>Sachez ce qui se trouve sur l'étagère.</h1>
                            <p>Gestion des stocks, achats et réceptions. Un seul espace de travail, de la commande à l'emplacement de stockage.</p>
                        <?php endif; ?>
                    </div>
                    <div class="actions"><a class="button primary" href="/stock">Voir le stock</a></div>
                </div>
                <?php if (!empty($error)): ?>
                    <div class="notice" role="alert">
                        <p class="error"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>
                <?php if (($role ?? '') === 'employe' && ($pendingClientOrdersCount ?? 0) > 0): ?>
                    <section class="notice employee-order-alert" role="status">
                        <p>
                            Vous avez <?= (int) $pendingClientOrdersCount ?>
                            commande<?= (int) $pendingClientOrdersCount === 1 ? '' : 's' ?> client<?= (int) $pendingClientOrdersCount === 1 ? '' : 's' ?>
                            à traiter ou en préparation.
                            <a href="/employe/commandes">Consulter mes commandes</a>
                        </p>
                    </section>
                <?php endif; ?>
                <noscript>
                    
                </noscript>
                <div class="stats" id="stock-stats"></div>
                <section class="panel order-evolution-panel" aria-labelledby="order-evolution-title">
                    <div class="panel-head order-evolution-head">
                        <div>
                            <h2 id="order-evolution-title">Commandes fournisseurs reçues</h2>
                            <p class="muted">Évolution du nombre de réceptions enregistrées.</p>
                        </div>
                        <label class="period-control" for="order-period">
                            Période affichée
                            <select id="order-period" name="periode">
                                <option value="7">7 derniers jours</option>
                                <option value="30">30 derniers jours</option>
                                <option value="90">90 derniers jours</option>
                            </select>
                        </label>
                    </div>
                    <div class="order-evolution-content">
                        <div class="orders-today" aria-live="polite">
                            <p class="eyebrow">Réceptions aujourd'hui</p>
                            <strong id="orders-today-value">—</strong>
                            <p class="muted">Réceptions fournisseurs aujourd'hui</p>
                        </div>
                        <div class="order-chart-scroll" tabindex="0" role="region"
                            aria-label="Graphique des commandes fournisseurs reçues">
                            <div class="order-chart" id="order-evolution-chart" role="list"
                                aria-label="Nombre de réceptions fournisseurs chaque jour"></div>
                        </div>
                    </div>
                </section>
                <?php if (($role ?? '') === 'gestionnaire'): ?>
                    <section class="panel order-evolution-panel" aria-labelledby="manager-client-orders-title">
                        <div class="panel-head order-evolution-head">
                            <div>
                                <h2 id="manager-client-orders-title">Suivi des commandes clients</h2>
                                <p class="muted">Volume de commandes reçues et évolution sur la période choisie.</p>
                            </div>
                            <a class="button" href="/gestionnaire/commandes">Gérer les commandes</a>
                        </div>
                        <div class="order-evolution-content">
                            <div class="orders-today" aria-live="polite">
                                <p class="eyebrow">Nouvelles commandes aujourd'hui</p>
                                <strong id="manager-client-orders-today-value">—</strong>
                                <p class="muted">Commandes clients reçues aujourd'hui</p>
                            </div>
                            <div class="order-chart-scroll" tabindex="0" role="region"
                                aria-label="Évolution des commandes clients reçues">
                                <div class="order-chart" id="manager-client-orders-evolution-chart" role="list"
                                    aria-label="Nombre de commandes clients par jour"></div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
                <?php if (($role ?? '') === 'admin'): ?>
                    <section class="panel order-evolution-panel" aria-labelledby="client-orders-title">
                        <div class="panel-head order-evolution-head">
                            <div>
                                <h2 id="client-orders-title">Commandes des clients</h2>
                                <p class="muted">Nombre de commandes créées chaque jour, tous statuts confondus.</p>
                            </div>
                            <a class="button" href="/gestionnaire/commandes">Voir les commandes</a>
                        </div>
                        <div class="order-evolution-content">
                            <div class="orders-today" aria-live="polite">
                                <p class="eyebrow">Commandes clients aujourd'hui</p>
                                <strong id="client-orders-today-value">—</strong>
                                <p class="muted">Nouvelles commandes</p>
                            </div>
                            <div class="order-chart-scroll" tabindex="0" role="region"
                                aria-label="Graphique du nombre de commandes clients">
                                <div class="order-chart" id="client-orders-evolution-chart" role="list"
                                    aria-label="Commandes clients créées chaque jour"></div>
                            </div>
                        </div>
                    </section>
                    <section class="panel order-evolution-panel" aria-labelledby="client-revenue-title">
                        <div class="panel-head">
                            <div>
                                <h2 id="client-revenue-title">Recettes estimées des commandes traitées</h2>
                                <p class="muted">Somme des quantités et prix enregistrés; les paiements ne sont pas suivis dans l’application.</p>
                            </div>
                        </div>
                        <div class="pad">
                            <div class="order-chart-scroll" tabindex="0" role="region"
                                aria-label="Graphique des recettes estimées par jour">
                                <div class="order-chart" id="client-revenue-evolution-chart" role="list"
                                    aria-label="Recettes estimées des commandes traitées chaque jour"></div>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
                <div class="split">
                    <section class="panel">
                        <div class="panel-head reorder-panel-head">
                            <div class="reorder-heading">
                                <h2>Bureau de réorganisation</h2>
                                <span class="tag amber">
                                    Nécessite une attention particulière
                                </span>
                            </div>

                            <a href="/stock" class="button">
                                Voir le stock
                            </a>
                        </div>

                        <div class="table-scroll" tabindex="0" role="region"
                            aria-label="Produits à réapprovisionner">

                            <table>
                                <caption>Produits au niveau ou sous leur seuil minimum</caption>

                                <thead>
                                    <tr>
                                        <th scope="col">Produit</th>
                                        <th scope="col">Quantité</th>
                                        <th scope="col">Seuil</th>
                                        
                                    </tr>
                                </thead>

                                <tbody id="reorder-rows"></tbody>
                            </table>
                        </div>

                        <div class="pagination" id="reorder-pagination">
                            <span id="reorder-info">Chargement...</span>

                            <div class="pagination-actions">
                                <button type="button" class="button"
                                    id="reorder-prev" disabled>
                                    Précédent
                                </button>

                                <button type="button" class="button"
                                    id="reorder-next" disabled>
                                    Suivant
                                </button>
                            </div>
                        </div>
                    </section>
                    <section class="panel">
                        <div class="panel-head">
                            <h2>Stock par catégorie</h2>
                            <a href="/categories" class="button">
                                Voir les catégories
                            </a>
                        </div>
                        <div class="pad" id="category-value"></div>
                    </section>
                </div>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Dernières modifications</h2><a class="button" href="/mouvements">Voir détails</a>
                    </div>
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Latest inventory movements">
                        <table>
                            <caption>Latest inventory movements</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Produit</th>
                                    <th scope="col">Mouvement</th>
                                    <th scope="col">Quantité</th>
                                    <th scope="col">Reste</th>
                                </tr>
                            </thead>
                            <tbody id="recent-movements"></tbody>
                        </table>
                    </div>
                </section>
            </main>
            <footer class="footer">
                
                
            </footer>
        </div>
    </div>
    <dialog id="dialog" aria-labelledby="dialog-title"></dialog>
    <div id="status" class="status" role="status" aria-live="polite"></div>
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <script src="/js/dashboard.js"></script>
    
</body>

</html>