import { Controller } from '@hotwired/stimulus';

/* Copies a DNS record (or any text) to the clipboard. */
export default class extends Controller {
    static targets = ['source'];

    async copy(event) {
        const button = event.currentTarget;
        try {
            await navigator.clipboard.writeText(this.sourceTarget.textContent.trim());
            button.classList.add('is-done');
            button.title = 'Copied';
            setTimeout(() => { button.classList.remove('is-done'); button.title = 'Copy'; }, 1500);
        } catch {
            window.getSelection()?.selectAllChildren(this.sourceTarget);
        }
    }
}
