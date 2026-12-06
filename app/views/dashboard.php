<!doctype html>
<html lang="en">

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

<body data-app="stockroom" data-name="Stockroom" data-page="overview"><a class="skip-link" href="#main">Skip to main
        content</a>
    <div class="shell">
        <aside class="rail"><a class="brand" href="index.html"><span class="mark"><svg viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path d="m3 7 9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5M12 12v10M7 4.8l10 5.5" />
                    </svg></span>Stockroom</a>
            <div class="workspace"><strong>Fieldwork Supply Co.</strong>Entrepôt 01 · Portland</div>
            <div>
                <p class="eyebrow">Opérations</p>
                <nav aria-label="Main navigation"><a href="index.html" aria-current="page"><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <rect x="14" y="14" width="7" height="7" rx="1" />
                        </svg><span>Vue d'ensemble</span></a><a href="stock.html"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="m3 7 9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5M12 12v10M7 4.8l10 5.5" />
                        </svg><span>Stock</span></a><a href="purchases.html"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1" />
                        </svg><span>Bons de commande</span></a><a href="suppliers.html"><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 22v-3a8 8 0 0 1 16 0v3" />
                        </svg><span>Fournisseurs</span></a><a href="movements.html"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 6v6l4 3" />
                        </svg><span>Registre des mouvements</span></a></nav>
            </div>
            <div class="rail-foot"><strong>Alex Rivera</strong>Inventory manager<br>
        </div>
        <a href="/logout" class="logout-link">
            <svg viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <path d="M10 17l5-5-5-5"/>
                <path d="M15 12H3"/>
                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
            </svg>
            <span>Déconnexion</span>
        </a>
        </aside>
        <div class="content">
            <header class="topbar"><span class="trail">Fieldwork Supply Co. <span aria-hidden="true">/</span>
                    Aperçu</span>
                <div class="top-actions"><span class="demo-label">Données fictives</span><button id="theme" type="button"
                        aria-pressed="false">Mode sombre</button><span class="avatar" aria-label="Alex Rivera">AR</span>
                </div>
            </header>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        <p class="eyebrow">Entrepôt 01 · Portland</p>
                        <h1>Sachez ce qui se trouve sur l'étagère.</h1>
                        <p>Gestion des stocks, achats et réceptions pour Fieldwork Supply Co. Un seul espace de travail, de la commande à l'emplacement de stockage.</p>
                    </div>
                    <div class="actions"><a class="button primary" href="stock.html">Voir le stock</a></div>
                </div><noscript>
                    <div class="notice">Enable JavaScript to use this interactive front-end demo. Downloaded files can
                        be edited in any text editor.</div>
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
                <p>Démo locale au navigateur. Aucun message, paiement ou réservation n'est envoyé.</p>
                
            </footer>
        </div>
    </div>
    <dialog id="dialog" aria-labelledby="dialog-title"></dialog>
    <div id="status" class="status" role="status" aria-live="polite"></div>
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>

</html>