import { Controller } from '@hotwired/stimulus';

/* A menu open on a wide page, folded on a narrow one. */
export default class extends Controller {
    connect() {
        if (window.matchMedia('(max-width: 48rem)').matches) this.element.open = false;
    }
}
