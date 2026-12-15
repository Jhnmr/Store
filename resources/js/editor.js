// Editor visual (Mi tienda → Editor visual): ordenar arrastrando, editar bloques y ver la vista previa.
import Sortable from 'sortablejs';

const root = document.getElementById('layout-editor');
const configNode = document.getElementById('editor-config');

if (root && configNode) {
    const cfg = JSON.parse(configNode.textContent);
    const L = cfg.labels;
    const state = cfg.layout;
    // PHP manda los objetos vacíos como listas ([]); aquí deben ser objetos para guardar campos por nombre.
    const asObject = (value) => (value && !Array.isArray(value) && typeof value === 'object' ? value : {});
    Object.keys(state).forEach((key) => {
        state[key] = Array.isArray(state[key]) ? state[key] : [];
        state[key].forEach((block) => {
            block.data = asObject(block.data);
            Object.keys(block.data).forEach((name) => {
                if (Array.isArray(block.data[name])) block.data[name] = {};
            });
        });
    });
    const open = new WeakSet();
    const list = root.querySelector('[data-blocks]');
    const addType = root.querySelector('[data-add-type]');
    const status = root.querySelector('[data-status]');
    const frame = root.querySelector('[data-preview]');
    const frameBox = root.querySelector('[data-preview-frame]');
    const discard = document.querySelector('[data-editor-discard]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    let section = 'home';
    let device = 'phone';
    let timer = null;

    const el = (tag, attrs = {}, children = []) => {
        const node = document.createElement(tag);
        Object.entries(attrs).forEach(([key, value]) => {
            if (key === 'class') node.className = value;
            else if (key === 'text') node.textContent = value;
            else if (key.startsWith('on')) node.addEventListener(key.slice(2), value);
            else if (value !== null && value !== undefined && value !== false) node.setAttribute(key, value === true ? '' : value);
        });
        [].concat(children).forEach((child) => child && node.append(child));
        return node;
    };

    const typeOf = (block) => cfg.types[section][block.type];

    // --- Guardado automático del borrador -------------------------------------------------------
    const save = () => {
        clearTimeout(timer);
        status.textContent = L.saving;
        timer = setTimeout(async () => {
            try {
                const response = await fetch(cfg.urls.draft, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify(state),
                });
                if (!response.ok) throw new Error(response.status);
                status.textContent = L.saved;
                discard?.removeAttribute('hidden');
                reloadPreview();
            } catch {
                status.textContent = L.error;
            }
        }, 500);
    };

    // --- Campos de cada bloque ------------------------------------------------------------------
    const fieldInput = (block, field) => {
        const data = block.data || (block.data = {});
        const id = `f-${Math.random().toString(36).slice(2, 9)}`;
        const wrap = el('div', { class: 'mb-2' });

        if (field.kind === 'text' || field.kind === 'textarea') {
            const value = data[field.name] || (data[field.name] = {});
            cfg.languages.forEach((language) => {
                const inputId = `${id}-${language.code}`;
                const label = cfg.languages.length > 1 ? `${field.label} (${language.name})` : field.label;
                const input = el(field.kind === 'text' ? 'input' : 'textarea', {
                    id: inputId, class: 'form-control form-control-sm', maxlength: field.kind === 'text' ? 160 : 2000, rows: 3,
                    oninput: (event) => { value[language.code] = event.target.value; save(); },
                });
                input.value = value[language.code] || '';
                wrap.append(el('label', { for: inputId, class: 'form-label small mb-1', text: label }), input);
            });
            return wrap;
        }

        wrap.append(el('label', { for: id, class: 'form-label small mb-1', text: field.label }));

        if (field.kind === 'image') {
            const preview = el('img', { class: 'rounded border mb-1 d-block', style: 'max-height: 80px; max-width: 100%', alt: '' });
            const removeButton = el('button', { type: 'button', class: 'btn btn-sm btn-link text-danger p-0', text: L.removeImage });
            const refresh = () => {
                preview.hidden = !data[field.name];
                removeButton.hidden = !data[field.name];
                if (data[field.name]) preview.src = `${cfg.urls.storage}/${data[field.name]}`;
            };
            const input = el('input', {
                id, type: 'file', accept: 'image/png,image/jpeg,image/webp', class: 'form-control form-control-sm', 'data-max-bytes': 5242880,
                onchange: async (event) => {
                    const file = event.target.files[0];
                    if (!file) return;
                    status.textContent = L.uploading;
                    const body = new FormData();
                    body.append('image', file);
                    try {
                        const response = await fetch(cfg.urls.image, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token }, body });
                        if (!response.ok) throw new Error(response.status);
                        data[field.name] = (await response.json()).path;
                        refresh();
                        save();
                    } catch {
                        status.textContent = L.error;
                    }
                    event.target.value = '';
                },
            });
            removeButton.addEventListener('click', () => { delete data[field.name]; refresh(); save(); });
            refresh();
            wrap.append(preview, input, removeButton);
            return wrap;
        }

        if (['select', 'page', 'category'].includes(field.kind)) {
            const options = field.kind === 'select'
                ? Object.entries(field.options).map(([value, label]) => ({ value, label }))
                : cfg[field.kind === 'page' ? 'pages' : 'categories'];
            const select = el('select', { id, class: 'form-select form-select-sm', onchange: (event) => { data[field.name] = event.target.value; save(); } },
                [el('option', { value: '', text: L.none }), ...options.map((option) => el('option', { value: option.value, text: option.label }))]);
            select.value = data[field.name] || '';
            wrap.append(select);
            return wrap;
        }

        const input = el('input', {
            id, class: 'form-control form-control-sm',
            type: field.kind === 'number' ? 'number' : 'text',
            min: field.min, max: field.max, maxlength: field.kind === 'link' ? 500 : null,
            placeholder: field.kind === 'link' ? 'https://... o /tienda' : null,
            oninput: (event) => { data[field.name] = field.kind === 'number' ? Number(event.target.value) : event.target.value; save(); },
        });
        input.value = data[field.name] ?? '';
        wrap.append(input);
        return wrap;
    };

    // --- Lista de bloques -----------------------------------------------------------------------
    const move = (from, to) => {
        const blocks = state[section];
        if (to < 0 || to >= blocks.length) return;
        blocks.splice(to, 0, blocks.splice(from, 1)[0]);
        render();
        save();
    };

    const render = () => {
        const blocks = state[section] || (state[section] = []);
        list.replaceChildren();
        if (blocks.length === 0) list.append(el('p', { class: 'small text-body-secondary', text: L.empty }));

        blocks.forEach((block, index) => {
            const type = typeOf(block);
            if (!type) return;
            const visible = block.visible !== false;
            const body = el('div', { class: 'card-body border-top py-2', hidden: !open.has(block) },
                type.fields.length ? type.fields.map((field) => fieldInput(block, field)) : []);
            const card = el('div', { class: `card${visible ? '' : ' opacity-50'}`, 'data-index': index }, [
                el('div', { class: 'card-body py-2 d-flex flex-wrap align-items-center gap-1' }, [
                    el('span', { class: 'drag-handle fs-5 text-body-secondary', style: 'cursor: grab; touch-action: none', title: L.drag, 'aria-hidden': 'true', text: '⠿' }),
                    el('span', { class: 'flex-grow-1 fw-semibold small', text: type.label }),
                    el('button', { type: 'button', class: 'btn btn-sm btn-link px-1', 'aria-label': L.up, title: L.up, text: '↑', onclick: () => move(index, index - 1) }),
                    el('button', { type: 'button', class: 'btn btn-sm btn-link px-1', 'aria-label': L.down, title: L.down, text: '↓', onclick: () => move(index, index + 1) }),
                    el('button', {
                        type: 'button', class: 'btn btn-sm btn-outline-secondary', 'aria-pressed': visible ? 'true' : 'false', text: visible ? L.visible : L.hidden,
                        onclick: () => { block.visible = !visible; render(); save(); },
                    }),
                    type.fields.length ? el('button', {
                        type: 'button', class: 'btn btn-sm btn-outline-primary', 'aria-expanded': open.has(block) ? 'true' : 'false', text: L.edit,
                        onclick: () => { if (open.has(block)) open.delete(block); else open.add(block); render(); },
                    }) : null,
                    el('button', {
                        type: 'button', class: 'btn btn-sm btn-link text-danger px-1', text: L.remove,
                        onclick: () => { if (window.confirm(L.confirmRemove)) { blocks.splice(index, 1); render(); save(); } },
                    }),
                ]),
                body,
            ]);
            list.append(card);
        });

        addType.replaceChildren(...Object.entries(cfg.types[section]).map(([value, type]) => el('option', { value, text: type.label })));
    };

    Sortable.create(list, {
        handle: '.drag-handle',
        animation: 150,
        delayOnTouchOnly: true,
        delay: 120,
        onEnd: ({ oldIndex, newIndex }) => { if (oldIndex !== newIndex) move(oldIndex, newIndex); },
    });

    root.querySelector('[data-add]').addEventListener('click', () => {
        const block = { type: addType.value, visible: true, data: {} };
        state[section].push(block);
        open.add(block);
        render();
        save();
    });

    root.querySelectorAll('[data-section]').forEach((button) => button.addEventListener('click', () => {
        section = button.dataset.section;
        root.querySelectorAll('[data-section]').forEach((other) => other.classList.toggle('active', other === button));
        render();
    }));

    // --- Vista previa: celular (390 px) o computadora (1280 px) reducida al ancho disponible ------
    const sizes = { phone: [390, 780], desktop: [1280, 860] };
    const fit = () => {
        const [width, height] = sizes[device];
        const scale = Math.min(1, (frameBox.clientWidth - 16) / width);
        frame.style.width = `${width}px`;
        frame.style.height = `${height}px`;
        frame.style.transform = `scale(${scale})`;
        frame.style.marginLeft = scale < 1 ? '0' : 'auto';
        frameBox.style.height = `${height * scale + 16}px`;
    };
    const reloadPreview = () => {
        frame.src = `${cfg.urls.preview}&t=${Date.now()}`;
    };
    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => {
        device = button.dataset.device;
        root.querySelectorAll('[data-device]').forEach((other) => {
            other.classList.toggle('active', other === button);
            other.setAttribute('aria-pressed', other === button ? 'true' : 'false');
        });
        fit();
    }));
    window.addEventListener('resize', fit);

    render();
    fit();
    reloadPreview();
}
