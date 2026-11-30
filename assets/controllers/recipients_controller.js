import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * An address field as chips, with suggestions from the contacts. The real
 * value stays in a hidden input ("Name <address>, other@example.org").
 */
const EMAIL = /^[^\s@<>",;]+@[^\s@<>",;]+\.[^\s@<>",;]+$/;

export default class extends Controller {
    static targets = ['value', 'chips', 'input', 'list'];
    static values = { url: String };

    connect() {
        this.addresses = this.parse(this.valueTarget.value);
        this.active = -1;
        this.onCommit = () => this.commit();
        this.form = this.element.closest('form');
        this.form.addEventListener('compose:commit', this.onCommit);
        this.render(false);
    }

    disconnect() {
        this.form.removeEventListener('compose:commit', this.onCommit);
    }

    parse(text) {
        const out = [];
        let current = '';
        let quoted = false;
        let angle = false;
        for (const char of text) {
            if (char === '"') quoted = !quoted;
            if (char === '<' && !quoted) angle = true;
            if (char === '>' && !quoted) angle = false;
            if ((char === ',' || char === ';') && !quoted && !angle) {
                if (current.trim()) out.push(this.entry(current));
                current = '';
                continue;
            }
            current += char;
        }
        if (current.trim()) out.push(this.entry(current));
        return out;
    }

    entry(raw) {
        const match = raw.trim().match(/^(.*)<([^<>]+)>$/);
        if (match) return { name: match[1].trim().replace(/^"|"$/g, ''), address: match[2].trim() };
        return { name: '', address: raw.trim() };
    }

    format(entry) {
        if (!entry.name) return entry.address;
        const name = /[",;<>]/.test(entry.name) ? `"${entry.name.replace(/"/g, '')}"` : entry.name;
        return `${name} <${entry.address}>`;
    }

    render(changed = true) {
        this.valueTarget.value = this.addresses.map((e) => this.format(e)).join(', ');
        this.chipsTarget.replaceChildren(...this.addresses.map((entry, index) => {
            const li = document.createElement('li');
            li.className = `recipient${EMAIL.test(entry.address) ? '' : ' is-invalid'}`;
            li.title = entry.address;
            const label = document.createElement('span');
            label.textContent = entry.name || entry.address;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'recipient__remove';
            remove.setAttribute('aria-label', t('Remove {name}', { name: entry.address }));
            remove.textContent = '×';
            remove.addEventListener('click', () => this.remove(index));
            li.append(label, remove);
            return li;
        }));
        if (changed) this.element.dispatchEvent(new Event('input', { bubbles: true }));
    }

    add(text) {
        const before = this.addresses.length;
        for (const entry of this.parse(text)) {
            if (!this.addresses.some((e) => e.address.toLowerCase() === entry.address.toLowerCase())) {
                this.addresses.push(entry);
            }
        }
        if (this.addresses.length !== before) this.render();
    }

    remove(index) {
        this.addresses.splice(index, 1);
        this.render();
        this.inputTarget.focus();
    }

    commit() {
        const text = this.inputTarget.value.trim();
        this.close();
        if (!text) return;
        this.add(text);
        this.inputTarget.value = '';
    }

    paste(event) {
        const text = event.clipboardData?.getData('text') ?? '';
        if (/[,;\n]/.test(text)) {
            event.preventDefault();
            this.add(text.replace(/\n/g, ','));
        }
    }

    key(event) {
        const options = [...this.listTarget.querySelectorAll('[role=option]')];
        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp':
                if (this.listTarget.hidden || options.length === 0) return;
                event.preventDefault();
                this.active = (this.active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
                options.forEach((o, i) => o.setAttribute('aria-selected', i === this.active ? 'true' : 'false'));
                return;
            case 'Enter':
            case 'Tab':
            case ',':
            case ';':
                if (!this.listTarget.hidden && this.active >= 0) {
                    event.preventDefault();
                    options[this.active].dispatchEvent(new Event('mousedown'));
                    return;
                }
                if (this.inputTarget.value.trim()) {
                    event.preventDefault();
                    this.commit();
                }
                return;
            case 'Backspace':
                if (this.inputTarget.value === '' && this.addresses.length) {
                    this.remove(this.addresses.length - 1);
                }
                return;
            case 'Escape':
                this.close();
        }
    }

    suggest() {
        clearTimeout(this.timer);
        const q = this.inputTarget.value.trim();
        if (q.length < 1) {
            this.close();
            return;
        }
        this.timer = setTimeout(async () => {
            try {
                const response = await fetch(`${this.urlValue}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
                const found = (await response.json()).filter((c) => !this.addresses.some((e) => e.address === c.address));
                this.show(found);
            } catch {
                this.close();
            }
        }, 120);
    }

    show(found) {
        this.active = found.length ? 0 : -1;
        this.listTarget.replaceChildren(...found.map((contact, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
            const name = document.createElement('strong');
            name.textContent = contact.name || contact.address;
            const address = document.createElement('span');
            address.textContent = contact.name ? contact.address : '';
            li.append(name, address);
            li.addEventListener('mousedown', (event) => {
                event.preventDefault();
                this.add(this.format(contact));
                this.inputTarget.value = '';
                this.close();
                this.inputTarget.focus();
            });
            return li;
        }));
        this.listTarget.hidden = found.length === 0;
        this.inputTarget.setAttribute('aria-expanded', found.length ? 'true' : 'false');
    }

    close() {
        this.listTarget.hidden = true;
        this.inputTarget.setAttribute('aria-expanded', 'false');
        this.active = -1;
    }
}
