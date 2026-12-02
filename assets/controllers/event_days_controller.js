import { Controller } from '@hotwired/stimulus';

/* When the decoration changes, offer its usual days (worked out on the server). */
export default class extends Controller {
    static targets = ['starts', 'ends'];
    static values = { usual: Object };

    usualDays(event) {
        const days = this.usualValue[event.target.value];
        if (days) [this.startsTarget.value, this.endsTarget.value] = days;
    }
}
