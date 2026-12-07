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
        <?php $activePage = 'mouvements'; include __DIR__ . '/sidebar.php'; ?>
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