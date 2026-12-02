import { Controller } from '@hotwired/stimulus';

/*
 * Mail files (.eml, .mbox, .zip) dropped on the list are imported into the
 * open folder. Dragging messages between folders is left to "drop".
 */
export default class extends Controller {
    static values = { url: String, token: String, folder: String, busy: String };

    over(event) {
        if (!this.hasFiles(event)) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'copy';
        this.element.classList.add('is-file-target');
    }

    leave(event) {
        if (!this.element.contains(event.relatedTarget)) this.element.classList.remove('is-file-target');
    }

    async drop(event) {
        if (!this.hasFiles(event)) return;
        event.preventDefault();
        this.element.classList.remove('is-file-target');
        const files = [...event.dataTransfer.files].filter((f) => /\.(eml|mbox|zip)$/i.test(f.name));
        if (!files.length) return;
        const data = new FormData();
        data.append('_token', this.tokenValue);
        data.append('folder', this.folderValue);
        files.forEach((f) => data.append('files[]', f, f.name));
        this.element.setAttribute('aria-busy', 'true');
        this.element.dataset.busyText = this.busyValue;
        try {
            // Not followed: the page shown next tells what was imported.
            await fetch(this.urlValue, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' });
            window.Turbo.visit(window.location.href, { action: 'replace' });
        } finally {
            this.element.removeAttribute('aria-busy');
        }
    }

    hasFiles(event) {
        return [...(event.dataTransfer?.types || [])].includes('Files');
    }
}
