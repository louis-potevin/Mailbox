import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/* Copies a DNS record (or any text) to the clipboard. */
export default class extends Controller {
    static targets = ['source'];
    static values = { name: String, head: String };

    save() {
        const url = URL.createObjectURL(new Blob([`${this.headValue}\n\n${this.sourceTarget.textContent.trim()}\n`], { type: 'text/plain' }));
        Object.assign(document.createElement('a'), { href: url, download: this.nameValue }).click();
        setTimeout(() => URL.revokeObjectURL(url), 10_000);
    }

    print() {
        window.print();
    }

    async copy(event) {
        const button = event.currentTarget;
        try {
            await navigator.clipboard.writeText(this.sourceTarget.textContent.trim());
            button.classList.add('is-done');
            button.title = t('Copied');
            setTimeout(() => { button.classList.remove('is-done'); button.title = t('Copy'); }, 1500);
        } catch {
            window.getSelection()?.selectAllChildren(this.sourceTarget);
        }
    }
}
