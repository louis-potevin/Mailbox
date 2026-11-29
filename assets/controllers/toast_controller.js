import { Controller } from '@hotwired/stimulus';

/* Notifications disappear after a few seconds (errors stay longer). */
export default class extends Controller {
    connect() {
        const delay = this.element.classList.contains('toast--error') ? 9000 : 4500;
        this.timer = setTimeout(() => this.close(), delay);
    }

    disconnect() {
        clearTimeout(this.timer);
    }

    close() {
        this.element.classList.add('is-leaving');
        setTimeout(() => this.element.remove(), 200);
    }
}
