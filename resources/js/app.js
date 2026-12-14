import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Los selectores de país e idioma se aplican al cambiar, sin botón.
document.querySelectorAll('form[data-autosubmit] select').forEach((select) => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
