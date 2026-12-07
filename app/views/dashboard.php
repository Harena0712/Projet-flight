<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Know what’s on the shelf. · Stockroom</title>
    <meta name="description"
        content="Stock, purchasing and receiving for Fieldwork Supply Co. One workspace, from order to warehouse bin.">
    <meta name="theme-color" content="#176454">
    <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
    <script>document.documentElement.classList.add('js'); try { if (localStorage.getItem('stockroom-theme') === 'dark') document.documentElement.classList.add('dark') } catch (e) { }</script>
    <link rel="stylesheet" href="css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
    
</head>

<body data-app="stockroom" data-name="Stockroom" data-page="overview"><a class="skip-link" href="#main">Aller au contenu</a>
    <div class="shell">
        <?php $activePage = 'dashboard'; include __DIR__ . '/sidebar.php'; ?>
        <div class="content">
            <header class="topbar"><span class="trail"><span aria-hidden="true"></span>
                    </span>
                <div class="top-actions"><button id="theme" type="button"
                        aria-pressed="false">Mode sombre</button><span class="avatar" aria-label="Alex Rivera">AR</span>
                </div>
            </header>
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
                <div class="split">
                    <section class="panel">
                        <div class="panel-head">
                            <h2>Bureau de réorganisation</h2><span class="tag amber">Nécessite une attention particulière</span>
                        </div>
                        <div class="table-scroll" tabindex="0" role="region"
                            aria-label="Products at or below their reorder point">
                            <table>
                                <caption>Products at or below their reorder point</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Produit</th>
                                        <th scope="col">À la main</th>
                                        <th scope="col">Réorganiser à</th>
                                        <th scope="col">Étape suivante</th>
                                    </tr>
                                </thead>
                                <tbody id="reorder-rows"></tbody>
                            </table>
                        </div>
                    </section>
                    <section class="panel">
                        <div class="panel-head">
                            <h2>Stock par catégorie</h2>
                        </div>
                        <div class="pad" id="category-value"></div>
                    </section>
                </div>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Dernières modifications</h2><a class="button" href="movements.html">Grand livre</a>
                    </div>
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Latest inventory movements">
                        <table>
                            <caption>Latest inventory movements</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Quand</th>
                                    <th scope="col">Produit</th>
                                    <th scope="col">Mouvement</th>
                                    <th scope="col">Quantité</th>
                                    <th scope="col">Balance</th>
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
    <script src="js/main.js"></script>
</body>

</html>