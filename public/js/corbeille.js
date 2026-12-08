
document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('trash-table-body');
    const trashCount = document.getElementById('trash-count');
    const refreshButton = document.getElementById('refresh-trash');
    const message = document.getElementById('trash-message');

    const searchInput = document.getElementById('trash-search');
    const limitSelect = document.getElementById('trash-limit');
    const prevButton = document.getElementById('trash-prev');
    const nextButton = document.getElementById('trash-next');
    const pageInfo = document.getElementById('trash-page-info');

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content || '';

    let currentPage = 1;
    let currentLimit = Number(limitSelect.value) || 5;
    let totalPages = 1;
    let searchTimer = null;
    let requeteEnCours = null;

    // Afficher un message
    function afficherMessage(texte, erreur = false) {
        message.textContent = texte;
        message.className = erreur
            ? 'message-error'
            : 'message-success';
    }

    // Échapper le HTML
    function echapper(texte) {
        const div = document.createElement('div');
        div.textContent = texte ?? '';
        return div.innerHTML;
    }

    // Formater le prix
    function formaterPrix(prix) {
        return new Intl.NumberFormat('fr-FR', {
            maximumFractionDigits: 0
        }).format(Number(prix) || 0) + ' Ar';
    }

    // Formater la date
    function formaterDate(date) {
        if (!date) return 'Date inconnue';

        const valeur = String(date);
        const dateISO = valeur.includes('T')
            ? valeur
            : valeur.replace(' ', 'T') + 'Z';

        const parsed = new Date(dateISO);

        if (Number.isNaN(parsed.getTime())) {
            return valeur;
        }

        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'short',
            timeStyle: 'short',
            timeZone: 'Indian/Antananarivo'
        }).format(parsed);
    }

    // Charger les produits supprimés
    async function chargerCorbeille(page = 1) {
        currentPage = page;

        // Annuler la précédente requête si elle existe
        if (requeteEnCours) {
            requeteEnCours.abort();
        }

        requeteEnCours = new AbortController();

        tableBody.innerHTML = `
            <tr>
                <td colspan="6">Chargement des produits...</td>
            </tr>
        `;

        try {
            const recherche = searchInput.value.trim();

            const params = new URLSearchParams();

            params.set('page', String(currentPage));
            params.set('limit', String(currentLimit));
            params.set('search', recherche);

            const url = '/api/corbeille?' + params.toString();

            console.log('Recherche corbeille :', recherche);
            console.log('URL API :', url);

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                signal: requeteEnCours.signal,
                headers: {
                    'Accept': 'application/json'
                }
            });

            const resultat = await response.json();

            if (!response.ok || !resultat.success) {
                throw new Error(
                    resultat.message ||
                    'Impossible de charger la corbeille.'
                );
            }

            // Afficher uniquement les résultats reçus
            afficherProduits(resultat.data || []);

            const pagination = resultat.pagination;

            currentPage = Number(pagination.page) || 1;
            currentLimit = Number(pagination.limit) || 5;
            totalPages = Number(pagination.totalPages) || 0;

            trashCount.textContent =
                `${pagination.total} produit(s) supprimé(s)`;

            pageInfo.textContent =
                `Page ${currentPage} / ${Math.max(totalPages, 1)}`;

            prevButton.disabled = currentPage <= 1;

            nextButton.disabled =
                totalPages === 0 || currentPage >= totalPages;

            afficherMessage('');

        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            console.error('Erreur corbeille :', error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="6">
                        Impossible de charger les produits.
                    </td>
                </tr>
            `;

            trashCount.textContent = 'Erreur';
            pageInfo.textContent = 'Page indisponible';

            prevButton.disabled = true;
            nextButton.disabled = true;

            afficherMessage(error.message, true);

        } finally {
            requeteEnCours = null;
        }
    }

    // Afficher les produits dans le tableau
    function afficherProduits(produits) {
        tableBody.innerHTML = '';

        if (!produits.length) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6">
                        Aucun produit trouvé dans la corbeille.
                    </td>
                </tr>
            `;
            return;
        }

        produits.forEach(produit => {
            const tr = document.createElement('tr');

            tr.innerHTML = `
                <td>
                    <strong>${echapper(produit.nom)}</strong>
                </td>

                <td>
                    ${echapper(produit.categorie_nom || 'Sans catégorie')}
                </td>

                <td>
                    ${echapper(formaterPrix(produit.prix))}
                </td>

                <td>
                    ${echapper(produit.quantite)}
                </td>

                <td>
                    ${echapper(formaterDate(produit.deleted_at))}
                </td>

                <td>
                    <div class="trash-actions">
                        <button
                            type="button"
                            class="trash-restore"
                            data-action="restore"
                            data-id="${Number(produit.id)}">
                            Restaurer
                        </button>

                        <button
                            type="button"
                            class="trash-delete"
                            data-action="delete"
                            data-id="${Number(produit.id)}">
                            Supprimer
                        </button>
                    </div>
                </td>
            `;

            tableBody.appendChild(tr);
        });
    }

    // Envoyer une action au serveur
    async function envoyerAction(url, id) {
        const formData = new FormData();

        formData.append('id', id);
        formData.append('csrf_token', csrfToken);

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        const resultat = await response.json();

        if (!response.ok || !resultat.success) {
            throw new Error(
                resultat.message || 'Une erreur est survenue.'
            );
        }

        return resultat;
    }

    // Gestion des boutons Restaurer et Supprimer
    tableBody.addEventListener('click', async event => {
        const bouton = event.target.closest('button[data-action]');

        if (!bouton) return;

        const id = Number(bouton.dataset.id);
        const action = bouton.dataset.action;

        if (!Number.isInteger(id) || id <= 0) return;

        if (action === 'restore') {
            if (!confirm('Voulez-vous restaurer ce produit ?')) {
                return;
            }

            bouton.disabled = true;

            try {
                const resultat = await envoyerAction(
                    '/api/corbeille/restaurer',
                    id
                );

                afficherMessage(
                    resultat.message || 'Produit restauré avec succès.'
                );

                await chargerCorbeille(currentPage);

            } catch (error) {
                afficherMessage(error.message, true);
                bouton.disabled = false;
            }
        }

        if (action === 'delete') {
            if (!confirm(
                'Supprimer définitivement ce produit ?\n\n' +
                'Son historique de mouvements sera également supprimé. ' +
                'Cette action est irréversible.'
            )) {
                return;
            }

            bouton.disabled = true;

            try {
                const resultat = await envoyerAction(
                    '/api/corbeille/supprimer-definitivement',
                    id
                );

                afficherMessage(
                    resultat.message ||
                    'Produit supprimé définitivement.'
                );

                await chargerCorbeille(currentPage);

            } catch (error) {
                afficherMessage(error.message, true);
                bouton.disabled = false;
            }
        }
    });

    // Recherche automatique
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            chargerCorbeille(1);
        }, 350);
    });

    // Nombre de produits par page
    limitSelect.addEventListener('change', () => {
        currentLimit = Number(limitSelect.value) || 5;
        chargerCorbeille(1);
    });

    // Page précédente
    prevButton.addEventListener('click', () => {
        if (currentPage > 1) {
            chargerCorbeille(currentPage - 1);
        }
    });

    // Page suivante
    nextButton.addEventListener('click', () => {
        if (currentPage < totalPages) {
            chargerCorbeille(currentPage + 1);
        }
    });

    // Actualiser
    refreshButton.addEventListener('click', () => {
        chargerCorbeille(currentPage);
    });

    // Premier chargement
    chargerCorbeille(1);
});
