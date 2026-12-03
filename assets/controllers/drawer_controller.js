import { Controller } from '@hotwired/stimulus';

/*
 * The sidebar as a drawer on small screens: while it is open, focus stays in
 * it, Escape closes it, and focus goes back to the button that opened it.
 */
export default class extends Controller {
    static targets = ['panel', 'backdrop'];

    connect() {
        this.keys = (event) => this.key(event);
    }

    disconnect() {
        document.removeEventListener('keydown', this.keys, true);
    }

    get button() {
        return this.element.querySelector('.topbar__menu');
    }

    open() {
        this.panelTarget.classList.add('is-open');
        this.backdropTarget.hidden = false;
        this.button?.setAttribute('aria-expanded', 'true');
        this.panelTarget.setAttribute('role', 'dialog');
        this.panelTarget.setAttribute('aria-modal', 'true');
        if (this.button) this.panelTarget.setAttribute('aria-label', this.button.getAttribute('aria-label') ?? '');
        document.addEventListener('keydown', this.keys, true);
        // The panel slides in: it can take focus once it is visible.
        requestAnimationFrame(() => requestAnimationFrame(() => this.focusable()[0]?.focus()));
    }

    close() {
        if (!this.panelTarget.classList.contains('is-open')) return;
        this.panelTarget.classList.remove('is-open');
        this.backdropTarget.hidden = true;
        this.button?.setAttribute('aria-expanded', 'false');
        this.panelTarget.removeAttribute('role');
        this.panelTarget.removeAttribute('aria-modal');
        this.panelTarget.removeAttribute('aria-label');
        document.removeEventListener('keydown', this.keys, true);
        this.button?.focus();
    }

    focusable() {
        return [...this.panelTarget.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])')]
            .filter((element) => element.offsetParent !== null);
    }

    key(event) {
        if (event.key === 'Escape') {
            // A menu open inside the drawer closes first.
            if (this.panelTarget.querySelector(':popover-open')) return;
            event.preventDefault();
            event.stopPropagation();
            this.close();
            return;
        }
        if (event.key !== 'Tab') return;
        const items = this.focusable();
        if (items.length === 0) return;
        const [first, last] = [items[0], items[items.length - 1]];
        if (event.shiftKey && (document.activeElement === first || !this.panelTarget.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !this.panelTarget.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    }
}
