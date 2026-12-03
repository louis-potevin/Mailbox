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
            case 'Enter': {
                // Enter on a link or a button is theirs: it follows the link, presses the button.
                if (key === 'Enter' && target.closest('a, button, summary, [role="button"], [tabindex]')) return;
                const link = this.focused()?.querySelector('.row__link');
                if (!link) return;
                link.click();
                break;
            }
            case 'x': {
                const box = this.focused()?.querySelector('.row__select input');
                if (box && !box.disabled) { box.click(); }
                break;
            }
            case 'Escape': {
                // Only when there is a selection to clear: otherwise Escape closes what is open.
                const clear = document.querySelector('.bulk:not([hidden]) [data-action="selection#clear"]');
                if (!clear) return;
                clear.click();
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
        const action = { e: 'archive', '#': 'trash', '!': 'junk', s: 'flag', U: 'unread' }[key];
        if (action) {
            // Those selected, then the line pointed at, then the open message.
            const bulk = document.querySelector('.bulk:not([hidden])');
            if (bulk) return bulk.querySelector(`[name=action][value="${action}"]`) || (key === '#' ? bulk.querySelector('[name=action][value=delete]') : null);
            const row = document.querySelector('.row.is-focused:not(.row--open)');
            if (row) return this.rowAction(row, key === 's' ? ['flag', 'unflag'] : [action]);
        }
        if (key === 'v' || key === 'l') {
            // Menus too: those selected, then the line pointed at (selected for it), then the open message.
            let bulk = document.querySelector('.bulk:not([hidden])');
            const row = document.querySelector('.row.is-focused:not(.row--open)');
            if (!bulk && row) {
                row.querySelector('.row__select input:not(:checked)')?.click();
                bulk = document.querySelector('.bulk:not([hidden])');
            }
            if (bulk) return bulk.querySelector(selector);
        }
        return reader?.querySelector(selector) || document.querySelector(selector);
    }

    /* A button of the line, or one made for what the line does not show. */
    rowAction(row, actions) {
        const own = [...row.querySelectorAll('.row__actions [name=single]')].find((b) => actions.includes(b.value.split(':').pop()));
        if (own) return own;
        const model = row.querySelector('.row__actions [name=single]');
        if (!model) return null;
        const button = model.cloneNode(false);
        button.removeAttribute('id');
        button.value = `${row.dataset.uids}:${actions[0]}`;
        button.hidden = true;
        row.append(button);
        return button;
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
        const link = rows[index].querySelector('.row__link');
        link?.focus({ preventScroll: true });
        // A message is open: the next one takes its place, so that keys act on what is seen.
        if (current && current !== rows[index] && document.querySelector('#reader .message') && link?.dataset.turboFrame === 'reader') link.click();
    }
}
