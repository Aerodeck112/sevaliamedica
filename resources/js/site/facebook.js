// Postările paginii de Facebook: cadrul (Page Plugin) se încarcă doar după consimțământul pentru marketing
// (bannerul de cookie-uri) sau după ce vizitatorul apasă „Afișează postările”. Până atunci nu se contactează Facebook.

function marketingGranted() {
    const match = document.cookie.split('; ').find((c) => c.startsWith('sevalia_consent='));
    if (!match) return false;
    try {
        return JSON.parse(decodeURIComponent(match.slice('sevalia_consent='.length)))?.m === 1;
    } catch {
        return false;
    }
}

function load(root) {
    if (root.dataset.loaded) return;
    root.dataset.loaded = '1';
    const frame = root.querySelector('[data-fb-frame]');
    const width = Math.max(280, Math.min(500, Math.floor(frame.clientWidth || 500)));
    const params = new URLSearchParams({
        href: root.dataset.fbPage,
        tabs: 'timeline',
        width: String(width),
        height: '640',
        small_header: 'false',
        adapt_container_width: 'true',
        hide_cover: 'false',
        show_facepile: 'false',
        locale: 'ro_RO',
    });
    const iframe = document.createElement('iframe');
    iframe.src = `https://www.facebook.com/plugins/page.php?${params}`;
    iframe.width = String(width);
    iframe.height = '640';
    iframe.title = 'Postările Sevalia Medica pe Facebook';
    iframe.loading = 'lazy';
    iframe.setAttribute('allow', 'encrypted-media; clipboard-write; web-share');
    iframe.style.border = '0';
    frame.replaceChildren(iframe);
}

export function initFacebook() {
    const roots = document.querySelectorAll('[data-fb-page]');
    if (!roots.length) return;
    roots.forEach((root) => {
        root.querySelector('[data-fb-load]')?.addEventListener('click', () => load(root));
        if (marketingGranted()) load(root);
    });
    // Acceptarea ulterioară din bannerul de cookie-uri încarcă postările fără reîncărcarea paginii.
    document.addEventListener('sv:consent', (e) => {
        if (e.detail?.marketing) roots.forEach(load);
    });
}
