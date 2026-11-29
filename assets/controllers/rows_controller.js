import { Controller } from '@hotwired/stimulus';

/* Repeated form rows (filter conditions and actions): add and remove. */
export default class extends Controller {
    static targets = ['list', 'template', 'row'];

    add() {
        const index = `${Date.now()}${Math.floor(Math.random() * 1000)}`;
        const html = this.templateTarget.innerHTML.replaceAll('__i__', index);
        this.listTarget.insertAdjacentHTML('beforeend', html);
        this.listTarget.lastElementChild?.querySelector('input, select')?.focus();
    }

    remove(event) {
        event.currentTarget.closest('[data-rows-target="row"]')?.remove();
    }
}
