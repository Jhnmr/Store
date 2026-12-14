import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

// Los selectores de país e idioma se aplican al cambiar, sin botón.
document.querySelectorAll('form[data-autosubmit] select').forEach((select) => {
    select.addEventListener('change', () => select.form.requestSubmit());
});

// Formularios que piden confirmación antes de enviarse (p. ej. eliminar).
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Ficha de producto: galería y selector de variantes.
document.querySelectorAll('[data-gallery-src]').forEach((button) => {
    button.addEventListener('click', () => {
        const main = document.getElementById('main-image');
        if (main) main.src = button.dataset.gallerySrc;
    });
});

const variantData = document.getElementById('variant-data');
if (variantData) {
    const { variants, labels } = JSON.parse(variantData.textContent);
    const form = document.getElementById('product-form');
    const price = document.getElementById('variant-price');
    const availability = document.getElementById('variant-availability');
    const sku = document.getElementById('variant-sku');

    const update = () => {
        const selected = [...form.querySelectorAll('[data-option-value]:checked')].map((input) => Number(input.value)).sort((a, b) => a - b);
        const variant = variants.find((item) => item.values.length === selected.length && item.values.every((id, index) => id === selected[index]));

        if (!variant) {
            availability.textContent = labels.missing;
            availability.className = 'text-danger';
            sku.textContent = '';
            return;
        }

        price.textContent = variant.price;
        availability.textContent = variant.available ? labels.available : labels.unavailable;
        availability.className = variant.available ? 'text-success' : 'text-danger';
        sku.textContent = variant.sku ? `${labels.sku}: ${variant.sku}` : '';
    };

    form.addEventListener('submit', (event) => event.preventDefault());
    form.addEventListener('change', update);
    update();
}
