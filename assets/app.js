import './stimulus_bootstrap.js';
import '@hotwired/turbo';
import { StreamActions, config } from '@hotwired/turbo';
import { confirmDialog } from './dialog.js';
import './csp.js';

config.forms.confirm = confirmDialog;

/* After a reply: show it in its conversation, if it is still open. */
StreamActions['reload-message'] = function () {
    const open = document.querySelector('#reader .message');
    if (open?.dataset.uid === this.dataset.uid && open.dataset.folder === this.dataset.folder) {
        const reader = document.getElementById('reader');
        if (reader.getAttribute('src')?.endsWith(this.dataset.src)) reader.reload();
        else reader.src = this.dataset.src;
    }
};
