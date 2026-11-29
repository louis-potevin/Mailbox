import { Controller } from '@hotwired/stimulus';

/*
 * The compose form: saves the draft in the background while writing, and
 * holds a sent message for a few seconds so it can be cancelled.
 */
export default class extends Controller {
    static targets = ['draftUid', 'status', 'sendButton', 'undo', 'countdown', 'ccRow', 'bccRow'];
    static values = { autosaveUrl: String, undoSeconds: Number };

    connect() {
        this.dirty = false;
        this.sending = false;
    }

    disconnect() {
        clearTimeout(this.saveTimer);
        clearInterval(this.countdownTimer);
    }

    show({ params: { row } }) {
        const target = row === 'cc' ? this.ccRowTarget : this.bccRowTarget;
        target.hidden = false;
        target.querySelector('.recipients__input')?.focus();
    }

    changed() {
        this.dirty = true;
        clearTimeout(this.saveTimer);
        this.saveTimer = setTimeout(() => this.autosave(), 4000);
    }

    async autosave() {
        if (!this.dirty || this.sending) return;
        this.dirty = false;
        window.dispatchEvent(new CustomEvent('compose:commit'));
        const data = new FormData(this.element);
        data.delete('attachments[]');
        try {
            const response = await fetch(this.autosaveUrlValue, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            const result = await response.json();
            if (result.draftUid) {
                this.draftUidTarget.value = result.draftUid;
                const time = new Date(result.savedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                this.statusTarget.textContent = `Draft saved at ${time}`;
            } else if (result.error) {
                this.statusTarget.textContent = result.error;
            }
        } catch {
            this.statusTarget.textContent = 'Not saved: connection lost';
            this.dirty = true;
        }
    }

    send(event) {
        if (this.sending) return;
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('compose:commit'));
        clearTimeout(this.saveTimer);
        if (this.undoSecondsValue <= 0) {
            this.submit();
            return;
        }
        let left = this.undoSecondsValue;
        this.countdownTarget.textContent = left;
        this.undoTarget.hidden = false;
        this.sendButtonTarget.disabled = true;
        this.countdownTimer = setInterval(() => {
            left -= 1;
            this.countdownTarget.textContent = left;
            if (left <= 0) this.sendNow();
        }, 1000);
    }

    cancel() {
        clearInterval(this.countdownTimer);
        this.undoTarget.hidden = true;
        this.sendButtonTarget.disabled = false;
        this.statusTarget.textContent = 'Sending cancelled';
    }

    sendNow() {
        clearInterval(this.countdownTimer);
        this.submit();
    }

    submit() {
        this.sending = true;
        this.sendButtonTarget.disabled = false;
        this.statusTarget.textContent = 'Sending…';
        this.element.requestSubmit(this.sendButtonTarget);
    }
}
