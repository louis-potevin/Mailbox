import { Controller } from '@hotwired/stimulus';

/*
 * Message list: when a message opens in the reading pane (a Turbo frame,
 * so the list itself is not reloaded), highlight its row and show it as read.
 */
export default class extends Controller {
    select(event) {
        const row = event.currentTarget;
        this.element.querySelectorAll('[aria-current="true"]').forEach((other) => other.removeAttribute('aria-current'));
        row.setAttribute('aria-current', 'true');
        row.classList.remove('row--unread');
    }
}
