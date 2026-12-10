/** Share the event link with the native share sheet on phones, or copy it. */
export function initShare() {
    document.querySelectorAll('[data-share]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.dataset.url;
            if (navigator.share) {
                try { await navigator.share({ title: btn.dataset.title, url }); } catch { /* cancelled */ }
                return;
            }
            try {
                await navigator.clipboard.writeText(url);
                const old = btn.textContent;
                btn.textContent = '✅ Link copied';
                setTimeout(() => (btn.textContent = old), 2000);
            } catch {
                prompt('Copy this link:', url);
            }
        });
    });
}

/** "Near me" on the feed: reload with the browser's location. */
export function initLocationButtons() {
    document.querySelectorAll('[data-use-location]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!navigator.geolocation) return alert('Your browser can’t share its location.');
            btn.disabled = true;
            navigator.geolocation.getCurrentPosition(
                (p) => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('lat', p.coords.latitude.toFixed(3));
                    url.searchParams.set('lng', p.coords.longitude.toFixed(3));
                    window.location.href = url.toString();
                },
                () => { btn.disabled = false; alert('Couldn’t get your location.'); },
                { timeout: 10000 },
            );
        });
    });
}

/** New events default to the organiser's own timezone. */
export function initTimezone() {
    const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    document.querySelectorAll('[data-browser-timezone]').forEach((input) => {
        if (tz) input.value = tz;
    });
    document.querySelectorAll('[data-timezone-label]').forEach((el) => {
        const input = el.parentElement.querySelector('input[name="timezone"]');
        if (input?.value) el.textContent = `Time zone: ${input.value}`;
    });
}
