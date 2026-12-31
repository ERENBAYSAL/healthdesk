// Canli ekran: birkac saniyede bir "degisen var mi" diye sorar, varsa sayfanin icerigini yenilemeden tazeler.
const EVERY = 5000;
const IDLE = 30 * 60 * 1000;

export default function startLive() {
    const main = document.querySelector('[data-live]');

    if (!main) return;

    let { liveVersion: version, liveLast: last } = main.dataset;
    let lastTouch = Date.now();
    let failures = 0;
    let stale = false;

    ['pointerdown', 'pointermove', 'keydown', 'scroll'].forEach((name) => window.addEventListener(name, () => { lastTouch = Date.now(); }, { passive: true }));

    // Acik pencere veya yazilan bir alan varken icerik degistirilmez; kullanici isini bitirince tazelenir.
    const busy = () => main.contains(document.activeElement) && document.activeElement.matches('input, select, textarea')
        || [...document.querySelectorAll('.fixed.inset-0')].some((layer) => layer.offsetParent !== null || getComputedStyle(layer).display !== 'none');

    const announce = (lines) => lines.reverse().forEach((line, index) => setTimeout(() => {
        const box = document.createElement('div');
        box.className = 'hd-live-toast';
        box.setAttribute('role', 'status');
        box.textContent = line;
        document.body.append(box);
        setTimeout(() => box.remove(), 6000);
    }, index * 900));

    const refresh = async () => {
        const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });

        if (!response.ok || response.redirected) return;

        const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-live]');

        if (fresh && !busy()) {
            main.innerHTML = fresh.innerHTML;
            stale = false;
        }
    };

    const tick = async () => {
        // Ekran bos birakildiysa sormayi birakir; boylece oturum suresi yine dolar.
        if (!document.hidden && Date.now() - lastTouch < IDLE) {
            try {
                const response = await fetch(`${main.dataset.live}?after=${last}`, { headers: { Accept: 'application/json' } });

                if (response.status === 401 || response.status === 419) return;
                if (!response.ok) throw new Error(String(response.status));

                const state = await response.json();
                failures = 0;

                if (state.version !== version) {
                    version = state.version;
                    last = Math.max(last, state.last);
                    stale = main.hasAttribute('data-live-refresh');
                    announce(state.news);
                }

                if (stale && !busy()) await refresh();
            } catch {
                failures = Math.min(failures + 1, 6);
            }
        }

        setTimeout(tick, EVERY * 2 ** failures);
    };

    setTimeout(tick, EVERY);
}
