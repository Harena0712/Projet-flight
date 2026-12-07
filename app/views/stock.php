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
        <?php $activePage = 'stock'; include __DIR__ . '/sidebar.php'; ?>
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