document.querySelectorAll('input[type="color"]').forEach(input => {
    input.addEventListener('input', () => { input.nextElementSibling.textContent = input.value; });
});
document.getElementById('colores-originales').addEventListener('click', () => {
    Object.entries({color_principal: '#257aeb', color_oscuro: '#0f172b'}).forEach(([id, value]) => {
        const input = document.getElementById(id);
        input.value = value;
        input.dispatchEvent(new Event('input'));
    });
});
let logoUrl;
document.getElementById('logo').addEventListener('change', event => {
    if (logoUrl) URL.revokeObjectURL(logoUrl);
    const file = event.target.files[0];
    const nombreEl = document.getElementById('logo-nombre');
    if (file) {
        nombreEl.textContent = file.name;
        if (['image/png', 'image/jpeg', 'image/webp'].includes(file.type) && file.size <= 2097152) {
            logoUrl = URL.createObjectURL(file);
            document.getElementById('logo-preview').src = logoUrl;
        }
    } else {
        nombreEl.textContent = 'Logo actual';
    }
});
let heroUrl;
document.getElementById('imagen_hero').addEventListener('change', event => {
    if (heroUrl) URL.revokeObjectURL(heroUrl);
    const file = event.target.files[0];
    const nombre = document.getElementById('hero-nombre');
    if (!file) { nombre.textContent = 'Imagen actual'; return; }
    nombre.textContent = file.name;
    if (['image/png', 'image/jpeg', 'image/webp'].includes(file.type) && file.size <= 5242880) {
        heroUrl = URL.createObjectURL(file);
        document.getElementById('hero-preview').src = heroUrl;
    }
});

const tabs = [...document.querySelectorAll('[data-config-target]')];
const panels = [...document.querySelectorAll('[data-config-tab]')];
function mostrarTab(nombre) {
    panels.forEach(panel => { panel.hidden = panel.dataset.configTab !== nombre; });
    tabs.forEach(tab => {
        const activo = tab.dataset.configTarget === nombre;
        tab.classList.toggle('config-submenu-activo', activo);
        if (activo) tab.setAttribute('aria-current', 'page'); else tab.removeAttribute('aria-current');
    });
}
const secciones = {negocio:'Negocio', apariencia:'Apariencia', web:'Web pública', comprobantes:'Comprobantes', notificaciones:'Notificaciones'};
tabs.forEach(tab => tab.addEventListener('click', event => {
    event.preventDefault();
    mostrarTab(tab.dataset.configTarget);
    history.replaceState(null, '', tab.href);
}));
mostrarTab(secciones[new URLSearchParams(location.search).get('seccion')] || 'Negocio');
document.getElementById('config-form').addEventListener('invalid', event => {
    const panel = event.target.closest('[data-config-tab]');
    if (panel) mostrarTab(panel.dataset.configTab);
}, true);
document.getElementById('config-preview').addEventListener('click', () => {
    let dialog = document.getElementById('config-preview-dialog');
    if (dialog) dialog.remove();
    dialog = document.createElement('dialog');
    dialog.id = 'config-preview-dialog';
    dialog.className = 'config-preview-dialog';
    const heading = document.createElement('h2');
    heading.textContent = 'Vista previa · cambios sin guardar';
    heading.className = 'text-xl font-semibold mb-4';
    dialog.append(heading);
    const brand = document.createElement('div');
    brand.style.cssText = 'padding:20px;border-radius:12px;color:white;margin-bottom:20px';
    brand.style.backgroundColor = document.getElementById('color_principal').value;
    const image = document.getElementById('logo-preview').cloneNode();
    image.removeAttribute('id'); image.style.cssText = 'width:56px;height:56px;object-fit:contain;margin-bottom:12px';
    brand.append(image);
    const title = document.createElement('h3');title.textContent = document.getElementById('nombre_comercial').value;
    brand.append(title);dialog.append(brand);
    const summary = document.createElement('dl');
    [...document.querySelectorAll('#config-form input:not([type=file]):not([type=hidden]):not([type=checkbox]), #config-form textarea')].forEach(input => {
        const label = document.querySelector('label[for="' + input.id + '"]');
        if (!label) return;
        const term = document.createElement('dt');term.textContent = label.textContent;term.className = 'font-semibold mt-3';
        const value = document.createElement('dd');value.textContent = input.value || 'Sin configurar';
        summary.append(term,value);
    });
    dialog.append(summary);
    const selected = document.createElement('section');
    const selectedTitle = document.createElement('h3');
    selectedTitle.textContent = 'Secciones, productos y opciones';
    selectedTitle.className = 'font-semibold mt-6';
    selected.append(selectedTitle);
    document.querySelectorAll('#config-form input[type=checkbox]').forEach(input => {
        const label = input.closest('label');
        if (!label) return;
        const line = document.createElement('p');
        line.textContent = (input.checked ? '✓ ' : '— ') + label.textContent.trim();
        selected.append(line);
    });
    dialog.append(selected);
    const imageUrls = [];
    document.querySelectorAll('#config-form input[type=file]').forEach(input => {
        const file = input.files[0];
        if (!file || !['image/png', 'image/jpeg', 'image/webp'].includes(file.type)) return;
        const figure = document.createElement('figure');
        const caption = document.createElement('figcaption');
        caption.textContent = (document.querySelector('label[for="' + input.id + '"]')?.textContent.trim() || 'Imagen') + ' · ' + file.name;
        const preview = document.createElement('img');
        const url = URL.createObjectURL(file);imageUrls.push(url);
        preview.src = url;preview.alt = caption.textContent;
        preview.style.cssText = 'max-width:100%;max-height:220px;object-fit:contain;margin:12px 0';
        figure.append(caption, preview);dialog.append(figure);
    });
    dialog.addEventListener('close', () => imageUrls.forEach(url => URL.revokeObjectURL(url)), {once: true});
    const close = document.createElement('button');close.type='button';close.className='btn-primario mt-6';close.textContent='Volver a editar';close.addEventListener('click',()=>dialog.close());dialog.append(close);
    document.body.append(dialog);dialog.showModal();
});
