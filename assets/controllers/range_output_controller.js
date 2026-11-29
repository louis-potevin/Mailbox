import { Controller } from '@hotwired/stimulus';

/* Shows a slider's value next to its label. */
export default class extends Controller {
    connect() {
        this.show();
    }

    show() {
        const output = this.element.closest('.field')?.querySelector('output');
        if (output) output.textContent = this.element.value;
    }
}
