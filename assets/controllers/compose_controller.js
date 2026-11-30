import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';
import { confirmDialog } from '../dialog.js';

/*
 * The compose form. It saves the draft while the user writes, and when it
 * is closed or left. A sent message waits a few seconds in the outbox (kept
 * across page changes) so that sending can be undone.
 */
export default class extends Controller {
    static targets = ['draftUid', 'status', 'sendButton', 'countdown', 'ccRow', 'bccRow', 'variantField', 'focus', 'formatting'];
    static values = { autosaveUrl: String, undoSeconds: Number, variant: String };

    connect() {
        this.abort = new AbortController();
        const { signal } = this.abort;
        window.addEventListener('pagehide', () => this.flush(true), { signal });
        window.addEventListener('beforeunload', (event) => { if (this.element.dataset.pending) event.preventDefault(); }, { signal });
        // A server error must not swallow the message (nor replace the page).
        this.element.addEventListener('turbo:before-fetch-response', (event) => {
            if (event.detail.fetchResponse.response.status >= 500) event.preventDefault();
        }, { signal });
        this.element.addEventListener('turbo:submit-end', (event) => {
            const { success, fetchResponse } = event.detail;
            const answered = fetchResponse?.contentType?.includes('turbo-stream');
            if (!success && !answered) this.failed();
        }, { signal });
        if (this.element.dataset.pending) {
            this.countdown();
        } else if (!this.element.dataset.moved) {
            // A reply starts at the top of the message, above the quote.
            this.focusTargets[0]?.focus({ preventScroll: true });
            this.element.scrollIntoView({ block: 'nearest' });
        }
        delete this.element.dataset.moved;
    }

    disconnect() {
        this.abort.abort();
        clearTimeout(this.saveTimer);
        clearInterval(this.timer);
        // Removed from the page while writing (not moved, not sent).
        queueMicrotask(() => { if (!this.element.isConnected) this.flush(); });
    }

    // ---- Drafts

    changed() {
        this.element.dataset.dirty = '1';
        this.element.dataset.touched = '1';
        clearTimeout(this.saveTimer);
        this.saveTimer = setTimeout(() => this.autosave(), 4000);
    }

    payload() {
        this.dispatch('commit', { prefix: 'compose' });
        const data = new FormData(this.element);
        data.delete('attachments[]');
        return data;
    }

    async autosave() {
        if (!this.element.dataset.dirty || this.element.dataset.done) return;
        // One save at a time: each one replaces the previous draft.
        await this.saving;
        delete this.element.dataset.dirty;
        this.saving = (async () => {
            try {
                const response = await fetch(this.autosaveUrlValue, { method: 'POST', body: this.payload(), headers: { Accept: 'application/json' } });
                const result = await response.json();
                if (result.draftUid) {
                    this.follow(result);
                    this.draftUidTarget.value = result.draftUid;
                    this.statusTarget.textContent = t('Saved {time}', { time: new Date(result.savedAt).toLocaleTimeString(document.documentElement.lang, { hour: '2-digit', minute: '2-digit' }) });
                } else if (result.error) {
                    this.statusTarget.textContent = result.error;
                }
            } catch {
                this.statusTarget.textContent = t('Not saved: connection lost');
                this.element.dataset.dirty = '1';
            }
        })();
        await this.saving;
    }

    /* Files kept from a message are now in the draft just saved. */
    follow({ draftUid, kept, sourcePath }) {
        const boxes = [...this.element.querySelectorAll('[name="keep[]"]')];
        if (!kept?.length || !sourcePath) return;
        const checked = boxes.filter((box) => box.checked);
        if (checked.length !== kept.length) return;
        boxes.filter((box) => !box.checked).forEach((box) => box.closest('li').remove());
        checked.forEach((box, i) => { box.value = kept[i]; });
        this.element.querySelector('[name=source_path]').value = sourcePath;
        this.element.querySelector('[name=source_uid]').value = draftUid;
    }

    /* Last chance to save, when the page or the form goes away. */
    flush(leaving = false) {
        const waiting = leaving && this.element.dataset.pending;
        if (this.element.dataset.done || (!waiting && (!this.element.dataset.dirty || this.element.dataset.pending))) return;
        delete this.element.dataset.dirty;
        navigator.sendBeacon(this.autosaveUrlValue, this.payload());
    }

    /* Any submit button: wait for a running save, then close for good. */
    async submitting(event) {
        if (event.submitter?.value === 'discard' && this.element.dataset.touched && !this.element.dataset.settled) {
            event.preventDefault();
            event.stopImmediatePropagation();
            const { submitter } = event;
            if (await confirmDialog(t('Discard this message?'))) {
                this.element.dataset.settled = '1';
                this.element.requestSubmit(submitter);
            }
            return;
        }
        // Nothing written: closing leaves no draft behind.
        if (event.submitter?.value === 'save' && !this.element.dataset.touched) {
            event.preventDefault();
            event.stopImmediatePropagation();
            this.element.remove();
            return;
        }
        if (this.saving && !this.element.dataset.settled) {
            event.preventDefault();
            event.stopImmediatePropagation();
            const { submitter } = event;
            await this.saving;
            this.element.dataset.settled = '1';
            this.element.requestSubmit(submitter);
            return;
        }
        clearTimeout(this.saveTimer);
        this.dispatch('commit', { prefix: 'compose' });
        this.element.dataset.done = '1';
    }

    // ---- Sending

    send(event) {
        event.preventDefault();
        const tooLarge = this.element.querySelector('.compose__too-large:not([hidden])');
        if (tooLarge) {
            tooLarge.scrollIntoView({ block: 'nearest' });
            return;
        }
        this.dispatch('commit', { prefix: 'compose' });
        clearTimeout(this.saveTimer);
        const outbox = document.getElementById('outbox');
        if (this.undoSecondsValue <= 0 || this.variantValue === 'page' || !outbox) {
            this.element.requestSubmit(this.sendButtonTarget);
            return;
        }
        this.element.dataset.pending = '1';
        this.move(outbox, true);
    }

    countdown() {
        let left = this.undoSecondsValue;
        this.countdownTarget.textContent = left;
        this.timer = setInterval(() => {
            left -= 1;
            this.countdownTarget.textContent = left;
            if (left <= 0) this.sendNow();
        }, 1000);
    }

    sendNow() {
        clearInterval(this.timer);
        this.element.classList.add('is-sending');
        this.element.requestSubmit(this.sendButtonTarget);
    }

    failed() {
        for (const name of ['done', 'pending', 'settled']) delete this.element.dataset[name];
        this.element.dataset.dirty = '1';
        this.element.classList.remove('is-sending');
        this.toDock();
        this.statusTarget.textContent = t('Not sent: your message is still here.');
    }

    cancel() {
        clearInterval(this.timer);
        delete this.element.dataset.pending;
        this.toDock();
    }

    /* Enter in the date must not send the message. */
    ignore() {}

    // ---- Window

    popOut() {
        this.toDock();
    }

    toDock() {
        const dock = document.getElementById('compose-dock');
        // Whatever was open there is saved as a draft when it leaves.
        this.variantValue = 'dock';
        this.variantFieldTarget.value = 'dock';
        this.element.classList.remove('compose--inline', 'is-minimized');
        this.element.classList.add('compose--dock');
        this.move(dock, false);
    }

    move(container, append) {
        this.element.dataset.moved = '1';
        if (append) container.append(this.element);
        else container.replaceChildren(this.element);
    }

    minimize() {
        this.element.classList.toggle('is-minimized');
        this.element.classList.remove('is-maximized');
    }

    restore() {
        this.element.classList.remove('is-minimized');
    }

    maximize() {
        this.element.classList.toggle('is-maximized');
        this.element.classList.remove('is-minimized');
    }

    show({ params: { row }, currentTarget }) {
        const target = row === 'cc' ? this.ccRowTarget : this.bccRowTarget;
        target.hidden = false;
        currentTarget.hidden = true;
        target.querySelector('.recipients__input')?.focus();
    }

    format({ currentTarget }) {
        this.formattingTarget.hidden = !this.formattingTarget.hidden;
        currentTarget.setAttribute('aria-expanded', String(!this.formattingTarget.hidden));
    }
}
