import { Controller } from '@hotwired/stimulus';

/* Shows or hides a password while typing it. */
export default class extends Controller {
    static targets = ['input', 'button'];

    toggle() {
        const show = this.inputTarget.type === 'password';
        this.inputTarget.type = show ? 'text' : 'password';
        this.buttonTarget.setAttribute('aria-pressed', show ? 'true' : 'false');
        this.buttonTarget.setAttribute('aria-label', show ? 'Hide the password' : 'Show the password');
        this.inputTarget.focus();
    }
}
