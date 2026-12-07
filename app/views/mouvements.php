<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>A record of every change. · Stockroom</title>
    <meta name="description"
        content="Receipts, issues and count corrections show what changed, why it changed, and the resulting balance.">
    <meta name="theme-color" content="#176454">
    <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
    <script>document.documentElement.classList.add('js'); try { if (localStorage.getItem('stockroom-theme') === 'dark') document.documentElement.classList.add('dark') } catch (e) { }</script>
    <link rel="stylesheet" href="css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body data-app="stockroom" data-name="Stockroom" data-page="movements"><a class="skip-link" href="#main">Skip to main
        content</a>
    <div class="shell">
        <aside class="rail"><a class="brand" href="/dashboard"><span class="mark"><span class="auth-brand-icon" aria-hidden="true">E</span></span>EasyStock</a>
            
            <div>
                <p class="eyebrow">Opérations</p>
                <nav aria-label="Main navigation"><a href="/dashboard"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <rect x="14" y="14" width="7" height="7" rx="1" />
                        </svg><span>Vue d'ensemble</span></a><a href="/stock"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="m3 7 9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5M12 12v10M7 4.8l10 5.5" />
                        </svg><span>Stock</span></a><a href="purchases.html"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1" />
                        </svg><span>Bons de commande</span></a><a href="suppliers.html"><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 22v-3a8 8 0 0 1 16 0v3" />
                        </svg><span>Fournisseurs</span></a><a href="/mouvements" aria-current="page"><svg
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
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
            <header class="topbar"><span class="trail"><span aria-hidden="true"></span>
                    </span>
                <div class="top-actions"><button id="theme" type="button"
                        aria-pressed="false">Mode sombre</button><span class="avatar" aria-label="Alex Rivera">AR</span>
                </div>
            </header>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        
                        <h1>Un registre de chaque modification.</h1>
                        <p>Les reçus, les sorties et les corrections de comptage indiquent ce qui a changé, pourquoi cela a changé et le solde résultant.</p>
                    </div>
                    <div class="actions"><button type="button" class="button" id="export-movements">Exporter au format CSV</button>
                    </div>
                </div><noscript>
                   
                </noscript>
                
                <section class="panel">
                    <div class="panel-head">
                        <h2>Registre d'inventaire</h2>
                    </div>

                    <div class="toolbar">
                        <div class="field grow">
                            <label for="movement-search">Rechercher un mouvement</label>
                            <input
                                type="search"
                                id="movement-search"
                                placeholder="Produit, type, quantité, référence..."
                            >
                        </div>

                        <div class="field">
                            <label for="movement-type">Type de mouvement</label>
                            <select id="movement-type">
                                <option value="">Tous les mouvements</option>
                                <option value="entree">Entrées</option>
                                <option value="sortie">Sorties</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-scroll" tabindex="0">
                        <table>
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Produit</th>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Quantité</th>
                                    <th>Reste</th>
                                </tr>
                            </thead>

                            <tbody id="movement-rows">
                                <tr>
                                    <td colspan="6">Chargement...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-foot">
                        <span id="movement-count">0 mouvement</span>

                        <div class="actions">
                            <button type="button" class="button" id="movement-prev">
                                Précédent
                            </button>

                            <button type="button" class="button" id="movement-next">
                                Suivant
                            </button>
                        </div>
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
    <script src="js/mouvements.js"></script>
</body>

</html>