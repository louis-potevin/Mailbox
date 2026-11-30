import { Controller } from '@hotwired/stimulus';

/* Opens again the window of a form sent back with an error. */
export default class extends Controller {
    connect() {
        this.element.closest('[popover]')?.showPopover();
    }
}
