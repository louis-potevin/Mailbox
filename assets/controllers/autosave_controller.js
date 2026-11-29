import { Controller } from '@hotwired/stimulus';

/*
 * Settings forms save themselves: any change submits the form (through
 * Turbo, so the page and its theme are refreshed without a full reload).
 */
export default class extends Controller {
    save() {
        this.element.requestSubmit();
    }
}
