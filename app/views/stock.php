<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Every unit, accounted for. · Stockroom</title>
    <meta name="description"
        content="Search products, inspect stock levels and record a receipt, issue or physical count.">
    <meta name="theme-color" content="#176454">
    <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
    <script>document.documentElement.classList.add('js'); try { if (localStorage.getItem('stockroom-theme') === 'dark') document.documentElement.classList.add('dark') } catch (e) { }</script>
    <link rel="stylesheet" href="css/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>

<body data-app="stockroom" data-name="Stockroom" data-page="stock"><a class="skip-link" href="#main">Skip to main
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
                        </svg><span>Vue d'ensemble</span></a><a href="stock.html" aria-current="page"><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="m3 7 9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5M12 12v10M7 4.8l10 5.5" />
                        </svg><span>Stock</span></a><a href="purchases.html"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1" />
                        </svg><span>Bons de commande</span></a><a href="suppliers.html"><svg viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" />
                            <path d="M4 22v-3a8 8 0 0 1 16 0v3" />
                        </svg><span>Fournisseurs</span></a><a href="/mouvements"><svg viewBox="0 0 24 24" fill="none"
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
            <header class="topbar"><span class="trail"><span aria-hidden="true"></span>
                    </span>
                <div class="top-actions"><button id="theme" type="button"
                        aria-pressed="false">Mode sombre</button><span class="avatar" aria-label="Alex Rivera">AR</span>
                </div>
            </header>
            <main class="main" id="main">
                <div class="page-head">
                    <div>
                        
                        <h1>Chaque unité a été comptabilisée.</h1>
                        <p>Rechercher les produits, vérifier les niveaux de stock et enregistrer une réception, une sortie ou un inventaire physique.</p>
                    </div>
                    <div class="actions"><button type="button" class="button" id="export-stock">Exporter au format
                            CSV</button><button type="button" class="button primary" id="add-product">+ Ajouter un
                            produit</button></div>
                </div><noscript>
                    
                </noscript>
                <section class="panel">
                    <div class="panel-head">
                        <h2>Inventaire des produits</h2>
                    </div>
                    <div class="toolbar">
                        <div class="field grow"><label for="stock-search">Trouver un produit</label><input type="search"
                                id="stock-search" placeholder="Produit, prix , seuil ..."></div>
                        <div class="field"><label for="stock-category">Catégorie</label><select id="stock-category">
                                <option>Toutes les catégories</option>

                            </select></div>
                        <div class="field">
                            <label for="stock-etat">État des stocks</label>

                            <select id="stock-etat">
                                <option value="">Tous les états</option>
                                <option value="disponible">En stock</option>
                                <option value="faible">Stock faible</option>
                                <option value="rupture">Rupture de stock</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Products and on-hand inventory">
                        <table>
                            
                            <thead>
                                <tr>
                                    <th scope="col"><button type="button" id="sort-stock">Produit ↕</button></th>
                                    <th scope="col">Description</th>
                                    <th scope="col">A la main</th>
                                    <th scope="col">Seuil</th>
                                    <th scope="col">Coût unitaire</th>
                                    <th scope="col">Action</th>
                                    <th scope="col">Mouvement</th>

                                </tr>
                            </thead>
                            <tbody id="stock-rows"></tbody>
                        </table>
                    </div>
                    <div class="table-foot"><span id="stock-count"></span>
                        <div class="actions"><button type="button" class="button"
                                id="stock-prev">Précédent</button><button type="button" class="button"
                                id="stock-next">Suivant</button></div>
                    </div>
                </section>
            </main>
            <footer class="footer">
                
            </footer>
        </div>
    </div>
    <dialog id="dialog" aria-labelledby="dialog-title">
        <form id="product-form">
            <input type="hidden" name="csrf_token"
                 value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="id" id="product-id" value="">

            <h2 id="dialog-title">Ajouter un produit</h2>

            <div class="field">
                <label for="product-nom">Nom du produit</label>
                <input type="text" id="product-nom" name="nom"
                    placeholder="Ex : Ordinateur portable" required>
            </div>

            <div class="field">
                <label for="product-description">Description</label>
                <textarea id="product-description" name="description"
                        placeholder="Description du produit"></textarea>
            </div>

            <div class="field">
                <label for="product-categorie">Catégorie</label>
                <select id="product-categorie" name="categorie_id" required>
                    <option value="">Choisir une catégorie</option>
                </select>
            </div>

            <div class="field">
                <label for="product-prix">Prix unitaire (Ar)</label>
                <input type="number" id="product-prix" name="prix"
                    min="0" step="0.01" required>
            </div>

            <div class="field">
                <label for="product-quantite">Quantité initiale</label>
                <input type="number" id="product-quantite" name="quantite"
                    min="0" step="1" value="0" required>
            </div>

            <div class="field">
                <label for="product-seuil">Seuil minimum</label>
                <input type="number" id="product-seuil" name="seuil_minimum"
                    min="0" step="1" value="5" required>
            </div>

            <div class="actions">
                <button type="button" class="button" id="close-dialog">
                    Annuler
                </button>

                <button type="submit" class="button primary" id="save-product">
                    Enregistrer
                </button>
            </div>

        </form>
    </dialog>

    
    <dialog id="movement-dialog" class="movement-dialog">
        <form id="movement-form" class="movement-form">

            <div class="movement-header">
                <div>
                    <span class="movement-eyebrow">GESTION DU STOCK</span>
                    <h2>Enregistrer un mouvement</h2>
                    <p>Ajoutez une entrée ou enregistrez une sortie de stock.</p>
                </div>
                <button type="button" id="close-movement" class="movement-close" aria-label="Fermer">&times;</button>
            </div>

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="produit_id" id="movement-product-id">

            <div class="movement-product-card">
                <span class="movement-product-icon">▦</span>
                <div>
                    <strong id="movement-product-name">Produit</strong>
                    <small>Produit sélectionné</small>
                </div>
            </div>

            <div class="field">
                <label for="movement-type">Type de mouvement</label>
                <select name="type" id="movement-type" required>
                    <option value="entree">↓ Entrée de stock</option>
                    <option value="sortie">↑ Sortie de stock</option>
                </select>
            </div>

            <div class="field">
                <label for="movement-quantity">Quantité</label>
                <input type="number" name="quantite" id="movement-quantity"
                    min="1" step="1" placeholder="Ex : 10" required>
            </div>

            <div class="field">
                <label for="movement-comment">Commentaire <span>(facultatif)</span></label>
                <textarea name="commentaire" id="movement-comment"
                    rows="3" placeholder="Motif du mouvement..."></textarea>
            </div>

            <div id="movement-message" class="movement-message" role="alert"></div>

            <div class="movement-actions">
                <button type="button" id="cancel-movement" class="button">
                    Annuler
                </button>
                <button type="submit" id="save-movement" class="button primary">
                    Enregistrer le mouvement
                </button>
            </div>

        </form>
    </dialog>

    <div id="status" class="status" role="status" aria-live="polite"></div>
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <script src="/js/main.js"></script>
    
</body>

</html>