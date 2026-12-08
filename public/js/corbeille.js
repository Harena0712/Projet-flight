
document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('trash-table-body');
    const trashCount = document.getElementById('trash-count');
    const refreshButton = document.getElementById('refresh-trash');
    const message = document.getElementById('trash-message');

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content || '';

    // Afficher un message
    function afficherMessage(texte, erreur = false) {
        message.textContent = texte;
        message.className = erreur ? 'message-error' : 'message-success';
    }

    // Échapper les caractères HTML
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

        const dateISO = String(date).replace(' ', 'T') + 'Z';
        const parsed = new Date(dateISO);

        if (Number.isNaN(parsed.getTime())) {
            return date;
        }

        return new Intl.DateTimeFormat('fr-FR', {
            dateStyle: 'short',
            timeStyle: 'short',
            timeZone: 'Indian/Antananarivo'
        }).format(parsed);
    }

    // Charger les produits supprimés
    async function chargerCorbeille() {
        tableBody.innerHTML = `
            <tr>
                <td colspan="6">Chargement des produits...</td>
            </tr>
        `;

        trashCount.textContent = 'Chargement...';

        try {
            const response = await fetch('/api/corbeille', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const resultat = await response.json();

            if (!response.ok || !resultat.success) {
                throw new Error(
                    resultat.message || 'Impossible de charger la corbeille.'
                );
            }

            afficherProduits(resultat.data || []);

        } catch (error) {
            console.error('Erreur corbeille :', error);

            tableBody.innerHTML = `
                <tr>
                    <td colspan="6">
                        Impossible de charger les produits.
                    </td>
                </tr>
            `;

            trashCount.textContent = 'Erreur';
            afficherMessage(error.message, true);
        }
    }

    // Afficher les produits
    function afficherProduits(produits) {
        trashCount.textContent = `${produits.length} produit(s)`;

        if (produits.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="6">
                        La corbeille est vide.
                    </td>
                </tr>
            `;
            return;
        }

        tableBody.innerHTML = '';

        produits.forEach(produit => {
            const tr = document.createElement('tr');

            const nom = echapper(produit.nom);
            const categorie = echapper(produit.categorie_nom || 'Sans catégorie');
            const prix = echapper(formaterPrix(produit.prix));
            const quantite = echapper(produit.quantite);
            const date = echapper(formaterDate(produit.deleted_at));

            tr.innerHTML = `
                <td><strong>${nom}</strong></td>
                <td>${categorie}</td>
                <td>${prix}</td>
                <td>${quantite}</td>
                <td>${date}</td>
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

    // Gestion des boutons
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

                await chargerCorbeille();

            } catch (error) {
                afficherMessage(error.message, true);
                bouton.disabled = false;
            }
        }

        if (action === 'delete') {
            if (!confirm(
                'Supprimer définitivement ce produit ?\n\n' +
                'Attention : son historique de mouvements sera également supprimé. ' +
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
                    resultat.message || 'Produit supprimé définitivement.'
                );

                await chargerCorbeille();

            } catch (error) {
                afficherMessage(error.message, true);
                bouton.disabled = false;
            }
        }
    });

    // Actualiser
    refreshButton.addEventListener('click', chargerCorbeille);

    // Premier chargement
    chargerCorbeille();
});
