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
    const stockAlert = document.getElementById('stock-alert');

    const update = () => {
        const selected = [...form.querySelectorAll('[data-option-value]:checked')].map((input) => Number(input.value)).sort((a, b) => a - b);
        const variant = variants.find((item) => item.values.length === selected.length && item.values.every((id, index) => id === selected[index]));

        if (addButton) addButton.disabled = !variant || !variant.available;
        if (!variant) {
            if (stockAlert) stockAlert.hidden = true;
            availability.textContent = labels.missing;
            availability.className = 'text-danger';
            sku.textContent = '';
            return;
        }

        if (variantInput) variantInput.value = variant.id;
        if (stockAlert) {
            stockAlert.hidden = variant.available;
            document.getElementById('stock-alert-variant').value = variant.id;
        }

        price.textContent = variant.price;
        availability.textContent = variant.available ? labels.available : labels.unavailable;
        // Clientes con sesión iniciada: unidades disponibles exactas.
        if (variant.available && typeof variant.stock === 'number') {
            availability.textContent = variant.stock === 1 ? labels.stockOne : labels.stockLeft.replace(':count', variant.stock);
        }
        availability.className = variant.available ? 'text-success' : 'text-danger';
        sku.textContent = variant.sku ? `${labels.sku}: ${variant.sku}` : '';

        if (quantity) {
            const limit = typeof variant.stock === 'number' ? Math.min(maxQuantity, variant.stock) : maxQuantity;
            quantity.max = Math.max(1, limit);
            if (Number(quantity.value) > limit && limit > 0) quantity.value = limit;
        }
    };

    const quantity = form.querySelector('input[name="quantity"]');
    const maxQuantity = Number(quantity?.max || 99);

    form.addEventListener('change', update);
    update();

    // Stock en tiempo real: se vuelve a consultar cada 20 segundos mientras la pestaña está visible.
    const stockUrl = variantData.dataset.stockUrl;
    if (stockUrl) {
        const refreshStock = async () => {
            if (document.hidden || !navigator.onLine) return;
            try {
                const response = await fetch(stockUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const { stock } = await response.json();
                variants.forEach((variant) => {
                    if (!(String(variant.id) in stock)) return;
                    variant.stock = stock[variant.id];
                    variant.available = variant.stock > 0;
                });
                update();
            } catch {
                // Sin conexión: el aviso general ya lo muestra.
            }
        };
        setInterval(refreshStock, 20000);
        document.addEventListener('visibilitychange', refreshStock);
    }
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

// ---------------------------------------------------------------------------
// Avisos tipo "toast" y textos de la interfaz (traducidos en components/status.blade.php).
// ---------------------------------------------------------------------------
const uiLabels = JSON.parse(document.getElementById('ui-labels')?.textContent || '{}');
const label = (key, replacements = {}) =>
    Object.entries(replacements).reduce((text, [name, value]) => text.replaceAll(`:${name}`, value), uiLabels[key] || key);

/** Muestra un aviso. type: success | danger | warning | info. persistent: no se cierra solo. */
const notify = (message, type = 'info', { persistent = false, id = null } = {}) => {
    const container = document.getElementById('toasts');
    if (!container) return null;
    if (id) document.getElementById(id)?.remove();

    const toast = document.createElement('div');
    toast.className = `toast align-items-center border-0 text-bg-${type}`;
    toast.setAttribute('role', type === 'danger' || type === 'warning' ? 'alert' : 'status');
    if (id) toast.id = id;
    const row = document.createElement('div');
    row.className = 'd-flex';
    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = `btn-close me-2 m-auto${type === 'warning' || type === 'light' ? '' : ' btn-close-white'}`;
    close.dataset.bsDismiss = 'toast';
    close.setAttribute('aria-label', label('close'));
    row.append(body, close);
    toast.append(row);
    container.append(toast);
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
    bootstrap.Toast.getOrCreateInstance(toast, { autohide: !persistent, delay: 5000 }).show();

    return toast;
};
window.notify = notify;

document.querySelectorAll('.toast[data-autoshow]').forEach((toast) => bootstrap.Toast.getOrCreateInstance(toast, { delay: 5000 }).show());

// ---------------------------------------------------------------------------
// Sin internet: aviso permanente mientras dure, y los formularios no se envían en vano.
// ---------------------------------------------------------------------------
const showOffline = () => notify(label('offline'), 'warning', { persistent: true, id: 'toast-offline' });
window.addEventListener('offline', showOffline);
window.addEventListener('online', () => {
    const offline = document.getElementById('toast-offline');
    if (offline) bootstrap.Toast.getOrCreateInstance(offline).hide();
    notify(label('online'), 'success');
});
if (!navigator.onLine) showOffline();

// "Agregar al carrito" sin conexión: se guarda en el dispositivo y se envía solo cuando vuelve internet.
const OFFLINE_QUEUE = 'offline-cart-queue';
const readQueue = () => {
    try { return JSON.parse(localStorage.getItem(OFFLINE_QUEUE) || '[]'); } catch { return []; }
};
const writeQueue = (queue) => {
    try { localStorage.setItem(OFFLINE_QUEUE, JSON.stringify(queue)); return true; } catch { return false; }
};
const flushQueue = async () => {
    const queue = readQueue();
    if (queue.length === 0 || !navigator.onLine) return;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const pending = [];
    let sent = 0;
    for (const entry of queue) {
        try {
            const body = new URLSearchParams({ ...entry.fields, _token: token });
            const response = await fetch(entry.action, { method: 'POST', body, headers: { Accept: 'text/html' } });
            if (response.ok) sent++;
            // Página guardada con una sesión vieja: se reintenta al cargar una página nueva.
            else if (response.status === 419) pending.push(entry);
        } catch {
            pending.push(entry);
        }
    }
    writeQueue(pending);
    if (sent > 0) {
        notify(label('offlineQueued', { count: sent }), 'success');
        if (location.pathname === '/carrito') location.reload();
    }
};

document.addEventListener('submit', (event) => {
    if (navigator.onLine) return;
    event.preventDefault();
    const form = event.target;
    if (form.hasAttribute?.('data-offline-queue')) {
        const fields = Object.fromEntries([...new FormData(form)].filter(([name, value]) => name !== '_token' && typeof value === 'string'));
        const queue = readQueue();
        queue.push({ action: form.action, fields });
        if (writeQueue(queue)) {
            notify(label('offlineSaved'), 'info');
            return;
        }
    }
    notify(label('offlineSubmit'), 'danger');
}, true);
window.addEventListener('online', flushQueue);
flushQueue();

// ---------------------------------------------------------------------------
// Mostrar u ocultar contraseñas.
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input) return;
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        const text = visible ? button.dataset.labelHide : button.dataset.labelShow;
        button.setAttribute('aria-pressed', String(visible));
        button.setAttribute('aria-label', text);
        button.title = text;
        button.querySelector('[data-icon="show"]').hidden = visible;
        button.querySelector('[data-icon="hide"]').hidden = !visible;
        input.focus();
    });
});
// Por seguridad, la contraseña vuelve a ocultarse antes de enviar el formulario.
document.addEventListener('submit', (event) => {
    event.target.querySelectorAll?.('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (input) input.type = 'password';
    });
});

// ---------------------------------------------------------------------------
// Fotos: se achican en el navegador antes de subirlas (más rápido y sin errores por peso).
// Solo se tocan las imágenes grandes; PDF y otros archivos pasan tal cual.
// ---------------------------------------------------------------------------
const IMAGE_MAX_SIDE = 2000;
const IMAGE_MAX_BYTES = 5 * 1024 * 1024;
const IMAGE_RESIZE_FROM = 1.5 * 1024 * 1024;

const loadImage = (file) => new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('image')); };
    image.src = url;
});

const shrinkImage = async (file, maxBytes) => {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
    const image = await loadImage(file);
    const largest = Math.max(image.naturalWidth, image.naturalHeight);
    if (file.size <= IMAGE_RESIZE_FROM && largest <= IMAGE_MAX_SIDE && file.size <= maxBytes) return file;

    const scale = Math.min(1, IMAGE_MAX_SIDE / largest);
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(image.naturalWidth * scale);
    canvas.height = Math.round(image.naturalHeight * scale);
    canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

    // WebP conserva la transparencia de los PNG; si el navegador no lo sabe crear, se usa JPEG (o PNG).
    const type = file.type === 'image/png' ? 'image/webp' : 'image/jpeg';
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, 0.85));
    if (!blob || blob.size >= file.size) return file;

    const extension = { 'image/webp': 'webp', 'image/jpeg': 'jpg', 'image/png': 'png' }[blob.type] || 'jpg';
    const name = file.name.replace(/\.[^.]+$/, '') + '.' + extension;

    return new File([blob], name, { type: blob.type, lastModified: Date.now() });
};

document.querySelectorAll('input[type="file"][accept*="image/"]').forEach((input) => {
    // Los íconos (favicon) y archivos con dimensiones exactas no se modifican.
    if (input.hasAttribute('data-no-resize') || typeof DataTransfer === 'undefined') return;
    const maxBytes = Number(input.dataset.maxBytes || IMAGE_MAX_BYTES);

    input.addEventListener('change', async () => {
        const files = [...input.files];
        if (files.length === 0) return;
        const form = input.form;
        const submit = form?.querySelectorAll('[type="submit"], button:not([type])');
        submit?.forEach((button) => { button.disabled = true; });

        try {
            const result = new DataTransfer();
            let resized = 0;
            for (const file of files) {
                let output = file;
                try { output = await shrinkImage(file, maxBytes); } catch { output = file; }
                if (output !== file) resized++;
                if (output.size > maxBytes) {
                    notify(label('imageTooBig', { name: file.name, size: Math.floor(maxBytes / 1024 / 1024) }), 'danger', { persistent: true });
                }
                result.items.add(output);
            }
            input.files = result.files;
            if (resized > 0) notify(label('imageResized', { count: resized }), 'info');
        } finally {
            submit?.forEach((button) => { button.disabled = false; });
        }
    });
});

// ---------------------------------------------------------------------------
// Carrito: botones − y + que guardan la cantidad solos.
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-qty-form]').forEach((form) => {
    const input = form.querySelector('input[name="quantity"]');
    let timer = null;
    const save = () => {
        clearTimeout(timer);
        timer = setTimeout(() => form.requestSubmit(), 600);
    };
    form.querySelectorAll('[data-qty-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const max = Number(input.max || Infinity);
            const next = Math.min(max, Math.max(0, Number(input.value || 0) + Number(button.dataset.qtyStep)));
            if (next === Number(input.value)) return;
            input.value = next;
            save();
        });
    });
    input.addEventListener('change', save);
});

// ---------------------------------------------------------------------------
// Lista de deseos: el corazón se marca sin recargar la página.
// ---------------------------------------------------------------------------
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-wishlist') || event.defaultPrevented) return;
    event.preventDefault();
    const button = form.querySelector('button');
    button.disabled = true;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        if (!response.ok) throw new Error(String(response.status));
        const { saved, message } = await response.json();
        // Puede haber dos corazones del mismo producto en la página (ficha y relacionados).
        document.querySelectorAll(`form[data-wishlist][action="${form.getAttribute('action')}"] button`).forEach((other) => {
            other.classList.toggle('is-saved', saved);
            other.setAttribute('aria-pressed', String(saved));
            const text = saved ? other.dataset.labelRemove : other.dataset.labelAdd;
            other.setAttribute('aria-label', text);
            other.title = text;
        });
        notify(message, 'success');
    } catch {
        form.submit();
    } finally {
        button.disabled = false;
    }
});

// "Mi cuenta": abre la pestaña del enlace (p. ej. /cuenta#deseos) y recuerda la elegida al recargar.
const accountTabs = document.getElementById('account-tabs');
if (accountTabs) {
    const open = (hash) => {
        const button = /^#[a-z]+$/.test(hash) && accountTabs.querySelector(`[data-bs-target="${hash}"]`);
        if (button) bootstrap.Tab.getOrCreateInstance(button).show();
    };
    open(window.location.hash);
    accountTabs.addEventListener('shown.bs.tab', (event) => history.replaceState(null, '', event.target.dataset.bsTarget));
}

// ---------------------------------------------------------------------------
// Modo claro u oscuro: "automático" sigue al sistema; claro u oscuro se guardan en este navegador.
// ---------------------------------------------------------------------------
const schemeMedia = window.matchMedia('(prefers-color-scheme: dark)');
const savedScheme = () => {
    try { return localStorage.getItem('color-scheme') || 'auto'; } catch { return 'auto'; }
};
const applyScheme = () => {
    if (document.documentElement.dataset.colorSchemeMode !== 'auto') return;
    const chosen = savedScheme();
    document.documentElement.dataset.bsTheme = chosen === 'auto' ? (schemeMedia.matches ? 'dark' : 'light') : chosen;
    document.querySelectorAll('[data-color-scheme]').forEach((item) => {
        const active = item.dataset.colorScheme === chosen;
        item.classList.toggle('active', active);
        item.setAttribute('aria-current', active ? 'true' : 'false');
    });
};
document.querySelectorAll('[data-color-scheme]').forEach((item) => {
    item.addEventListener('click', () => {
        try {
            if (item.dataset.colorScheme === 'auto') localStorage.removeItem('color-scheme');
            else localStorage.setItem('color-scheme', item.dataset.colorScheme);
        } catch {
            // Navegación privada sin almacenamiento: se aplica solo en esta página.
        }
        applyScheme();
    });
});
schemeMedia.addEventListener('change', applyScheme);
applyScheme();

// ---------------------------------------------------------------------------
// App instalable (PWA): service worker, botón "Instalar" y limpieza al cerrar sesión.
// ---------------------------------------------------------------------------
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));

    document.addEventListener('submit', (event) => {
        if (event.target.action?.endsWith('/logout')) navigator.serviceWorker.controller?.postMessage('clear-pages');
    });
}

const installButton = document.getElementById('install-app');
if (installButton) {
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    let installPrompt = null;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        installButton.hidden = false;
    });
    window.addEventListener('appinstalled', () => { installButton.hidden = true; });
    // iPhone no avisa que se puede instalar: se muestran los pasos.
    if (ios && !standalone) installButton.hidden = false;

    installButton.addEventListener('click', async () => {
        if (installPrompt) {
            installPrompt.prompt();
            await installPrompt.userChoice;
            installPrompt = null;
            installButton.hidden = true;
        } else {
            notify(installButton.dataset.iosHelp, 'info', { persistent: true });
        }
    });
}

// ---------------------------------------------------------------------------
// Entregas: firma con el dedo y ubicación del celular al confirmar.
// ---------------------------------------------------------------------------
document.querySelectorAll('[data-signature]').forEach((box) => {
    const canvas = box.querySelector('[data-signature-pad]');
    const input = box.querySelector('[data-signature-input]');
    const context = canvas.getContext('2d');
    let drawing = false;
    let signed = false;

    const resize = () => {
        const ratio = window.devicePixelRatio || 1;
        const { width, height } = canvas.getBoundingClientRect();
        if (width === 0) return;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.scale(ratio, ratio);
        context.lineWidth = 2.5;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#111';
        signed = false;
        input.value = '';
    };
    const point = (event) => {
        const rect = canvas.getBoundingClientRect();
        return [event.clientX - rect.left, event.clientY - rect.top];
    };

    canvas.addEventListener('pointerdown', (event) => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        context.beginPath();
        context.moveTo(...point(event));
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!drawing) return;
        context.lineTo(...point(event));
        context.stroke();
        signed = true;
    });
    const stop = () => {
        if (!drawing) return;
        drawing = false;
        if (signed) input.value = canvas.toDataURL('image/png');
    };
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointercancel', stop);
    box.querySelector('[data-signature-clear]')?.addEventListener('click', () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        signed = false;
        input.value = '';
    });

    // El recuadro puede estar dentro de un <details> cerrado: se mide cuando se abre.
    resize();
    box.closest('details')?.addEventListener('toggle', resize);
    window.addEventListener('resize', () => { if (!signed) resize(); });

    input.form?.addEventListener('submit', (event) => {
        if (input.dataset.requiredMessage && !input.value) {
            event.preventDefault();
            notify(input.dataset.requiredMessage, 'danger');
        }
    });
});

// Al confirmar una entrega se guarda dónde estaba el celular (si el transportista lo permite).
// Sirve para calcular kilómetros; si no hay permiso o tarda, el formulario se envía igual.
document.querySelectorAll('form[data-geolocate]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented || form.dataset.located || !('geolocation' in navigator)) return;
        event.preventDefault();
        const send = () => {
            if (form.dataset.located) return;
            form.dataset.located = '1';
            form.requestSubmit();
        };
        const timer = setTimeout(send, 6000);
        navigator.geolocation.getCurrentPosition((position) => {
            clearTimeout(timer);
            form.querySelector('[data-latitude]').value = position.coords.latitude.toFixed(7);
            form.querySelector('[data-longitude]').value = position.coords.longitude.toFixed(7);
            send();
        }, () => { clearTimeout(timer); send(); }, { enableHighAccuracy: true, timeout: 5000, maximumAge: 60000 });
    });
});
