let pageActuelle = 1;
const produitsParPage = 5;

let delaiRecherche = null;
let rechercheActuelle = '';
let requeteEnCours = null;

let categorieActuelle = '';

let etatStockActuel = '';

console.log("MAIN.JS EST CHARGÉ");

// Initialisation
document.addEventListener('DOMContentLoaded', () => {

    console.log("DOM CHARGÉ");

    const precedent = document.getElementById('stock-prev');
    const suivant = document.getElementById('stock-next');
    const recherche = document.getElementById('stock-search');
    const categorie = document.getElementById('stock-category');
    const etatStock = document.getElementById('stock-etat');

    if (precedent) {
        precedent.addEventListener('click', pagePrecedente);
    }

    if (suivant) {
        suivant.addEventListener('click', pageSuivante);
    }

    // Recherche avec délai de 400 ms
    if (recherche) {

        recherche.addEventListener('input', () => {

            clearTimeout(delaiRecherche);

            delaiRecherche = setTimeout(() => {

                rechercheActuelle = recherche.value.trim();

                chargerProduits(1);

            }, 400);
        });
    }

    // Filtre par catégorie
    if (categorie) {

        categorie.addEventListener('change', () => {

            clearTimeout(delaiRecherche);

            if (recherche) {
                rechercheActuelle = recherche.value.trim();
            }

            categorieActuelle = categorie.value;

            chargerProduits(1);
        });
    }


    //filtre par etat
    if (etatStock) {
        etatStock.addEventListener('change', () => {
            etatStockActuel = etatStock.value;
            chargerProduits(1);
        });
    }

    // Charger les catégories et les produits
    chargerCategories();
    chargerProduits(1);
});


async function chargerCategories() {
    try {
        const response = await fetch('/api/categories');

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const resultat = await response.json();
        const categories = resultat.data || [];

        // Filtre des catégories
        const filtreCategorie = document.getElementById('stock-category');

        if (filtreCategorie) {
            filtreCategorie.replaceChildren();

            const optionToutes = document.createElement('option');
            optionToutes.value = '';
            optionToutes.textContent = 'Toutes les catégories';
            filtreCategorie.appendChild(optionToutes);

            categories.forEach(categorie => {
                const option = document.createElement('option');
                option.value = categorie.id;
                option.textContent = categorie.nom;
                filtreCategorie.appendChild(option);
            });
        }

        // Catégories du formulaire d'ajout
        const categorieProduit = document.getElementById('product-categorie');

        if (categorieProduit) {
            categorieProduit.replaceChildren();

            const optionDefaut = document.createElement('option');
            optionDefaut.value = '';
            optionDefaut.textContent = 'Choisir une catégorie';
            categorieProduit.appendChild(optionDefaut);

            categories.forEach(categorie => {
                const option = document.createElement('option');
                option.value = categorie.id;
                option.textContent = categorie.nom;
                categorieProduit.appendChild(option);
            });
        }

    } catch (error) {
        console.error('Erreur chargement catégories :', error);
    }
}


// CHARGEMENT DES PRODUITS
async function chargerProduits(page = 1) {

    const tbody = document.getElementById('stock-rows');

    if (!tbody) 
    {
        console.error("Élément stock-rows introuvable");
        return;
    }

    // Annuler la requête précédente
    if (requeteEnCours) 
    {
        requeteEnCours.abort();
    }

    requeteEnCours = new AbortController();

    const signal = requeteEnCours.signal;

    tbody.replaceChildren();

    try {

        // Préparer les paramètres
        const params = new URLSearchParams({
            page: page,
            limit: produitsParPage,
            recherche: rechercheActuelle,
            categorie_id: categorieActuelle,
            etat_stock: etatStockActuel
        });

        const response = await fetch(`/api/produits?${params.toString()}`);

        console.log("STATUT HTTP :", response.status);

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const resultat = await response.json();

        console.log("RÉSULTAT API :", resultat);

        const produits = resultat.data;
        const pagination = resultat.pagination;

        pageActuelle = pagination.page;

        // Affichage des produits
        afficherProduits(produits);

        // Affichage de la pagination
        afficherPagination(pagination);

    } catch (error) {

        if (error.name === 'AbortError') 
        {
            return;
        }

        console.error("Erreur de chargement :", error);

        tbody.replaceChildren();

        const tr = document.createElement('tr');
        const td = document.createElement('td');

        td.colSpan = 6;
        td.className = 'empty';
        td.textContent = 'Impossible de charger les produits.';

        tr.appendChild(td);
        tbody.appendChild(tr);
    }
}


// AFFICHAGE DES PRODUITS
function afficherProduits(produits) {

    const tbody = document.getElementById('stock-rows');

    tbody.replaceChildren();

    if (!produits || produits.length === 0) {

        const tr = document.createElement('tr');
        const td = document.createElement('td');

        td.colSpan = 6;
        td.className = 'empty';

        td.textContent = rechercheActuelle
            ? 'Aucun produit correspondant à votre recherche.'
            : 'Aucun produit trouvé dans votre inventaire.';

        tr.appendChild(td);
        tbody.appendChild(tr);

        return;
    }

    produits.forEach(produit => {

        const tr = document.createElement('tr');

        // 1. NOM DU PRODUIT
        const tdNom = document.createElement('td');

        const nom = document.createElement('strong');
        nom.textContent = produit.nom ?? 'Sans nom';

        const reference = document.createElement('small');
        reference.textContent = 'REF-' + produit.id;

        tdNom.append(nom, reference);


        // 2. DESCRIPTION
        const tdDescription = document.createElement('td');

        tdDescription.textContent =
            produit.description || 'Aucune description';


        // 3. QUANTITÉ DISPONIBLE
        const tdQuantite = document.createElement('td');

        const quantite = Number(produit.quantite ?? 0);
        const seuil = Number(produit.seuil_minimum ?? 0);

        const badge = document.createElement('span');

        if (quantite === 0) {

            badge.className = 'tag red';
            badge.textContent = 'Rupture';

        } else if (quantite <= seuil) {

            badge.className = 'tag amber';
            badge.textContent = quantite + ' · Stock faible';

        } else {

            badge.className = 'tag green';
            badge.textContent = quantite + ' · Disponible';

        }

        tdQuantite.appendChild(badge);


        // 4. SEUIL MINIMUM
        const tdSeuil = document.createElement('td');

        tdSeuil.textContent = seuil;


        // 5. PRIX UNITAIRE
        const tdPrix = document.createElement('td');

        const prix = document.createElement('strong');

        prix.textContent =
            Number(produit.prix ?? 0).toLocaleString('fr-FR') + ' Ar';

        tdPrix.appendChild(prix);


        // 6. ACTIONS
        const tdActions = document.createElement('td');

        const actions = document.createElement('div');
        actions.className = 'actions';

        // Bouton détail
        const boutonDetail = document.createElement('a');
        boutonDetail.href = `/stock/${encodeURIComponent(String(produit.id))}/historique`;
        boutonDetail.className = 'button';
        boutonDetail.textContent = 'Détail';
        boutonDetail.setAttribute('aria-label', `Détail de ${produit.nom ?? 'ce produit'}`);

        // Bouton modifier
        const boutonModifier = document.createElement('button');
        boutonModifier.type = 'button';
        boutonModifier.className = 'button';
        boutonModifier.textContent = 'Modifier';

        boutonModifier.addEventListener('click', () => {
            ouvrirModificationProduit(produit);
        });


        // Bouton supprimer
        const boutonSupprimer = document.createElement('button');
        boutonSupprimer.type = 'button';
        boutonSupprimer.className = 'button button-delete';
        boutonSupprimer.textContent = 'Supprimer';

        boutonSupprimer.addEventListener('click', () => {
            supprimerProduit(produit.id);
        });

        actions.append(boutonDetail, boutonModifier, boutonSupprimer);
        tdActions.appendChild(actions);

        // 7. MOUVEMENT DE STOCK
        const tdMouvement = document.createElement('td');

        const boutonMouvement = document.createElement('button');
        boutonMouvement.type = 'button';
        boutonMouvement.className = 'button button-mouvement';
        boutonMouvement.textContent = 'Mouvement';

        boutonMouvement.addEventListener('click', () => {
            ouvrirMouvementProduit(produit);
        });

        tdMouvement.appendChild(boutonMouvement);

        


        // AJOUT DES 6 COLONNES
        tr.append(
            tdNom,
            tdDescription,
            tdQuantite,
            tdSeuil,
            tdPrix,
            tdActions,
            tdMouvement
        );

        tbody.appendChild(tr);

    });

}


// AFFICHAGE PAGINATION
function afficherPagination(pagination) {

    const info = document.getElementById('stock-count');
    const precedent = document.getElementById('stock-prev');
    const suivant = document.getElementById('stock-next');

    if (info) 
    {

        info.textContent =
            `Page ${pagination.page} / ${pagination.totalPages} — ${pagination.total} produits`;

    }

    if (precedent) 
    {

        precedent.disabled = pagination.page <= 1;

    }

    if (suivant) 
    {

        suivant.disabled =
            pagination.page >= pagination.totalPages ||
            pagination.totalPages === 0;

    }

}


// PAGE PRÉCÉDENTE
function pagePrecedente() 
{

    if (pageActuelle > 1) 
    {
        chargerProduits(pageActuelle - 1);
    }

}


// PAGE SUIVANTE
function pageSuivante() 
{

    chargerProduits(pageActuelle + 1);

}


// SUPPRESSION (à connecter à la vraie route DELETE)


async function supprimerProduit(id) {
    const confirmation = confirm(
        'Déplacer ce produit dans la corbeille ? Vous pourrez le restaurer plus tard.'
    );

    if (!confirmation) return;

    try {
        const formData = new FormData();

        const csrfInput = document.querySelector(
            '#product-form [name="csrf_token"]'
        );

        if (!csrfInput || !csrfInput.value) {
            throw new Error('Token CSRF introuvable. Actualisez la page.');
        }

        formData.append('id', id);
        formData.append('csrf_token', csrfInput.value);

        const response = await fetch('/api/produits/supprimer', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });

        const resultat = await response.json();

        if (!response.ok || resultat.success === false) {
            throw new Error(
                resultat.message || 'Impossible de déplacer le produit.'
            );
        }

        alert(resultat.message || 'Produit déplacé dans la corbeille.');
        chargerProduits(1);

    } catch (error) {
        console.error('Erreur suppression :', error);
        alert(error.message);
    }
}



// Ouvrir le formulaire avec les informations du produit
function ouvrirModificationProduit(produit) {
    const dialog = document.getElementById('dialog');
    const formulaire = document.getElementById('product-form');

    if (!dialog || !formulaire) {
        console.error('Formulaire de produit introuvable.');
        return;
    }

    formulaire.reset();

    document.getElementById('product-id').value = produit.id;
    document.getElementById('product-nom').value = produit.nom ?? '';
    document.getElementById('product-description').value =
        produit.description ?? '';

    document.getElementById('product-categorie').value =
        produit.categorie_id ?? '';

    document.getElementById('product-prix').value = produit.prix ?? 0;
    document.getElementById('product-quantite').value =
        produit.quantite ?? 0;

    document.getElementById('product-seuil').value =
        produit.seuil_minimum ?? 0;

    document.getElementById('dialog-title').textContent =
        'Modifier le produit';

    document.getElementById('save-product').textContent =
        'Enregistrer les modifications';

    dialog.showModal();
}


// Ouverture du formulaire
const boutonAjouter = document.getElementById('add-product');
const dialog = document.getElementById('dialog');
const formulaireProduit = document.getElementById('product-form');
const boutonFermer = document.getElementById('close-dialog');


// Ouverture pour ajouter un nouveau produit
if (boutonAjouter && dialog) {
    boutonAjouter.addEventListener('click', () => {
        formulaireProduit.reset();

        document.getElementById('product-id').value = '';

        document.getElementById('dialog-title').textContent =
            'Ajouter un produit';

        document.getElementById('save-product').textContent =
            'Enregistrer';

        dialog.showModal();
    });
}


// Fermeture du formulaire
if (boutonFermer && dialog) {
    boutonFermer.addEventListener('click', () => {
        dialog.close();
    });
}


// Ajout ou modification
if (formulaireProduit) {
    formulaireProduit.addEventListener('submit', async (event) => {
        event.preventDefault();

        const boutonEnregistrer =
            document.getElementById('save-product');

        const id = document.getElementById('product-id').value;

        const url = id
            ? '/api/produits/modifier'
            : '/api/produits';

        boutonEnregistrer.disabled = true;
        boutonEnregistrer.textContent = 'Enregistrement...';

        try {
            const formData = new FormData(formulaireProduit);

            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });

            const resultat = await response.json();

            if (!response.ok) {
                throw new Error(
                    resultat.message || 'Une erreur est survenue.'
                );
            }

            alert(resultat.message);

            dialog.close();
            formulaireProduit.reset();

            document.getElementById('product-id').value = '';

            chargerProduits(1);

        } catch (error) {
            console.error('Erreur produit :', error);
            alert(error.message);

        } finally {
            boutonEnregistrer.disabled = false;
            boutonEnregistrer.textContent = 'Enregistrer';
        }
    });
}





// GESTION DES MOUVEMENTS DE STOCK
const movementDialog = document.getElementById('movement-dialog');
const movementForm = document.getElementById('movement-form');
const movementMessage = document.getElementById('movement-message');

function ouvrirMouvementProduit(produit) {

    if (!movementDialog || !movementForm) {
        console.error('Formulaire de mouvement introuvable.');
        return;
    }

    movementForm.reset();

    document.getElementById('movement-product-id').value = produit.id;

    document.getElementById('movement-product-name').textContent =
        produit.nom + ' — Stock actuel : ' + produit.quantite;

    document.getElementById('movement-type').value = 'entree';

    movementMessage.textContent = '';
    movementMessage.className = 'movement-message';

    movementDialog.showModal();
}


// Fermeture de la fenêtre
const closeMovement = document.getElementById('close-movement');
const cancelMovement = document.getElementById('cancel-movement');

if (closeMovement) {
    closeMovement.addEventListener('click', () => {
        movementDialog.close();
    });
}

if (cancelMovement) {
    cancelMovement.addEventListener('click', () => {
        movementDialog.close();
    });
}


// Enregistrement du mouvement
if (movementForm) {

    movementForm.addEventListener('submit', async (event) => {

        event.preventDefault();

        const bouton = document.getElementById('save-movement');

        bouton.disabled = true;
        bouton.textContent = 'Enregistrement...';

        movementMessage.textContent = '';
        movementMessage.className = 'movement-message';

        try {

            const formData = new FormData(movementForm);

            // Vérifier le jeton CSRF
            const csrf = formData.get('csrf_token');

            if (!csrf) {
                throw new Error(
                    'Jeton CSRF absent. Actualisez la page et réessayez.'
                );
            }

            const response = await fetch('/api/mouvements', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });

            const resultat = await response.json();

            if (!response.ok || !resultat.success) {
                throw new Error(
                    resultat.message || 'Impossible d’enregistrer le mouvement.'
                );
            }

            movementMessage.textContent =
                resultat.message + ' Nouveau stock : ' +
                resultat.nouveau_stock;

            movementMessage.className =
                'movement-message movement-success';

            // Fermer après un court délai et actualiser le tableau
            setTimeout(() => {
                movementDialog.close();
                movementForm.reset();
                chargerProduits(pageActuelle);
            }, 800);

        } catch (error) {

            console.error('Erreur mouvement :', error);

            movementMessage.textContent = error.message;
            movementMessage.className =
                'movement-message movement-error';

        } finally {

            bouton.disabled = false;
            bouton.textContent = 'Enregistrer le mouvement';

        }

    });
}
