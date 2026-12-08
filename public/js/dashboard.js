let produitsReapprovisionnement = [];
let pageReapprovisionnement = 1;
const produitsParPage = 3;


document.addEventListener('DOMContentLoaded', () => {
    chargerDashboard();

    document.getElementById('reorder-prev').addEventListener('click', () => {
        if (pageReapprovisionnement > 1) {
            pageReapprovisionnement--;
            afficherPageReapprovisionnement();
        }
    });

    document.getElementById('reorder-next').addEventListener('click', () => {
        const totalPages = Math.ceil(
            produitsReapprovisionnement.length / produitsParPage
        );

        if (pageReapprovisionnement < totalPages) {
            pageReapprovisionnement++;
            afficherPageReapprovisionnement();
        }
    });
});

async function chargerDashboard() {
    try {
        const response = await fetch('/api/dashboard', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || 'Erreur de chargement');
        }

        afficherStatistiques(data.stats);
        afficherReapprovisionnement(data.reapprovisionnement);
        afficherDerniersMouvements(data.mouvements);
        afficherStockParCategorie(data.categories);

    } catch (error) {
        console.error('Dashboard :', error);

        document.getElementById('stock-stats').innerHTML =
            '<p class="empty">Impossible de charger les statistiques.</p>';

        document.getElementById('reorder-rows').innerHTML =
            '<tr><td colspan="4">Impossible de charger les produits.</td></tr>';

        document.getElementById('recent-movements').innerHTML =
            '<tr><td colspan="5">Impossible de charger les mouvements.</td></tr>';
    }
}

function afficherStatistiques(stats) {
    const container = document.getElementById('stock-stats');

    const cartes = [
        {
            titre: 'Produits enregistrés',
            valeur: stats.total_produits,
            description: 'Références actives'
        },
        {
            titre: 'Unités en stock',
            valeur: stats.quantite_totale,
            description: 'Quantité totale disponible'
        },
        {
            titre: 'Stock faible',
            valeur: stats.produits_faibles,
            description: 'Produits sous surveillance'
        },
        {
            titre: 'Ruptures de stock',
            valeur: stats.produits_rupture,
            description: 'Produits indisponibles'
        }
    ];

    container.innerHTML = cartes.map(carte => `
        <article class="panel">
            <div class="pad">
                <p class="eyebrow">${carte.titre}</p>
                <h2>${Number(carte.valeur).toLocaleString('fr-FR')}</h2>
                <p class="muted">${carte.description}</p>
            </div>
        </article>
    `).join('');
}

function afficherReapprovisionnement(produits) {
    produitsReapprovisionnement = produits;
    pageReapprovisionnement = 1;

    afficherPageReapprovisionnement();
}

function afficherPageReapprovisionnement() {
    const tbody = document.getElementById('reorder-rows');
    const info = document.getElementById('reorder-info');
    const boutonPrecedent = document.getElementById('reorder-prev');
    const boutonSuivant = document.getElementById('reorder-next');

    const total = produitsReapprovisionnement.length;
    const totalPages = Math.ceil(total / produitsParPage);

    if (total === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="empty">
                    Aucun produit à réapprovisionner.
                </td>
            </tr>
        `;

        info.textContent = 'Aucun produit à afficher';
        boutonPrecedent.disabled = true;
        boutonSuivant.disabled = true;
        return;
    }

    // Calcul des produits à afficher
    const debut = (pageReapprovisionnement - 1) * produitsParPage;
    const fin = debut + produitsParPage;

    const produitsPage = produitsReapprovisionnement.slice(debut, fin);

    tbody.innerHTML = produitsPage.map(produit => {
        const rupture = Number(produit.quantite) === 0;

        return `
            <tr>
                <td>${echapperHTML(produit.nom)}</td>

                <td>
                    <span class="tag ${rupture ? 'red' : 'amber'}">
                        ${produit.quantite} unité(s)
                    </span>
                </td>

                <td>${produit.seuil_minimum}</td>

                <td>
                    <a href="/stock" class="button">
                        Voir le stock
                    </a>
                </td>
            </tr>
        `;
    }).join('');

    // Informations de pagination
    info.textContent =
        `Affichage ${debut + 1} à ${Math.min(fin, total)} sur ${total} produits`;

    boutonPrecedent.disabled = pageReapprovisionnement === 1;
    boutonSuivant.disabled = pageReapprovisionnement >= totalPages;
}

function afficherDerniersMouvements(mouvements) {
    const tbody = document.getElementById('recent-movements');

    if (!mouvements.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="5" class="empty">
                    Aucun mouvement enregistré.
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = mouvements.map(mouvement => {
        const entree = mouvement.type === 'entree';
        const signe = entree ? '+' : '-';
        const classe = entree ? 'green' : 'red';

        const date = new Date(
            mouvement.date_mouvement.replace(' ', 'T')
        );

        return `
            <tr>
                <td>
                    ${Number.isNaN(date.getTime())
                        ? echapperHTML(mouvement.date_mouvement)
                        : date.toLocaleDateString('fr-FR')}
                </td>
                <td>${echapperHTML(mouvement.produit_nom)}</td>
                <td>
                    <span class="tag ${classe}">
                        ${entree ? 'Entrée' : 'Sortie'}
                    </span>
                </td>
                <td>${signe}${mouvement.quantite}</td>
                <td>${mouvement.reste}</td>
            </tr>
        `;
    }).join('');
}

function echapperHTML(texte) {
    const element = document.createElement('div');
    element.textContent = texte ?? '';
    return element.innerHTML;
}


function afficherStockParCategorie(categories) {
    const container = document.getElementById('category-value');

    if (!categories || categories.length === 0) {
        container.innerHTML = `
            <p class="empty">
                Aucune catégorie enregistrée.
            </p>
        `;
        return;
    }

    // Calcul du stock total de toutes les catégories
    const stockTotal = categories.reduce((total, categorie) => {
        return total + Number(categorie.quantite_totale);
    }, 0);

    container.innerHTML = `
        <div class="category-stock-list">
            ${categories.map(categorie => {
                const quantite = Number(categorie.quantite_totale);
                const nombreProduits = Number(categorie.nombre_produits);

                // Pourcentage de cette catégorie dans le stock total
                const pourcentage = stockTotal > 0
                    ? Math.round((quantite / stockTotal) * 100)
                    : 0;

                return `
                    <div class="category-stock-item">

                        <div class="category-stock-heading">
                            <span class="category-stock-name">
                                ${echapperHTML(categorie.nom)}
                            </span>

                            <strong>
                                ${quantite.toLocaleString('fr-FR')} unité(s)
                            </strong>
                        </div>

                        <div
                            class="category-progress"
                            role="progressbar"
                            aria-label="Part du stock pour ${echapperHTML(categorie.nom)}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="${pourcentage}"
                        >
                            <span style="width: ${pourcentage}%"></span>
                        </div>

                        <div class="category-stock-footer">
                            <span>
                                ${nombreProduits}
                                produit(s)
                            </span>

                            <span>
                                ${pourcentage}% du stock
                            </span>
                        </div>

                    </div>
                `;
            }).join('')}
        </div>

        <div class="category-stock-total">
            <span>Stock total</span>
            <strong>${stockTotal.toLocaleString('fr-FR')} unités</strong>
        </div>
    `;
}