(() => {
    const container = document.getElementById('order-lines');
    const template = document.getElementById('order-line-template');
    const addButton = document.getElementById('add-order-line');
    const form = document.querySelector('form[action="/commandes"]');

    if (!container || !template || !addButton || !form) {
        return;
    }

    let nextIndex = container.querySelectorAll('.order-line-row').length;
    const maxLines = 50;

    const updateControls = () => {
        const lines = container.querySelectorAll('.order-line-row');
        addButton.disabled = lines.length >= maxLines;
        lines.forEach((line) => {
            const removeButton = line.querySelector('.remove-order-line');
            if (removeButton) {
                removeButton.disabled = lines.length === 1;
            }
        });
        updateTotal();
    };

    const updateTotal = () => {
        let total = 0;
        container.querySelectorAll('.order-line-row').forEach((line) => {
            const quantity = Number(line.querySelector('[name$="[quantite]"]')?.value);
            const price = Number(line.querySelector('[name$="[prix_unitaire]"]')?.value);
            if (Number.isFinite(quantity) && Number.isFinite(price) && quantity > 0 && price >= 0) {
                total += quantity * price;
            }
        });
        const totalElement = document.getElementById('order-total');
        if (totalElement) {
            totalElement.textContent = `${total.toLocaleString('fr-FR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            })} Ar`;
        }
    };

    addButton.addEventListener('click', () => {
        if (container.querySelectorAll('.order-line-row').length >= maxLines) {
            return;
        }

        const fragment = template.content.cloneNode(true);
        fragment.querySelectorAll('[id], [name], [for]').forEach((element) => {
            ['id', 'name', 'for'].forEach((attribute) => {
                if (element.hasAttribute(attribute)) {
                    element.setAttribute(
                        attribute,
                        element.getAttribute(attribute).replace(/__INDEX__/g, String(nextIndex))
                    );
                }
            });
        });
        nextIndex += 1;
        container.appendChild(fragment);
        updateControls();
    });

    container.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-order-line');
        if (!removeButton || container.querySelectorAll('.order-line-row').length === 1) {
            return;
        }
        removeButton.closest('.order-line-row').remove();
        updateControls();
    });

    container.addEventListener('input', (event) => {
        if (event.target.matches('[name$="[quantite]"], [name$="[prix_unitaire]"]')) {
            updateTotal();
        }
    });

    container.addEventListener('change', (event) => {
        if (!event.target.matches('select[name$="[produit_id]"]')) {
            return;
        }
        const priceInput = event.target.closest('.order-line-row').querySelector('[name$="[prix_unitaire]"]');
        const selectedOption = event.target.selectedOptions[0];
        if (priceInput && selectedOption?.dataset.price) {
            priceInput.value = selectedOption.dataset.price;
            updateTotal();
        }
    });

    form.addEventListener('submit', () => {
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Enregistrement...';
        }
    });

    updateControls();
})();
