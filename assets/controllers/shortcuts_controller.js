import { Controller } from '@hotwired/stimulus';

/*
 * Keyboard shortcuts. Elements declare their own key with data-shortcut
 * ("e", "#", "g i"…): pressing it clicks them, preferring the reading
 * pane. j/k move through the list, o opens, x selects, ? shows the help.
 */
export default class extends Controller {
    static targets = ['dialog'];
    static values = { enabled: Boolean };

    connect() {
        this.pending = null;
        this.onKey = this.key.bind(this);
        document.addEventListener('keydown', this.onKey);
    }

    disconnect() {
        document.removeEventListener('keydown', this.onKey);
    }

    help() {
        this.dialogTarget.showModal();
    }

    key(event) {
        if (!this.enabledValue || event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey) return;
        const target = event.target;
        if (target.closest('input, textarea, select, [contenteditable="true"]') || this.dialogTarget.open) {
            if (event.key === 'Escape' && target.matches('input, textarea')) target.blur();
            return;
        }
        let key = event.key;
        if (this.pending === 'g') {
            key = `g ${key}`;
            this.pending = null;
        } else if (key === 'g') {
            this.pending = 'g';
            setTimeout(() => { this.pending = null; }, 1200);
            return;
        }

        switch (key) {
            case '?': this.help(); break;
            case 'j': this.move(1); break;
            case 'k': this.move(-1); break;
            case 'o':
            case 'Enter': this.focused()?.querySelector('.row__link')?.click(); break;
            case 'x': {
                const box = this.focused()?.querySelector('.row__select input');
                if (box && !box.disabled) { box.click(); }
                break;
            }
            default: {
                const element = this.find(key);
                if (!element) return;
                if (element.matches('input')) element.focus();
                else element.click();
            }
        }
        event.preventDefault();
    }

    find(key) {
        const selector = `[data-shortcut="${CSS.escape(key)}"]`;
        const reader = document.querySelector('#reader');
        return reader?.querySelector(selector) || document.querySelector(selector);
    }

    rows() {
        return [...document.querySelectorAll('.rows > .row')];
    }

    focused() {
        return document.querySelector('.row.is-focused') || document.querySelector('.row.row--open');
    }

    move(step) {
        const rows = this.rows();
        if (rows.length === 0) return;
        const current = this.focused();
        let index = current ? rows.indexOf(current) + step : 0;
        index = Math.max(0, Math.min(rows.length - 1, index));
        rows.forEach((row) => row.classList.remove('is-focused'));
        rows[index].classList.add('is-focused');
        rows[index].scrollIntoView({ block: 'nearest' });
    }
}
