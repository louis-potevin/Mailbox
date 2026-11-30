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
        // After an action, the keyboard goes on from the same place.
        this.leaving = (event) => {
            if (!['bulk', 'reader-form'].includes(event.target.id)) return;
            const at = this.rowTargets.findIndex((row) => row.matches('.is-focused, .row--open'));
            if (at >= 0) sessionStorage.setItem('mailbox.at', JSON.stringify([location.pathname.split('/')[1], at, Date.now()]));
        };
        document.addEventListener('turbo:submit-start', this.leaving);
        const [, at, when] = JSON.parse(sessionStorage.getItem('mailbox.at') ?? '[0,-1,0]');
        sessionStorage.removeItem('mailbox.at');
        const row = Date.now() - when < 8000 && !this.element.querySelector('.row--open') ? this.rowTargets[Math.min(at, this.rowTargets.length - 1)] : null;
        if (row && at >= 0 && document.activeElement === document.body) {
            row.classList.add('is-focused');
            row.querySelector('.row__link')?.focus({ preventScroll: true });
            row.scrollIntoView({ block: 'nearest' });
        }
    }

    disconnect() {
        document.removeEventListener('turbo:frame-load', this.loaded);
        document.removeEventListener('turbo:submit-start', this.leaving);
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
