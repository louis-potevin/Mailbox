import { Controller } from '@hotwired/stimulus';

/* "Messages before this day", as a search. */
export default class extends Controller {
    static targets = ['date', 'query'];

    go() {
        this.queryTarget.value = `before:${this.dateTarget.value}`;
    }
}
