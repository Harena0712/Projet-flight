(() => {
    const form = document.querySelector('[data-history-filters]');
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const results = document.querySelector('[data-history-results]');
    const error = document.querySelector('[data-history-error]');
    const clearButton = form.querySelector('[data-clear-history]');
    const searchInput = form.querySelector('input[name="search"]');
    const actionSelect = form.querySelector('select[name="action"]');
    let debounceTimer;
    let activeRequest;

    const applyFilters = async () => {
        window.clearTimeout(debounceTimer);
        activeRequest?.abort();

        const url = new URL(form.getAttribute('action'), window.location.origin);
        for (const [name, value] of new FormData(form)) {
            if (typeof value === 'string' && value !== '') {
                url.searchParams.set(name, value);
            }
        }

        const requestController = new AbortController();
        activeRequest = requestController;
        results.setAttribute('aria-busy', 'true');
        error.hidden = true;

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: requestController.signal,
            });
            if (!response.ok) {
                throw new Error('Impossible de charger les actions filtrées.');
            }

            const document = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextTable = document.querySelector('[data-history-table]');
            const nextPagination = document.querySelector('[data-history-pagination]');
            if (!nextTable || !nextPagination) {
                throw new Error('La réponse du serveur ne contient pas l’historique attendu.');
            }

            results.querySelector('[data-history-table]').replaceWith(nextTable);
            results.querySelector('[data-history-pagination]').replaceWith(nextPagination);
            window.history.replaceState(null, '', url.pathname + url.search);
            clearButton.hidden = !url.searchParams.has('search') && !url.searchParams.has('action');
        } catch (requestError) {
            if (requestError.name !== 'AbortError') {
                error.textContent = requestError.message || 'Une erreur est survenue pendant le filtrage.';
                error.hidden = false;
            }
        } finally {
            if (activeRequest === requestController) {
                results.removeAttribute('aria-busy');
            }
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        applyFilters();
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        activeRequest?.abort();
        debounceTimer = window.setTimeout(applyFilters, 300);
    });

    actionSelect.addEventListener('change', applyFilters);

    clearButton.addEventListener('click', () => {
        form.reset();
        applyFilters();
        searchInput.focus();
    });
})();
