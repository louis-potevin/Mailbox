import { Controller } from '@hotwired/stimulus';

/*
 * Command palette (Ctrl+K or Cmd+K): type a few letters of a folder, a
 * label or a setting and go there. Its entries are the links of the mail
 * and settings menus, fetched when it opens, so they are never out of date.
 */
const fold = (text) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

export default class extends Controller {
    static targets = ['input', 'list', 'empty'];
    static values = { url: String, search: String };

    connect() {
        this.items = [];
        this.onKey = (event) => {
            if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k') {
                // In the editor, Ctrl+K makes a link.
                if (event.target instanceof Element && event.target.closest('[contenteditable="true"]')) return;
                event.preventDefault();
                this.open();
            }
        };
        document.addEventListener('keydown', this.onKey);
    }

    disconnect() {
        document.removeEventListener('keydown', this.onKey);
    }

    async open() {
        if (this.element.open) return;
        this.element.showModal();
        this.inputTarget.value = '';
        this.inputTarget.focus();
        try {
            const response = await fetch(this.urlValue, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const seen = new Set();
            this.items = [];
            for (const section of doc.querySelectorAll('section[data-group]')) {
                for (const link of section.querySelectorAll('a.nav__item, a.button--compose')) {
                    const href = link.getAttribute('href');
                    const label = (link.querySelector('.nav__label')?.textContent || link.textContent).trim().replace(/\s+/g, ' ');
                    if (!href || !label || seen.has(href)) continue;
                    seen.add(href);
                    const kind = link.getAttribute('href').includes('/label/') ? this.element.dataset.labelWord : link.querySelector('.icon') && link.closest('[data-group]') && link.dataset.folder !== undefined ? this.element.dataset.folderWord : section.dataset.group;
                    this.items.push({ href, label, group: kind, icon: link.querySelector('svg, .dot')?.outerHTML || '', frame: link.dataset.turboFrame || null, key: fold(label) });
                }
            }
            this.filter();
        } catch {
            // Offline: the palette stays empty, the page is unchanged.
        }
    }

    filter() {
        const query = fold(this.inputTarget.value.trim());
        const found = query === '' ? this.items : this.items
            .map((item) => ({ item, rank: item.key.startsWith(query) ? 0 : item.key.split(/[\s›/-]+/).some((w) => w.startsWith(query)) ? 1 : item.key.includes(query) ? 2 : -1 }))
            .filter((x) => x.rank >= 0)
            .sort((a, b) => a.rank - b.rank)
            .map((x) => x.item);
        this.listTarget.replaceChildren(...found.slice(0, 50).map((item, i) => {
            const li = document.createElement('li');
            li.role = 'option';
            li.id = `palette-${i}`;
            li.className = 'palette__item';
            li.dataset.index = String(this.items.indexOf(item));
            li.innerHTML = item.icon;
            const label = document.createElement('span');
            label.textContent = item.label;
            const group = document.createElement('small');
            group.textContent = item.group;
            li.append(label, group);
            li.addEventListener('click', () => this.go(item));
            li.addEventListener('mousemove', () => this.select(i));
            return li;
        }));
        this.emptyTarget.hidden = found.length > 0 || this.items.length === 0;
        this.select(0);
    }

    select(index) {
        const options = [...this.listTarget.children];
        options.forEach((o, i) => o.setAttribute('aria-selected', i === index ? 'true' : 'false'));
        this.current = index;
        const chosen = options[index];
        if (chosen) {
            this.inputTarget.setAttribute('aria-activedescendant', chosen.id);
            chosen.scrollIntoView({ block: 'nearest' });
        }
    }

    move(event) {
        const count = this.listTarget.children.length;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (count) this.select((this.current + (event.key === 'ArrowDown' ? 1 : count - 1)) % count);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const chosen = this.listTarget.children[this.current];
            if (chosen) this.go(this.items[Number(chosen.dataset.index)]);
            else if (this.inputTarget.value.trim()) this.search();
        }
    }

    go(item) {
        this.element.close();
        if (item.frame) {
            const frame = document.getElementById(item.frame);
            if (frame) { frame.src = item.href; return; }
        }
        window.Turbo.visit(item.href);
    }

    search() {
        const q = this.inputTarget.value.trim();
        this.element.close();
        window.Turbo.visit(`${this.searchValue}?q=${encodeURIComponent(q)}`);
    }

    reset() {
        this.inputTarget.value = '';
    }
}
