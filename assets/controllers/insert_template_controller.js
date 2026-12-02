import { Controller } from '@hotwired/stimulus';

/* Puts a saved template into the message being written, where the cursor is. */
export default class extends Controller {
    static targets = ['menu'];

    insert({ params: { id } }) {
        const source = this.element.querySelector(`template[data-id="${id}"]`);
        const form = this.element.closest('form');
        const area = form?.querySelector('[data-controller~="editor"]');
        const editor = area && this.application.getControllerForElementAndIdentifier(area, 'editor');
        if (!source || !editor) return;
        editor.insert(source.innerHTML);
        const subject = form.querySelector('[name="subject"]');
        if (subject && subject.value.trim() === '' && source.dataset.subject) {
            subject.value = source.dataset.subject;
            subject.dispatchEvent(new Event('input', { bubbles: true }));
        }
        this.menuTarget.hidePopover?.();
    }
}
