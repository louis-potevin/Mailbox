import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/* Answers of the documentation while typing; arrows and Enter choose. */
export default class extends Controller {
    static targets = ['input', 'list'];
    static values = { url: String };

    connect() {
        this.shortcut = (event) => {
            if (event.key !== '/' || event.target.closest('input, textarea, select')) return;
            event.preventDefault();
            this.inputTarget.focus();
        };
        document.addEventListener('keydown', this.shortcut);
    }

    disconnect() {
        document.removeEventListener('keydown', this.shortcut);
        clearTimeout(this.timer);
    }

    search() {
        clearTimeout(this.timer);
        const q = this.inputTarget.value.trim();
        if (q.length < 2) return this.close();
        this.timer = setTimeout(async () => {
            this.abort?.abort();
            this.abort = new AbortController();
            try {
                const response = await fetch(`${this.urlValue}?q=${encodeURIComponent(q)}`, { signal: this.abort.signal });
                if (response.ok && document.activeElement === this.inputTarget) this.show(await response.json());
            } catch { /* Typing went on, or offline: Enter still searches. */ }
        }, 120);
    }

    show(results) {
        this.active = -1;
        const items = results.map((result, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.id = `${this.listTarget.id}-${i}`;
            const a = document.createElement('a');
            a.href = result.url;
            a.tabIndex = -1;
            const title = document.createElement('strong');
            title.textContent = result.title;
            const page = document.createElement('small');
            page.textContent = result.page;
            const text = document.createElement('span');
            text.textContent = result.text;
            a.append(title, page, text);
            li.append(a);
            return li;
        });
        if (!items.length) {
            const li = document.createElement('li');
            li.className = 'help-search__none';
            li.textContent = t('No answer. Try other words.');
            items.push(li);
        }
        this.listTarget.replaceChildren(...items);
        this.listTarget.hidden = false;
        this.inputTarget.setAttribute('aria-expanded', 'true');
    }

    key(event) {
        const options = [...this.listTarget.querySelectorAll('[role=option]')];
        if (event.key === 'Escape') return this.close();
        if (this.listTarget.hidden || !options.length) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            this.active = (this.active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
            options.forEach((o, i) => o.setAttribute('aria-selected', String(i === this.active)));
            options[this.active].scrollIntoView({ block: 'nearest' });
            this.inputTarget.setAttribute('aria-activedescendant', options[this.active].id);
        } else if (event.key === 'Enter' && this.active >= 0) {
            event.preventDefault();
            options[this.active].querySelector('a').click();
            this.close();
        }
    }

    leave(event) {
        if (!this.element.contains(event.relatedTarget)) this.close();
    }

    close() {
        clearTimeout(this.timer);
        this.listTarget.hidden = true;
        this.inputTarget.setAttribute('aria-expanded', 'false');
        this.inputTarget.removeAttribute('aria-activedescendant');
    }
}
