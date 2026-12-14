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
    const variantInput = document.getElementById('variant-id');
    const addButton = document.getElementById('add-to-cart');

    const update = () => {
        const selected = [...form.querySelectorAll('[data-option-value]:checked')].map((input) => Number(input.value)).sort((a, b) => a - b);
        const variant = variants.find((item) => item.values.length === selected.length && item.values.every((id, index) => id === selected[index]));

        if (addButton) addButton.disabled = !variant || !variant.available;
        if (!variant) {
            availability.textContent = labels.missing;
            availability.className = 'text-danger';
            sku.textContent = '';
            return;
        }

        if (variantInput) variantInput.value = variant.id;

        price.textContent = variant.price;
        availability.textContent = variant.available ? labels.available : labels.unavailable;
        availability.className = variant.available ? 'text-success' : 'text-danger';
        sku.textContent = variant.sku ? `${labels.sku}: ${variant.sku}` : '';
    };

    form.addEventListener('change', update);
    update();
}

// Checkout: al cambiar el departamento/provincia se recalculan las formas de entrega,
// y los campos de dirección se ocultan si se elige retirar en tienda.
const checkout = document.getElementById('checkout-form');
if (checkout) {
    const region = checkout.querySelector('#region_id');
    const container = document.getElementById('shipping-options');
    const addressFields = document.getElementById('address-fields');
    const template = document.getElementById('shipping-option-template');
    const labels = JSON.parse(document.getElementById('checkout-labels').textContent);

    const toggleAddress = () => {
        const chosen = checkout.querySelector('input[name="shipping"]:checked');
        addressFields.hidden = chosen ? chosen.dataset.needsAddress === '0' : false;
    };

    const render = (options) => {
        const previous = checkout.querySelector('input[name="shipping"]:checked')?.value;
        container.replaceChildren();
        const title = document.createElement('div');
        title.className = 'form-label';
        title.textContent = labels.title;
        container.append(title);

        options.forEach((option, index) => {
            const node = template.content.firstElementChild.cloneNode(true);
            const input = node.querySelector('input');
            const label = node.querySelector('label');
            input.id = `ship-${option.key}`;
            input.value = option.key;
            input.dataset.needsAddress = option.needs_address ? '1' : '0';
            input.checked = previous ? previous === option.key : index === 0;
            label.htmlFor = input.id;
            label.textContent = `${option.label} — ${option.price}${option.delivery_time ? ` (${option.delivery_time})` : ''}`;
            container.append(node);
        });

        if (!options.some((option) => option.needs_address)) {
            const note = document.createElement('p');
            note.className = 'small text-body-secondary mb-0';
            note.textContent = labels.empty;
            container.append(note);
        }
        if (!checkout.querySelector('input[name="shipping"]:checked')) {
            checkout.querySelector('input[name="shipping"]')?.click();
        }
        toggleAddress();
    };

    region.addEventListener('change', async () => {
        const url = new URL(checkout.dataset.shippingUrl, window.location.origin);
        url.searchParams.set('region', region.value);
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (response.ok) render((await response.json()).options);
    });
    checkout.addEventListener('change', (event) => {
        if (event.target.name === 'shipping') toggleAddress();
    });
    toggleAddress();
}
