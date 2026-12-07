document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-manual-entry]').forEach(input => {
        const enableManualEntry = () => input.removeAttribute('readonly');
        input.addEventListener('pointerdown', enableManualEntry, { once: true });
        input.addEventListener('focus', enableManualEntry, { once: true });
    });

    const themeButton = document.getElementById('theme');
    let savedTheme = null;

    try {
        savedTheme = localStorage.getItem('stockroom-theme');
    } catch (error) {
        console.warn('Impossible de lire la préférence de thème.', error);
    }

    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
    }

    if (!themeButton) {
        return;
    }

    const updateButton = () => {
        const isDark = document.documentElement.classList.contains('dark');
        themeButton.setAttribute('aria-pressed', String(isDark));
        themeButton.textContent = isDark ? 'Mode clair' : 'Mode sombre';
    };

    updateButton();
    themeButton.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        themeButton.setAttribute('aria-pressed', String(isDark));
        themeButton.textContent = isDark ? 'Mode clair' : 'Mode sombre';

        try {
            localStorage.setItem('stockroom-theme', isDark ? 'dark' : 'light');
        } catch (error) {
            console.warn('Impossible d’enregistrer la préférence de thème.', error);
        }
    });
});
