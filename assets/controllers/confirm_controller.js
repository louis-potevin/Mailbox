import { Controller } from '@hotwired/stimulus';

/*
 * Asks before an irreversible action. On a form, guards its submission; on
 * a button, guards the click. Users can turn it off (Settings › Reading).
 */
export default class extends Controller {
    static values = { message: String };

    connect() {
        this.guard = (event) => {
            if (document.body.dataset.confirm === 'off') return;
            if (!window.confirm(this.messageValue || 'Are you sure?')) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        };
        this.event = this.element.tagName === 'FORM' ? 'submit' : 'click';
        this.element.addEventListener(this.event, this.guard, true);
    }

    disconnect() {
        this.element.removeEventListener(this.event, this.guard, true);
    }
}
