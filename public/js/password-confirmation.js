document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action="/inscription"]');
    const password = document.getElementById('password');
    const confirmation = document.getElementById('password-confirmation');
    const message = document.getElementById('password-match-message');

    if (!form || !password || !confirmation || !message) {
        return;
    }

    const validateConfirmation = () => {
        const mismatch = confirmation.value !== '' && password.value !== confirmation.value;
        const errorMessage = mismatch ? 'Les mots de passe ne correspondent pas.' : '';

        confirmation.setCustomValidity(errorMessage);
        confirmation.setAttribute('aria-invalid', mismatch ? 'true' : 'false');
        message.textContent = errorMessage;
        message.hidden = !mismatch;

        return !mismatch;
    };

    password.addEventListener('input', validateConfirmation);
    confirmation.addEventListener('input', validateConfirmation);
    confirmation.addEventListener('blur', validateConfirmation);

    form.addEventListener('submit', (event) => {
        if (!validateConfirmation()) {
            event.preventDefault();
            confirmation.focus();
        }
    });
});
