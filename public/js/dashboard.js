let produitsReapprovisionnement = [];
let pageReapprovisionnement = 1;
const produitsParPage = 6;


document.addEventListener('DOMContentLoaded', () => {
    chargerDashboard();

    document.getElementById('order-period').addEventListener('change', chargerDashboard);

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
        const period = document.getElementById('order-period').value;
        const dashboardUrl = new URL('/api/dashboard', window.location.origin);
        dashboardUrl.searchParams.set('periode', period);
        const dashboardResponse = await fetch(dashboardUrl, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        if (!dashboardResponse.ok) {
            throw new Error(`Erreur HTTP ${dashboardResponse.status}`);
        }

        const data = await dashboardResponse.json();

        if (!data.success) {
            throw new Error(data.message || 'Erreur de chargement');
        }

        afficherStatistiques(data.stats, data.administration, data.gestionnaire);
        afficherEvolutionCommandes(data.commandes);
        if (data.administration) {
            afficherIndicateursAdministration(data.administration);
        }
        if (data.gestionnaire) {
            afficherIndicateursGestionnaire(data.gestionnaire);
        }
        afficherReapprovisionnement(data.reapprovisionnement);
        afficherDerniersMouvements(data.mouvements);
        afficherStockParCategorie(data.categories);

    } catch (error) {
        console.error('Dashboard :', error);

        document.getElementById('stock-stats').innerHTML =
            '<p class="empty">Impossible de charger les statistiques.</p>';

        document.getElementById('orders-today-value').textContent = '—';
        document.getElementById('order-evolution-chart').innerHTML =
            '<p class="empty">Impossible de charger l’évolution des commandes.</p>';
        const clientOrdersToday = document.getElementById('client-orders-today-value');
        if (clientOrdersToday) {
            clientOrdersToday.textContent = '—';
        }
        const managerClientOrdersToday = document.getElementById('manager-client-orders-today-value');
        if (managerClientOrdersToday) {
            managerClientOrdersToday.textContent = '—';
        }
        [
            'client-orders-evolution-chart',
            'client-revenue-evolution-chart',
            'manager-client-orders-evolution-chart'
        ].forEach(id => {
            const chart = document.getElementById(id);
            if (chart) {
                chart.innerHTML = '<p class="empty">Impossible de charger les données.</p>';
            }
        });

        document.getElementById('reorder-rows').innerHTML =
            '<tr><td colspan="4">Impossible de charger les produits.</td></tr>';

        document.getElementById('recent-movements').innerHTML =
            '<tr><td colspan="5">Impossible de charger les mouvements.</td></tr>';
    }
}

function afficherStatistiques(stats, administration = null, gestionnaire = null) {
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

    if (administration) {
        cartes.push(
            {
                titre: 'Valeur du stock',
                valeur: formatMontant(administration.valeur_stock),
                description: 'Au prix catalogue actuel'
            },
            {
                titre: 'Commandes clients sur la période',
                valeur: administration.commandes_clients.periode,
                description: 'Commandes créées'
            },
            {
                titre: 'Recettes estimées sur la période',
                valeur: formatMontant(administration.recettes_clients.periode),
                description: 'Commandes traitées'
            },
            {
                titre: 'Commandes clients à suivre',
                valeur: administration.commandes_clients_a_traiter,
                description: 'En attente, attribuées ou en préparation'
            }
        );
    }

    if (gestionnaire) {
        cartes.push(
            {
                titre: 'Commandes à attribuer',
                valeur: gestionnaire.commandes_a_attribuer,
                description: 'En attente de prise en charge'
            },
            {
                titre: 'Commandes en cours',
                valeur: gestionnaire.commandes_en_cours,
                description: 'Attribuées ou en préparation'
            },
            {
                titre: 'Traitées aujourd’hui',
                valeur: gestionnaire.commandes_traitees_aujourd_hui,
                description: 'Commandes terminées par l’équipe'
            },
            {
                titre: 'Employés actifs',
                valeur: gestionnaire.employes_actifs,
                description: 'Effectif actif dans l’application'
            }
        );
    }

    container.innerHTML = cartes.map(carte => {
        const valeurAffichee = typeof carte.valeur === 'number'
            ? carte.valeur.toLocaleString('fr-FR')
            : echapperHTML(carte.valeur);

        return `
            <article class="panel">
                <div class="pad">
                    <p class="eyebrow">${carte.titre}</p>
                    <h2>${valeurAffichee}</h2>
                    <p class="muted">${carte.description}</p>
                </div>
            </article>
        `;
    }).join('');
}

function afficherEvolutionCommandes(commandes) {
    const todayValue = document.getElementById('orders-today-value');
    todayValue.textContent = Number(commandes.aujourd_hui).toLocaleString('fr-FR');
    afficherGraphiqueEvolution(
        'order-evolution-chart',
        commandes.evolution,
        'count',
        'Aucune réception fournisseur pour cette période.'
    );
}

function afficherIndicateursAdministration(administration) {
    const clientOrdersToday = document.getElementById('client-orders-today-value');
    if (clientOrdersToday) {
        clientOrdersToday.textContent = Number(administration.commandes_clients.aujourd_hui)
            .toLocaleString('fr-FR');
    }
    afficherGraphiqueEvolution(
        'client-orders-evolution-chart',
        administration.commandes_clients.evolution,
        'count',
        'Aucune commande client pour cette période.'
    );
    afficherGraphiqueEvolution(
        'client-revenue-evolution-chart',
        administration.recettes_clients.evolution,
        'currency',
        'Aucune recette de commande traitée pour cette période.'
    );
}

function afficherIndicateursGestionnaire(gestionnaire) {
    const clientOrdersToday = document.getElementById('manager-client-orders-today-value');
    if (clientOrdersToday) {
        clientOrdersToday.textContent = Number(gestionnaire.commandes_clients.aujourd_hui)
            .toLocaleString('fr-FR');
    }
    afficherGraphiqueEvolution(
        'manager-client-orders-evolution-chart',
        gestionnaire.commandes_clients.evolution,
        'count',
        'Aucune commande client pour cette période.'
    );
}

function afficherGraphiqueEvolution(elementId, evolution, type, emptyMessage) {
    const chart = document.getElementById(elementId);
    if (!chart) {
        return;
    }
    if (!Array.isArray(evolution) || evolution.length === 0) {
        chart.innerHTML = `<p class="empty">${echapperHTML(emptyMessage)}</p>`;
        return;
    }

    const maxTotal = Math.max(...evolution.map(point => Number(point.total) || 0));
    const itemWidth = type === 'currency' ? 64 : 28;
    chart.style.setProperty('--chart-width', `${evolution.length * itemWidth}px`);
    chart.innerHTML = evolution.map(point => {
        const total = Math.max(0, Number(point.total) || 0);
        const hauteur = maxTotal > 0 ? Math.max(4, (total / maxTotal) * 100) : 2;
        const date = new Date(`${point.date}T00:00:00Z`);
        const dateLabel = Number.isNaN(date.getTime())
            ? echapperHTML(point.date)
            : date.toLocaleDateString('fr-FR', {
                day: '2-digit',
                month: '2-digit',
                timeZone: 'UTC'
            });
        const fullValue = type === 'currency' ? formatMontant(total) : total.toLocaleString('fr-FR');
        const displayValue = type === 'currency'
            ? `${new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(total)} Ar`
            : total.toLocaleString('fr-FR');
        const accessibleLabel = type === 'currency'
            ? `${dateLabel} : ${fullValue} de recettes estimées`
            : `${dateLabel} : ${fullValue} commande(s)`;

        return `
            <div class="order-chart-item ${type === 'currency' ? 'revenue-chart-item' : ''}" role="listitem" aria-label="${accessibleLabel}" title="${accessibleLabel}">
                <span>${displayValue}</span>
                <i style="height: ${hauteur}%"></i>
                <small>${dateLabel}</small>
            </div>
        `;
    }).join('');
}

function formatMontant(value) {
    const amount = Number(value);
    return `${(Number.isFinite(amount) ? amount : 0).toLocaleString('fr-FR', {
        maximumFractionDigits: 2
    })} Ar`;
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