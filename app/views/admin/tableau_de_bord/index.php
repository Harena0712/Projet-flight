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

<body data-app="stockroom" data-name="Stockroom" data-page="dashboard"><a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'dashboard'; include __DIR__ . '/../partials/sidebar.php'; ?>
        <div class="content">
            <?php include __DIR__ . '/../partials/header.php'; ?>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        
                        <h1>Sachez ce qui se trouve sur l'étagère.</h1>
                        <p>Gestion des stocks, achats et réceptions. Un seul espace de travail, de la commande à l'emplacement de stockage.</p>
                    </div>
                    <div class="actions"><a class="button primary" href="/stock">Voir le stock</a></div>
                </div>
                <?php if (!empty($error)): ?>
                    <div class="notice" role="alert">
                        <p class="error"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>
                <noscript>
                    
                </noscript>
                <div class="stats" id="stock-stats"></div>
                <section class="panel order-evolution-panel" aria-labelledby="order-evolution-title">
                    <div class="panel-head order-evolution-head">
                        <div>
                            <h2 id="order-evolution-title">Commandes reçues</h2>
                            <p class="muted">Évolution du nombre de commandes enregistrées.</p>
                        </div>
                        <label class="period-control" for="order-period">
                            Période
                            <select id="order-period" name="periode">
                                <option value="7">7 derniers jours</option>
                                <option value="30">30 derniers jours</option>
                                <option value="90">90 derniers jours</option>
                            </select>
                        </label>
                    </div>
                    <div class="order-evolution-content">
                        <div class="orders-today" aria-live="polite">
                            <p class="eyebrow">Commandes du jour</p>
                            <strong id="orders-today-value">—</strong>
                            <p class="muted">Commandes reçues aujourd'hui</p>
                        </div>
                        <div class="order-chart-scroll" tabindex="0" role="region"
                            aria-label="Graphique de l'évolution des commandes">
                            <div class="order-chart" id="order-evolution-chart" role="list"
                                aria-label="Nombre de commandes reçues chaque jour"></div>
                        </div>
                    </div>
                </section>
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