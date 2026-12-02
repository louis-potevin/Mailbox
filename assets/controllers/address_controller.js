import { Controller } from '@hotwired/stimulus';

/*
 * An address typed as a name, with its domain picked from a list. "Other
 * domain" opens a field for any domain; a whole address pasted or typed in
 * the name is split, its domain chosen in the list when it is there.
 */
export default class extends Controller {
    static targets = ['local', 'domain', 'other', 'otherField'];

    connect() {
        this.pick();
    }

    pick() {
        const other = this.domainTarget.value === '';
        this.otherFieldTarget.hidden = !other;
        this.otherTarget.required = other;
        if (other && document.activeElement === this.domainTarget) this.otherTarget.focus();
    }

    split() {
        const value = this.localTarget.value;
        const at = value.indexOf('@');
        if (at < 0) return;
        const domain = value.slice(at + 1).trim().toLowerCase();
        this.localTarget.value = value.slice(0, at);
        if (domain === '') return;
        const known = [...this.domainTarget.options].some((o) => o.value === domain);
        this.domainTarget.value = known ? domain : '';
        if (!known) this.otherTarget.value = domain;
        this.pick();
    }
}
