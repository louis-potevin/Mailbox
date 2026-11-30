import { Controller } from '@hotwired/stimulus';

/*
 * Message list: a message opens in the reading pane (a Turbo frame, so the
 * list stays). Once it is loaded, its row takes the state the server gives.
 */
export default class extends Controller {
    static targets = ['row'];

    connect() {
        this.loaded = (event) => {
            const message = event.target.id === 'reader' && event.target.querySelector('.message');
            if (!message) return;
            this.rowTargets
                .filter((row) => row.dataset.uids.split(',').includes(message.dataset.uid) && row.dataset.folder === message.dataset.folder)
                .forEach((row) => row.classList.toggle('row--unread', message.dataset.seen === '0'));
        };
        document.addEventListener('turbo:frame-load', this.loaded);
    }

    disconnect() {
        document.removeEventListener('turbo:frame-load', this.loaded);
    }

    open(event) {
        const row = event.currentTarget.closest('.row');
        this.rowTargets.forEach((other) => {
            other.classList.remove('row--open', 'is-focused');
            other.querySelector('.row__link')?.removeAttribute('aria-current');
        });
        row.classList.add('row--open', 'is-focused');
        event.currentTarget.setAttribute('aria-current', 'true');
        document.querySelector('.main--mail')?.classList.add('has-message');
    }
}
