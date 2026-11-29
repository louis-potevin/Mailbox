import { Controller } from '@hotwired/stimulus';

/*
 * Menus built on <details>: close when clicking elsewhere, pressing Escape,
 * or opening another menu.
 */
export default class extends Controller {
    connect() {
        this.outside = (event) => {
            if (this.element.open && !this.element.contains(event.target)) {
                this.element.open = false;
            }
        };
        this.escape = (event) => {
            if (event.key === 'Escape' && this.element.open) {
                this.element.open = false;
                this.element.querySelector('summary')?.focus();
            }
        };
        this.toggled = () => {
            if (this.element.open) {
                document.querySelectorAll('details[open][data-controller~="dismiss"]').forEach((other) => {
                    if (other !== this.element && !other.contains(this.element)) other.open = false;
                });
                this.element.querySelector('.popover input:not([type=hidden]), .popover button, .popover a')?.focus({ preventScroll: true });
            }
        };
        document.addEventListener('click', this.outside);
        document.addEventListener('keydown', this.escape);
        this.element.addEventListener('toggle', this.toggled);
    }

    disconnect() {
        document.removeEventListener('click', this.outside);
        document.removeEventListener('keydown', this.escape);
        this.element.removeEventListener('toggle', this.toggled);
    }
}
