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

    form.addEventListener('submit', () => {
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Enregistrement...';
        }
    });

    updateControls();
})();
