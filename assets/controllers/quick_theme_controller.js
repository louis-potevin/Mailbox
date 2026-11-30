import { Controller } from '@hotwired/stimulus';

/* Applies a theme at once: only the stylesheet changes, the page stays. */
export default class extends Controller {
    async apply(event) {
        event.preventDefault();
        const response = await fetch(this.element.action, { method: 'POST', body: new FormData(this.element), headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const { css, mode } = await response.json();
        const old = document.getElementById('theme-css');
        const next = old.cloneNode();
        next.href = css;
        // Keep the old colours until the new ones are there.
        next.addEventListener('load', () => old.remove(), { once: true });
        old.after(next);
        document.documentElement.dataset.colorMode = mode;
    }
}
