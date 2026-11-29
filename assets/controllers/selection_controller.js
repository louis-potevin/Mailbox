import { Controller } from '@hotwired/stimulus';

/* Checkboxes of the message list: the toolbar switches to bulk actions. */
export default class extends Controller {
    static targets = ['all', 'item', 'bulk', 'tools', 'title', 'label'];

    connect() {
        this.update();
    }

    toggleAll() {
        const on = this.allTarget.checked;
        this.itemTargets.forEach((box) => { if (!box.disabled) box.checked = on; });
        this.update();
    }

    update() {
        const checked = this.itemTargets.filter((box) => box.checked);
        const count = checked.length;
        this.itemTargets.forEach((box) => box.closest('.row')?.classList.toggle('is-selected', box.checked));
        if (this.hasBulkTarget) {
            this.bulkTarget.hidden = count === 0;
            this.toolsTarget.hidden = count > 0;
            this.titleTarget.hidden = count > 0;
            this.labelTarget.textContent = `${count} selected`;
        }
        if (this.hasAllTarget) {
            this.allTarget.checked = count > 0 && count === this.itemTargets.length;
            this.allTarget.indeterminate = count > 0 && count < this.itemTargets.length;
        }
    }
}
