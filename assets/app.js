import './stimulus_bootstrap.js';
import '@hotwired/turbo';
import { StreamActions, config } from '@hotwired/turbo';
import { confirmDialog } from './dialog.js';
import './csp.js';
import { t } from './i18n.js';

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

/* The special event follows the page: Turbo keeps <html> from one visit to the next. */
document.addEventListener('turbo:render', () => {
    const event = document.querySelector('meta[name="mb-event"]')?.content ?? '';
    if (event) document.documentElement.dataset.event = event;
    else delete document.documentElement.dataset.event;
});

/* A form the server could not take: said, and what was typed stays. */
document.addEventListener('turbo:before-fetch-response', (event) => {
    const { response } = event.detail.fetchResponse;
    if (!(event.target instanceof HTMLFormElement) || event.target.method === 'get' || response.ok || response.status === 422 || event.defaultPrevented) return;
    event.preventDefault();
    const toasts = document.getElementById('toasts');
    if (!toasts) return;
    const toast = document.createElement('div');
    toast.className = 'toast toast--error';
    toast.setAttribute('role', 'alert');
    toast.dataset.controller = 'toast';
    const text = document.createElement('span');
    text.textContent = t('This could not be done. What you typed is still here: try again, or reload the page.');
    toast.append(text);
    toasts.append(toast);
});

// On paper, a message shows its full headers: who, to whom, when.
const printed = new Set();
addEventListener('beforeprint', () => {
    for (const details of document.querySelectorAll('.who__details:not([open])')) {
        details.open = true;
        printed.add(details);
    }
});
addEventListener('afterprint', () => {
    for (const details of printed) details.open = false;
    printed.clear();
});

// A window opened over the page closes with a click on the shade around it,
// unless the press started inside (a text selection that ends outside).
let pressedOnShade = false;
const outside = (dialog, event) => {
    const box = dialog.getBoundingClientRect();
    return event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
};
addEventListener('pointerdown', (event) => {
    pressedOnShade = event.target instanceof HTMLDialogElement && event.target.open && outside(event.target, event);
});
addEventListener('click', (event) => {
    const dialog = event.target;
    if (dialog instanceof HTMLDialogElement && dialog.open && pressedOnShade && outside(dialog, event) && !dialog.dataset.stay) {
        // As if Escape was pressed: whoever listens for "cancel" can answer.
        const cancel = new Event('cancel', { cancelable: true });
        if (dialog.dispatchEvent(cancel)) dialog.close();
    }
    pressedOnShade = false;
});
