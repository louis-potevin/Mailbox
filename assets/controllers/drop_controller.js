import { Controller } from '@hotwired/stimulus';

/* Messages dragged from the list onto a folder are moved there. */
const TYPE = 'application/x-mailbox';

export default class extends Controller {
    static targets = ['form', 'uids', 'folder'];
    static values = { base: String };

    connect() {
        this.abort = new AbortController();
        document.addEventListener('dragstart', (event) => this.start(event), { signal: this.abort.signal });
    }

    disconnect() {
        this.abort.abort();
    }

    start(event) {
        const row = event.target.closest?.('.row[draggable="true"]');
        if (!row) return;
        const selected = [...document.querySelectorAll('.row.is-selected')];
        const rows = selected.includes(row) ? selected : [row];
        const folder = row.dataset.folder;
        const uids = rows.filter((r) => r.dataset.folder === folder).map((r) => r.dataset.uids).join(',');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData(TYPE, JSON.stringify({ folder, uids }));
        const ghost = document.createElement('div');
        ghost.className = 'drag-ghost';
        ghost.textContent = rows.length === 1 ? row.querySelector('.row__subject').textContent : String(rows.length);
        document.body.append(ghost);
        event.dataTransfer.setDragImage(ghost, 12, 12);
        setTimeout(() => ghost.remove());
    }

    over(event) {
        const item = event.target.closest('[data-folder]');
        if (!item || !event.dataTransfer.types.includes(TYPE)) return;
        event.preventDefault();
        item.classList.add('is-target');
    }

    leave(event) {
        event.target.closest('[data-folder]')?.classList.remove('is-target');
    }

    drop(event) {
        const item = event.target.closest('[data-folder]');
        const data = event.dataTransfer.getData(TYPE);
        if (!item || !data) return;
        event.preventDefault();
        item.classList.remove('is-target');
        const { folder, uids } = JSON.parse(data);
        if (folder === item.dataset.folder) return;
        this.formTarget.action = `${this.baseValue}/actions/${folder.split('/').map(encodeURIComponent).join('/')}`;
        this.uidsTarget.value = uids;
        this.folderTarget.value = item.dataset.folder;
        this.formTarget.requestSubmit();
    }
}
