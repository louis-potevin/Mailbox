import { Controller } from '@hotwired/stimulus';

/* The sidebar as a drawer on small screens. */
export default class extends Controller {
    static targets = ['panel', 'backdrop'];

    open() {
        this.panelTarget.classList.add('is-open');
        this.backdropTarget.hidden = false;
        this.panelTarget.querySelector('a, button')?.focus();
    }

    close() {
        this.panelTarget.classList.remove('is-open');
        this.backdropTarget.hidden = true;
    }
}
