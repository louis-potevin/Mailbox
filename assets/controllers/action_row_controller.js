import { Controller } from '@hotwired/stimulus';

/* A filter action: shows the value field its type needs. */
export default class extends Controller {
    static targets = ['type', 'move', 'label', 'forward'];

    change() {
        const type = this.typeTarget.value;
        for (const [name, field] of [['move', this.moveTarget], ['label', this.labelTarget], ['forward', this.forwardTarget]]) {
            field.hidden = name !== type;
            field.disabled = name !== type;
        }
    }
}
