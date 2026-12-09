// Harta interactivă a județului Mureș (Sevalia Hub): comunele, locațiile Sevalia și căutarea localității.
// Datele vin din /zona-mures/harta.json (contururi din OpenStreetMap, locațiile din Administrare → Locații).
// Fără biblioteci externe și fără servicii terțe: harta e un SVG desenat local, deci nu are nevoie de consimțământ.

const SVG = 'http://www.w3.org/2000/svg';

function el(name, attrs = {}, parent = null) {
    const node = document.createElementNS(SVG, name);
    Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, v));
    if (parent) parent.appendChild(node);
    return node;
}

function slug(text) {
    return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

function km(lat1, lon1, lat2, lon2) {
    const r = 6371;
    const dLat = ((lat2 - lat1) * Math.PI) / 180;
    const dLon = ((lon2 - lon1) * Math.PI) / 180;
    const a = Math.sin(dLat / 2) ** 2 + Math.cos((lat1 * Math.PI) / 180) * Math.cos((lat2 * Math.PI) / 180) * Math.sin(dLon / 2) ** 2;
    return 2 * r * Math.asin(Math.min(1, Math.sqrt(a)));
}

function kmLabel(d) {
    if (d < 1) return 'sub 1 km';
    return `aprox. ${d < 10 ? d.toFixed(1).replace('.', ',') : Math.round(d)} km`;
}

function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

function tel(phone) {
    return String(phone || '').replace(/[^0-9+]/g, '');
}

function locationCard(loc, extra = '') {
    const name = loc.url ? `<a href="${escapeHtml(loc.url)}">Sevalia ${escapeHtml(loc.name)}</a>` : `Sevalia ${escapeHtml(loc.name)}`;
    const specs = loc.specialties?.length ? `<p class="sv-hubmap__specs">${loc.specialties.map(escapeHtml).join(' · ')}</p>` : '';
    const phone = loc.phone ? `<p><a class="sv-hubmap__call" href="tel:${tel(loc.phone)}">Sună: ${escapeHtml(loc.phone)}</a></p>` : '';
    const photo = loc.photo ? `<img class="sv-hubmap__photo" src="${escapeHtml(loc.photo)}" alt="Sevalia ${escapeHtml(loc.name)}" loading="lazy" decoding="async">` : '';
    return `${photo}<p class="sv-hubmap__card-title">${name}</p>${extra}<p class="sv-hubmap__addr">${escapeHtml(loc.address)}</p>${specs}${phone}`;
}

function draw(root, data) {
    const canvas = root.querySelector('.sv-hubmap__canvas');
    const card = root.querySelector('.sv-hubmap__card');
    const highlight = root.dataset.highlight || '';
    const full = [-10, -10, data.w + 20, data.h + 20];
    const svg = el('svg', { viewBox: full.join(' '), class: 'sv-hubmap__svg', role: 'group' });
    let pinScale = 1;
    const scaled = [];
    const setView = ([x, y, w, h]) => {
        // Păstrează proporțiile hărții, ca să nu fie deformată.
        const ratio = full[2] / full[3];
        if (w / h > ratio) { const nh = w / ratio; y -= (nh - h) / 2; h = nh; } else { const nw = h * ratio; x -= (nw - w) / 2; w = nw; }
        svg.setAttribute('viewBox', `${x} ${y} ${w} ${h}`);
        pinScale = Math.max(0.3, Math.min(1, w / full[2]));
        scaled.forEach(([node, px, py]) => node.setAttribute('transform', `translate(${px} ${py}) scale(${pinScale})`));
        root.classList.toggle('is-zoomed', pinScale < 0.6);
    };
    const fit = (points, pad = 60) => {
        const xs = points.map((p) => p[0]);
        const ys = points.map((p) => p[1]);
        const minW = full[2] * 0.22;
        let [x0, x1, y0, y1] = [Math.min(...xs) - pad, Math.max(...xs) + pad, Math.min(...ys) - pad - 40, Math.max(...ys) + pad];
        if (x1 - x0 < minW) { const c = (x0 + x1) / 2; x0 = c - minW / 2; x1 = c + minW / 2; }
        setView([x0, y0, x1 - x0, y1 - y0]);
    };
    el('path', { d: data.county, class: 'sv-hubmap__county' }, svg);

    const uatLayer = el('g', { class: 'sv-hubmap__uats' }, svg);
    const uatNodes = new Map();
    data.uats.forEach((u) => {
        const a = el('a', { href: `/zona-mures/${u.s}`, class: 'sv-hubmap__uat' + (u.s === highlight ? ' is-current' : '') }, uatLayer);
        el('title', {}, a).textContent = `${u.t === 'comună' ? 'Comuna' : u.t === 'oraș' ? 'Orașul' : 'Municipiul'} ${u.n}`;
        el('path', { d: u.d }, a);
        uatNodes.set(u.s, a);
    });
    if (highlight && uatNodes.has(highlight)) {
        const u = data.uats.find((x) => x.s === highlight);
        const g = el('g', { transform: `translate(${u.l[0]} ${u.l[1]})` }, svg);
        const label = el('text', { x: 0, y: -8, class: 'sv-hubmap__label', 'text-anchor': 'middle' }, g);
        label.textContent = u.n;
        scaled.push([g, u.l[0], u.l[1]]);
    }

    const marker = el('g', { class: 'sv-hubmap__place', visibility: 'hidden' }, svg);
    const line = el('line', { class: 'sv-hubmap__line' }, marker);
    const dot = el('g', {}, marker);
    el('circle', { r: 7, cx: 0, cy: 0, class: 'sv-hubmap__place-dot' }, dot);
    const markerText = el('text', { class: 'sv-hubmap__place-label', 'text-anchor': 'middle', x: 0, y: 26 }, dot);

    const pinLayer = el('g', { class: 'sv-hubmap__pins' }, svg);
    const pins = new Map();
    const showCard = (loc, extra = '') => {
        card.innerHTML = locationCard(loc, extra);
        card.hidden = false;
        pins.forEach((p, slug) => p.classList.toggle('is-active', slug === loc.slug));
    };
    data.locations.forEach((loc) => {
        const g = el('g', { class: 'sv-hubmap__pin', transform: `translate(${loc.x} ${loc.y})`, tabindex: '0', role: 'button', 'aria-label': `Sevalia ${loc.name}` }, pinLayer);
        scaled.push([g, loc.x, loc.y]);
        el('path', { d: 'M0 0 C -6 -10 -16 -16 -16 -27 A 16 16 0 1 1 16 -27 C 16 -16 6 -10 0 0 Z', class: 'sv-hubmap__pin-shape' }, g);
        el('circle', { cx: 0, cy: -27, r: 6, class: 'sv-hubmap__pin-hole' }, g);
        const t = el('text', { x: 0, y: -50, 'text-anchor': 'middle', class: 'sv-hubmap__pin-label' }, g);
        t.textContent = loc.name.replace('Târgu Mureș – cartier ', '');
        const open = () => showCard(loc);
        g.addEventListener('click', open);
        g.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                open();
            }
        });
        pins.set(loc.slug, g);
    });
    canvas.appendChild(svg);

    // Pinii apropiați (la scara județului se suprapun) primesc o etichetă comună; clic pe ea mărește zona.
    const groups = [];
    data.locations.forEach((loc) => {
        const g = groups.find((gr) => gr.some((o) => Math.hypot(o.x - loc.x, o.y - loc.y) < 45));
        if (g) g.push(loc); else groups.push([loc]);
    });
    groups.filter((g) => g.length > 1).forEach((g) => {
        g.forEach((loc) => pins.get(loc.slug)?.classList.add('is-clustered'));
        const right = Math.max(...g.map((l) => l.x)) + 22;
        const mid = g.reduce((a, l) => a + l.y, 0) / g.length - 18;
        const cities = [...new Set(g.map((l) => l.name.split(' – ')[0]))];
        const label = el('text', { x: right, y: mid, 'text-anchor': 'start', class: 'sv-hubmap__cluster', tabindex: '0', role: 'button' }, pinLayer);
        cities.forEach((c, i) => {
            const t = el('tspan', { x: right, dy: i ? '1.15em' : '0' }, label);
            t.textContent = c;
        });
        const more = el('tspan', { x: right, dy: '1.15em', class: 'sv-hubmap__cluster-more' }, label);
        more.textContent = `${g.length} locații · mărește`;
        const zoom = () => fit(g.map((l) => [l.x, l.y]), 70);
        label.addEventListener('click', zoom);
        label.addEventListener('keydown', (e) => { if (e.key === 'Enter') zoom(); });
    });

    // Butoanele de zoom: tot județul / zona în care sunt locațiile Sevalia.
    const tools = document.createElement('div');
    tools.className = 'sv-hubmap__tools';
    tools.innerHTML = '<button type="button" data-view="locatii">Zona locațiilor Sevalia</button><button type="button" data-view="judet">Tot județul</button>';
    canvas.before(tools);
    const viewLocations = () => fit(data.locations.map((l) => [l.x, l.y]), 90);
    tools.addEventListener('click', (e) => {
        const v = e.target.closest('[data-view]')?.dataset.view;
        if (v === 'locatii') viewLocations();
        if (v === 'judet') setView(full);
    });
    if (highlight && uatNodes.has(highlight)) {
        const u = data.uats.find((x) => x.s === highlight);
        const near = data.locations.map((l) => ({ l, d: Math.hypot(l.x - u.l[0], l.y - u.l[1]) })).sort((a, b) => a.d - b.d)[0].l;
        fit([u.l, [near.x, near.y]], 120);
    }

    const project = (lat, lon) => {
        // Aceeași proiecție ca pe server (MuresArea::project).
        const p = data.p;
        return [(lon - p.minLon) * p.kx * p.scale, (p.maxLat - lat) * p.scale];
    };

    // Căutarea: lista localităților, apoi cea mai apropiată locație (în linie dreaptă).
    const form = root.querySelector('.sv-hubmap__search');
    const input = form.querySelector('input');
    const list = form.querySelector('datalist');
    const result = root.querySelector('.sv-hubmap__result');
    const uatName = Object.fromEntries(data.uats.map((u) => [u.s, u]));
    const seen = new Set();
    const frag = document.createDocumentFragment();
    data.places.forEach(([name, uat]) => {
        const label = name === uatName[uat]?.n ? name : `${name} (${uatName[uat]?.n})`;
        if (seen.has(label)) return;
        seen.add(label);
        const o = document.createElement('option');
        o.value = label;
        frag.appendChild(o);
    });
    list.appendChild(frag);

    const find = (value) => {
        const v = value.trim();
        if (!v) return null;
        const m = v.match(/^(.*?)\s*\((.*)\)$/);
        const name = slug(m ? m[1] : v);
        const parent = m ? slug(m[2]) : null;
        return data.places.find(([n, u]) => slug(n) === name && (!parent || u === parent)) || data.places.find(([n]) => slug(n).startsWith(name));
    };

    form.addEventListener('submit', (e) => {
        const place = find(input.value);
        if (!place) return; // fără potrivire: cererea merge la server, care afișează mesajul.
        e.preventDefault();
        const [name, uat, lat, lon] = place;
        const sorted = data.locations.map((l) => ({ ...l, d: km(lat, lon, l.lat, l.lon) })).sort((a, b) => a.d - b.d);
        const nearest = sorted[0];
        const family = sorted.find((l) => l.specialties.some((s) => /familie/i.test(s)));
        const [x, y] = project(lat, lon);
        uatNodes.forEach((a, s) => a.classList.toggle('is-found', s === uat));
        const i = scaled.findIndex(([n]) => n === dot);
        if (i >= 0) scaled.splice(i, 1);
        scaled.push([dot, x, y]);
        fit([[x, y], [nearest.x, nearest.y]], 110);
        markerText.textContent = name;
        line.setAttribute('x1', x);
        line.setAttribute('y1', y);
        line.setAttribute('x2', nearest.x);
        line.setAttribute('y2', nearest.y - 27 * pinScale);
        marker.setAttribute('visibility', 'visible');
        const anchor = name === uatName[uat]?.n ? '' : `#${slug(name)}`;
        const rows = sorted.map((l) => `<li><strong>Sevalia ${escapeHtml(l.name)}</strong> — ${kmLabel(l.d)}<span>${escapeHtml(l.specialties.join(', '))}</span></li>`).join('');
        result.innerHTML = `<p class="sv-hubmap__result-title">${escapeHtml(name)}: cea mai apropiată locație este <strong>Sevalia ${escapeHtml(nearest.name)}</strong>, ${kmLabel(nearest.d)} în linie dreaptă.</p>`
            + (family && family !== nearest ? `<p>Medicină de familie: Sevalia ${escapeHtml(family.name)}, ${kmLabel(family.d)}.</p>` : '')
            + `<ol class="sv-hubmap__result-list">${rows}</ol>`
            + `<p><a href="/zona-mures/${uat}${anchor}">Tot ce trebuie să știți pentru ${escapeHtml(uatName[uat]?.n || name)}</a></p>`;
        result.hidden = false;
        showCard(nearest, `<p class="sv-hubmap__card-km">${kmLabel(nearest.d)} de ${escapeHtml(name)}</p>`);
    });
}

export function initHubMaps() {
    document.querySelectorAll('[data-hub-map]').forEach((root) => {
        const load = () => fetch(root.dataset.hubMap, { credentials: 'omit' })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
            .then((data) => draw(root, data))
            .catch(() => root.classList.add('is-failed'));
        // Harta se încarcă doar când ajunge în ecran (pagina rămâne rapidă).
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    io.disconnect();
                    load();
                }
            }, { rootMargin: '300px' });
            io.observe(root);
        } else {
            load();
        }
    });
}
