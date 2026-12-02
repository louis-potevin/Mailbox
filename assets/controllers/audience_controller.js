import { Controller } from '@hotwired/stimulus';

/* Shows the fields of the audience chosen (a plan, an address), hides the others. */
export default class extends Controller {
    connect() {
        this.show();
    }

    show() {
        const chosen = this.element.querySelector('input[name="audience"]:checked')?.value;
        for (const field of this.element.querySelectorAll('[data-audience-for]')) {
            const on = field.dataset.audienceFor === chosen;
            field.hidden = !on;
            for (const input of field.querySelectorAll('input, select')) input.required = on && input.type !== 'select-one';
        }
    }
}
