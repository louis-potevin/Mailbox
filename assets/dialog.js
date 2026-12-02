import { t } from './i18n.js';

/* Questions asked with a native <dialog>: keyboard, focus and Escape work. */
function ask({ message, input = null, action, danger = false }) {
    const dialog = document.createElement('dialog');
    dialog.className = 'dialog dialog--ask';
    dialog.closedBy = 'any';
    const form = document.createElement('form');
    form.method = 'dialog';
    const text = document.createElement('p');
    text.textContent = message;
    form.append(text);
    if (input) {
        Object.assign(input, { className: 'input', ariaLabel: message });
        form.append(input);
    }
    const buttons = document.createElement('div');
    buttons.className = 'dialog__buttons';
    const cancel = Object.assign(document.createElement('button'), { className: 'button', value: '', textContent: t('Cancel'), formNoValidate: true });
    const ok = Object.assign(document.createElement('button'), { className: `button ${danger ? 'button--danger' : 'button--primary'}`, value: 'ok', textContent: action });
    buttons.append(cancel, ok);
    form.append(buttons);
    dialog.append(form);
    document.body.append(dialog);
    // Enter confirms, as people expect of a dialog.
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target !== cancel) {
            event.preventDefault();
            if (form.reportValidity()) dialog.close('ok');
        }
    });
    const { promise, resolve } = Promise.withResolvers();
    dialog.addEventListener('close', () => {
        resolve(dialog.returnValue === 'ok' ? (input?.value ?? true) : null);
        dialog.remove();
    }, { once: true });
    dialog.showModal();
    (input ?? ok).focus();
    return promise;
}

/*
 * A question with more than one way forward: the value of the chosen
 * button, or null when it was cancelled.
 */
export function chooseDialog(message, choices) {
    const dialog = document.createElement('dialog');
    dialog.className = 'dialog dialog--ask';
    dialog.closedBy = 'any';
    const form = document.createElement('form');
    form.method = 'dialog';
    const text = document.createElement('p');
    text.textContent = message;
    const buttons = document.createElement('div');
    buttons.className = 'dialog__buttons';
    buttons.append(Object.assign(document.createElement('button'), { className: 'button', value: '', textContent: t('Cancel') }));
    for (const { value, label, primary } of choices) {
        buttons.append(Object.assign(document.createElement('button'), { className: `button${primary ? ' button--primary' : ''}`, value, textContent: label }));
    }
    form.append(text, buttons);
    dialog.append(form);
    document.body.append(dialog);
    const { promise, resolve } = Promise.withResolvers();
    dialog.addEventListener('close', () => { resolve(dialog.returnValue || null); dialog.remove(); }, { once: true });
    dialog.showModal();
    buttons.querySelector('.button--primary')?.focus();
    return promise;
}

/* The button repeats the action asked for, not "Continue". */
export async function confirmDialog(message, form = null, submitter = null) {
    const label = (submitter?.textContent?.trim() || submitter?.title || '').replace(/\s+/g, ' ').replace(/\s*\([^)]*\)$/, '');
    if (document.body.dataset.confirm === 'off') return true;
    return (await ask({ message, action: label && label.length <= 40 ? label : t('Continue'), danger: true })) !== null;
}

export function promptUrl(message, value = '') {
    const input = document.createElement('input');
    Object.assign(input, { type: 'url', required: true, pattern: '(https?://|mailto:).+', placeholder: 'https://', value });
    return ask({ message, input, action: t('Insert') });
}
