// Shows a spinner on any form that has a data-loading attribute while it submits.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-loading]').forEach((form) => {
        form.addEventListener('submit', () => {
            const button = form.querySelector('button[type="submit"]');
            if (!button) {
                return;
            }

            button.disabled = true;
            button.textContent = '';
            const spinner = document.createElement('span');
            spinner.className = 'spinner';
            spinner.setAttribute('aria-hidden', 'true');
            button.append(spinner, ' ' + form.dataset.loading);
        });
    });
});
