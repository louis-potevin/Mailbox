import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * Checkboxes of the message list. While messages are selected, their toolbar
 * takes the place of the open message's. Shift extends the selection.
 */
export default class extends Controller {
    static targets = ['all', 'item', 'bulk', 'label', 'offer', 'scope'];
    static values = { total: Number, confirm: String };

    /* Beyond this page: the server applies the action to all that matches. */
    everything() {
        this.setScope(true);
        this.labelTarget.textContent = t('{n} selected', { n: this.totalValue });
    }

    setScope(all) {
        if (!this.hasScopeTarget) return;
        this.scopeTarget.value = all ? 'all' : '';
        const form = this.scopeTarget.form;
        if (all) form.dataset.turboConfirm = this.confirmValue;
        else delete form.dataset.turboConfirm;
        if (this.hasOfferTarget) this.offerTarget.hidden = all || !(this.itemTargets.length && this.itemTargets.every((box) => box.checked));
    }

    toggleAll() {
        this.itemTargets.forEach((box) => { if (!box.disabled) box.checked = this.allTarget.checked; });
        this.update();
    }

    clear() {
        this.itemTargets.forEach((box) => { box.checked = false; });
        this.update();
    }

    update(event) {
        const count = this.itemTargets.filter((box) => box.checked).length;
        this.itemTargets.forEach((box) => box.closest('.row')?.classList.toggle('is-selected', box.checked));
        this.bulkTarget.hidden = count === 0;
        this.labelTarget.textContent = t('{n} selected', { n: count });
        this.element.classList.toggle('is-selecting', count > 0);
        this.allTarget.checked = count > 0 && count === this.itemTargets.length;
        this.setScope(false);
        this.allTarget.indeterminate = count > 0 && count < this.itemTargets.length;
        if (event) this.last = event.currentTarget;
    }

    range(event) {
        const box = event.target.closest('input[type=checkbox]');
        if (!event.shiftKey || !box || !this.last || !this.itemTargets.includes(box)) return;
        const [a, b] = [this.itemTargets.indexOf(this.last), this.itemTargets.indexOf(box)].sort((x, y) => x - y);
        this.itemTargets.slice(a, b + 1).forEach((other) => { other.checked = box.checked; });
        this.update();
    }
}
