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

    const select = document.getElementById('stock-category');

    if (!select) {
        return;
    }

    try {

        const response = await fetch('/api/categories');

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const resultat = await response.json();

        const categories = resultat.data;

        // Vider les anciennes options
        select.replaceChildren();

        // Option par défaut
        const optionToutes = document.createElement('option');

        optionToutes.value = '';
        optionToutes.textContent = 'Toutes les catégories';

        select.appendChild(optionToutes);

        // Ajouter les catégories depuis la base de données
        categories.forEach(categorie => {

            const option = document.createElement('option');

            option.value = categorie.id;
            option.textContent = categorie.nom;

            select.appendChild(option);

        });

        console.log("CATÉGORIES CHARGÉES :", categories);

    } catch (error) {

        console.error("Erreur de chargement des catégories :", error);

        select.replaceChildren();

        const option = document.createElement('option');

        option.value = '';
        option.textContent = 'Erreur de chargement';

        select.appendChild(option);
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

        // Bouton modifier
        const modifier = document.createElement('button');

        modifier.type = 'button';
        modifier.className = 'button small';
        modifier.textContent = 'Modifier';

        modifier.addEventListener('click', () => {

            window.location.href =
                `/produits/modifier?id=${encodeURIComponent(produit.id)}`;

        });


        // Bouton supprimer
        const supprimer = document.createElement('button');

        supprimer.type = 'button';
        supprimer.className = 'button danger small';
        supprimer.textContent = 'Supprimer';

        supprimer.addEventListener('click', () => {

            if (confirm(`Voulez-vous supprimer "${produit.nom}" ?`)) {
                supprimerProduit(produit.id);
            }

        });

        actions.append(modifier, supprimer);

        tdActions.appendChild(actions);


        // AJOUT DES 6 COLONNES
        tr.append(
            tdNom,
            tdDescription,
            tdQuantite,
            tdSeuil,
            tdPrix,
            tdActions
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

    console.log("Produit à supprimer :", id);

    alert("La suppression doit encore être reliée à la route DELETE du backend.");
}
