import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * An address field as chips, with suggestions from the contacts. The real
 * value stays in a hidden input ("Name <address>, other@example.org").
 */
const EMAIL = /^[^\s@<>",;]+@[^\s@<>",;]+\.[^\s@<>",;]+$/;

/* Domains most people write to: a near miss of one is likely a typo. */
const COMMON = ['gmail.com', 'googlemail.com', 'outlook.com', 'outlook.fr', 'hotmail.com', 'hotmail.fr', 'live.com', 'live.fr', 'msn.com',
    'yahoo.com', 'yahoo.fr', 'yahoo.co.uk', 'icloud.com', 'me.com', 'proton.me', 'protonmail.com', 'aol.com', 'orange.fr', 'wanadoo.fr',
    'free.fr', 'sfr.fr', 'laposte.net', 'bbox.fr', 'gmx.de', 'gmx.net', 'web.de', 't-online.de', 'libero.it', 'mail.ru', 'yandex.ru',
    'qq.com', '163.com', 'naver.com', 'seznam.cz', 'wp.pl', 'o2.pl', 'interia.pl', 'skynet.be', 'bluewin.ch', 'telenet.be'];

/* Edits between two words: insert, delete, replace, swap two neighbours. */
function distance(a, b) {
    const d = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);
    for (let j = 1; j <= b.length; j++) d[0][j] = j;
    for (let i = 1; i <= a.length; i++) {
        for (let j = 1; j <= b.length; j++) {
            d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) d[i][j] = Math.min(d[i][j], d[i - 2][j - 2] + 1);
        }
    }
    return d[a.length][b.length];
}

export function likelyDomain(address) {
    const domain = address.split('@').pop().toLowerCase();
    if (COMMON.includes(domain)) return null;
    let best = null;
    for (const known of COMMON) {
        const n = distance(domain, known);
        if (n > 0 && n <= (known.length > 9 ? 2 : 1) && (!best || n < best.n)) best = { known, n };
    }
    return best?.known ?? null;
}

export default class extends Controller {
    static targets = ['value', 'chips', 'input', 'list'];
    static values = { url: String };

    connect() {
        this.addresses = this.parse(this.valueTarget.value);
        this.active = -1;
        this.onCommit = () => this.commit();
        this.form = this.element.closest('form');
        this.form.addEventListener('compose:commit', this.onCommit);
        // Another script changed the field (recipients moved to Bcc).
        this.element.addEventListener('recipients:set', (event) => { this.addresses = this.parse(event.detail); this.render(); });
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
            li.append(label);
            const likely = EMAIL.test(entry.address) ? likelyDomain(entry.address) : null;
            if (likely) {
                const fixed = `${entry.address.slice(0, entry.address.lastIndexOf('@'))}@${likely}`;
                li.classList.add('is-suspect');
                const fix = document.createElement('button');
                fix.type = 'button';
                fix.className = 'recipient__fix';
                fix.textContent = `→ ${likely}`;
                fix.title = fix.ariaLabel = t('Did you mean {address}?', { address: fixed });
                fix.addEventListener('click', () => {
                    this.addresses[index] = { ...entry, address: fixed };
                    this.render();
                    this.inputTarget.focus();
                });
                li.append(fix);
            }
            li.append(remove);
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
                options[this.active].scrollIntoView({ block: 'nearest' });
                this.inputTarget.setAttribute('aria-activedescendant', options[this.active].id);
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

    /* While typing; and before, on focus: the people one writes to most. */
    suggest() {
        clearTimeout(this.timer);
        const q = this.inputTarget.value.trim();
        this.timer = setTimeout(async () => {
            this.abort?.abort();
            this.abort = new AbortController();
            try {
                const response = await fetch(`${this.urlValue}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: this.abort.signal });
                if (!response.ok || response.redirected) return this.close();
                const taken = new Set([...this.form.querySelectorAll('[data-recipients-target=value]')].flatMap((v) => this.parse(v.value).map((e) => e.address.toLowerCase())));
                // The answer to an earlier text, or of a field already left.
                if (this.inputTarget.value.trim() !== q || document.activeElement !== this.inputTarget) return;
                this.show((await response.json()).filter((c) => c.members || !taken.has(c.address)), q);
            } catch (error) {
                if (error.name !== 'AbortError') this.close();
            }
        }, q ? 100 : 0);
    }

    mark(text, q) {
        const span = document.createElement('span');
        const fold = (s) => s.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
        const at = q ? fold(text).indexOf(fold(q)) : -1;
        if (at < 0 || fold(text).length !== text.length) { span.textContent = text; return span; }
        const b = document.createElement('mark');
        b.textContent = text.slice(at, at + q.length);
        span.append(text.slice(0, at), b, text.slice(at + q.length));
        return span;
    }

    show(found, q = '') {
        // Without a text typed, Enter and Tab must not pick someone by mistake.
        this.active = found.length && q ? 0 : -1;
        this.listTarget.replaceChildren(...found.map((contact, i) => {
            const li = document.createElement('li');
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', i === this.active ? 'true' : 'false');
            li.id = `${this.listTarget.id}-${i}`;
            const name = document.createElement('strong');
            name.append(this.mark(contact.name || contact.address, q));
            const address = document.createElement('span');
            if (contact.members) {
                li.classList.add('is-group');
                const names = contact.members.map((m) => m.name || m.address);
                address.textContent = names.slice(0, 3).join(', ') + (names.length > 3 ? ` +${names.length - 3}` : '');
            } else if (contact.name) address.append(this.mark(contact.address, q));
            li.append(name, address);
            li.addEventListener('mousedown', (event) => {
                event.preventDefault();
                // A group puts everyone in it, each as their own chip.
                this.add(contact.members ? contact.members.map((m) => this.format(m)).join(', ') : this.format(contact));
                this.inputTarget.value = '';
                this.close();
                this.inputTarget.focus();
                this.suggest();
            });
            return li;
        }));
        this.listTarget.hidden = found.length === 0;
        this.inputTarget.setAttribute('aria-expanded', found.length ? 'true' : 'false');
    }

    close() {
        clearTimeout(this.timer);
        this.listTarget.hidden = true;
        this.inputTarget.removeAttribute('aria-activedescendant');
        this.inputTarget.setAttribute('aria-expanded', 'false');
        this.active = -1;
    }
}
