const mouvementsParPage = 5;

let mouvementPageActuelle = 1;
let mouvementRecherche = '';
let mouvementType = '';
let mouvementDelaiRecherche = null;
let mouvementRequete = null;

document.addEventListener('DOMContentLoaded', () => {
    const recherche = document.getElementById('movement-search');
    const filtreType = document.getElementById('movement-type');
    const precedent = document.getElementById('movement-prev');
    const suivant = document.getElementById('movement-next');

    if (!recherche || !filtreType) {
        console.error('Les éléments de recherche des mouvements sont introuvables.');
        return;
    }

    // Recherche avec délai de 400 ms
    recherche.addEventListener('input', () => {
        clearTimeout(mouvementDelaiRecherche);

        mouvementDelaiRecherche = setTimeout(() => {
            mouvementRecherche = recherche.value.trim();
            chargerMouvements(1);
        }, 400);
    });

    // Filtre par type
    filtreType.addEventListener('change', () => {
        mouvementType = filtreType.value;
        chargerMouvements(1);
    });

    // Page précédente
    precedent?.addEventListener('click', () => {
        if (mouvementPageActuelle > 1) {
            chargerMouvements(mouvementPageActuelle - 1);
        }
    });

    // Page suivante
    suivant?.addEventListener('click', () => {
        chargerMouvements(mouvementPageActuelle + 1);
    });

    chargerMouvements(1);
});



//Charger les mouvements depuis l'API.

async function chargerMouvements(page = 1) {
    const tbody = document.getElementById('movement-rows');

    if (!tbody) return;

    if (mouvementRequete) {
        mouvementRequete.abort();
    }

    mouvementRequete = new AbortController();

    tbody.replaceChildren();

    const ligneChargement = document.createElement('tr');
    const celluleChargement = document.createElement('td');

    celluleChargement.colSpan = 6;
    celluleChargement.textContent = 'Chargement des mouvements...';

    ligneChargement.appendChild(celluleChargement);
    tbody.appendChild(ligneChargement);

    const params = new URLSearchParams({
        page: page,
        limit: mouvementsParPage,
        recherche: mouvementRecherche,
        type: mouvementType
    });

    try {
        const response = await fetch(
            `/api/mouvements?${params.toString()}`,
            {
                method: 'GET',
                credentials: 'same-origin',
                signal: mouvementRequete.signal
            }
        );

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const resultat = await response.json();

        if (!resultat.success) {
            throw new Error(resultat.message || 'Erreur de chargement.');
        }

        mouvementPageActuelle = resultat.pagination.page;

        afficherMouvements(resultat.data);
        afficherPaginationMouvements(resultat.pagination);

    } catch (error) {
        if (error.name === 'AbortError') return;

        console.error('Erreur mouvements :', error);

        afficherErreurMouvements();
    }
}



//Afficher les mouvements dans le tableau.

function afficherMouvements(mouvements) {
    const tbody = document.getElementById('movement-rows');

    if (!tbody) return;

    tbody.replaceChildren();

    if (!mouvements || mouvements.length === 0) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');

        td.colSpan = 6;
        td.className = 'empty';
        td.textContent = 'Aucun mouvement trouvé.';

        tr.appendChild(td);
        tbody.appendChild(tr);

        return;
    }

    mouvements.forEach(mouvement => {
        const tr = document.createElement('tr');

        // Référence
        const tdReference = document.createElement('td');
        const reference = document.createElement('strong');

        reference.textContent =
            'MVT-' + String(mouvement.id).padStart(5, '0');

        tdReference.appendChild(reference);

        // Nom du produit
        const tdProduit = document.createElement('td');

        tdProduit.textContent = mouvement.produit_nom || 'Produit inconnu';

        // Date
        const tdDate = document.createElement('td');

        const date = new Date(
            String(mouvement.date_mouvement).replace(' ', 'T')
        );

        tdDate.textContent = isNaN(date.getTime())
            ? mouvement.date_mouvement
            : date.toLocaleString('fr-FR');

        // Type
        const tdType = document.createElement('td');
        const badge = document.createElement('span');

        if (mouvement.type === 'entree') {
            badge.className = 'tag green';
            badge.textContent = 'Entrée';
        } else {
            badge.className = 'tag red';
            badge.textContent = 'Sortie';
        }

        tdType.appendChild(badge);

        // Quantité
        const tdQuantite = document.createElement('td');
        const quantite = document.createElement('strong');

        const signe = mouvement.type === 'entree' ? '+' : '-';

        quantite.textContent =
            signe + Number(mouvement.quantite).toLocaleString('fr-FR');

        tdQuantite.appendChild(quantite);

        // Reste calculé par le serveur
        const tdReste = document.createElement('td');

        tdReste.textContent =
            Number(mouvement.reste).toLocaleString('fr-FR') + ' unités';

        tr.append(
            tdReference,
            tdProduit,
            tdDate,
            tdType,
            tdQuantite,
            tdReste
        );

        tbody.appendChild(tr);
    });
}



//Afficher les informations de pagination.

function afficherPaginationMouvements(pagination) {
    const info = document.getElementById('movement-count');
    const precedent = document.getElementById('movement-prev');
    const suivant = document.getElementById('movement-next');

    if (info) {
        if (pagination.total === 0) {
            info.textContent = 'Aucun mouvement';
        } else {
            info.textContent =
                `Page ${pagination.page} / ${pagination.totalPages}` +
                ` — ${pagination.total} mouvements`;
        }
    }

    if (precedent) {
        precedent.disabled = pagination.page <= 1;
    }

    if (suivant) {
        suivant.disabled =
            pagination.page >= pagination.totalPages ||
            pagination.totalPages === 0;
    }
}



//Afficher une erreur dans le tableau.

function afficherErreurMouvements() {
    const tbody = document.getElementById('movement-rows');

    if (!tbody) return;

    tbody.replaceChildren();

    const tr = document.createElement('tr');
    const td = document.createElement('td');

    td.colSpan = 6;
    td.className = 'empty';
    td.textContent = 'Impossible de charger les mouvements.';

    tr.appendChild(td);
    tbody.appendChild(tr);
}