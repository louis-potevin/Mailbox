import { Controller } from '@hotwired/stimulus';

/*
 * Message list: a message opens in the reading pane (a Turbo frame, so the
 * list stays); its row is highlighted and shown as read.
 */
export default class extends Controller {
    static targets = ['row'];

    open(event) {
        const row = event.currentTarget.closest('.row');
        this.rowTargets.forEach((other) => {
            other.classList.remove('row--open', 'is-focused');
            other.querySelector('.row__link')?.removeAttribute('aria-current');
        });
        row.classList.add('row--open', 'is-focused');
        row.classList.remove('row--unread');
        event.currentTarget.setAttribute('aria-current', 'true');
        document.querySelector('.main--mail')?.classList.add('has-message');
    }
}
