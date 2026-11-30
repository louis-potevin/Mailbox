import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/* Attachments by button or drag and drop, listed before sending. */
export default class extends Controller {
    static targets = ['list', 'input', 'zone'];
    static values = { max: Number };

    connect() {
        this.kept = [...this.listTarget.children];
    }

    pick() {
        this.inputTarget.click();
    }

    over(event) {
        if (!event.dataTransfer?.types.includes('Files')) return;
        event.preventDefault();
        this.element.classList.add('is-dragging');
    }

    leave() {
        this.element.classList.remove('is-dragging');
    }

    drop(event) {
        this.leave();
        if (!event.dataTransfer?.files.length) return;
        event.preventDefault();
        const transfer = new DataTransfer();
        [...this.inputTarget.files, ...event.dataTransfer.files].forEach((file) => transfer.items.add(file));
        this.inputTarget.files = transfer.files;
        this.render();
    }

    remove(index) {
        const transfer = new DataTransfer();
        [...this.inputTarget.files].forEach((file, i) => { if (i !== index) transfer.items.add(file); });
        this.inputTarget.files = transfer.files;
        this.render();
    }

    render() {
        const files = [...this.inputTarget.files];
        const total = files.reduce((sum, file) => sum + file.size, 0);
        const items = files.map((file, index) => {
            const li = document.createElement('li');
            li.className = 'attachment';
            const name = document.createElement('span');
            name.className = 'attachment__name';
            name.textContent = file.name;
            const size = document.createElement('span');
            size.className = 'attachment__size';
            size.textContent = this.size(file.size);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'recipient__remove';
            remove.setAttribute('aria-label', t('Remove {name}', { name: file.name }));
            remove.textContent = '×';
            remove.addEventListener('click', () => this.remove(index));
            li.append(name, size, remove);
            return li;
        });
        this.listTarget.replaceChildren(...this.kept, ...items);
        this.zoneTarget.hidden = total <= this.maxValue;
        this.zoneTarget.textContent = t('Too large: {size} of {max} allowed', { size: this.size(total), max: this.size(this.maxValue) });
        this.element.dispatchEvent(new Event('input', { bubbles: true }));
    }

    size(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
        return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    }
}
