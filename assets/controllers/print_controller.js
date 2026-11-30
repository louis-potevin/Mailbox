import { Controller } from '@hotwired/stimulus';

/* Prints the open message (see the print styles). */
export default class extends Controller {
    print() {
        this.element.closest('[popover]')?.hidePopover();
        window.print();
    }
}
