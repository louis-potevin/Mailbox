import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';
import { confirmDialog, chooseDialog } from '../dialog.js';

/* "Attached", in the languages of the interface: a message that says so and has no file is held back. */
const ATTACHMENT = new RegExp([
    '(?<!\\p{L})(?:attach(?:ed|ment)|enclosed',
    'pi[èe]ces?\\s+jointes?|ci-joint|en\\s+pj(?!\\p{L})',
    'anhang|angeh[äa]ngt|anbei|beigef[üu]gt',
    'adjunt[oa]s?|allegat[oaie]|anex[oa]s?|anexad[oa]',
    'bijlage|bijgevoegd|za[łl][ąa]cz|вкладен|прикріпл',
    'bifoga|bilaga|vedh[æa]ft|vedlagt|vedlegg|liite(?!\\p{L})|liitteen|liitetty',
    'p[řr][íi]lo[hz]|p[řr]ilo[žz]en|ekte(?!\\p{L})|ek\\s+dosya',
    'вложени|прикрепл|ata[șşs]a(?:t|m|ment)|anex[aă]t?|csatol|mell[ée]kel',
    'συνημμ[εέ]ν|επισυν[αά]π|lampir|terlampir|[đd][íi]nh\\s+k[èe]m)',
    '添付|附件|附上|첨부|مرفق|أرفق|ارفق|מצורפ|מצורף|צירפתי|پیوست',
].join('|'), 'iu');

/*
 * The compose form. It saves the draft while the user writes, and when it
 * is closed or left. A sent message waits a few seconds in the outbox (kept
 * across page changes) so that sending can be undone.
 */
export default class extends Controller {
    static targets = ['from', 'draftUid', 'status', 'sendButton', 'countdown', 'ccRow', 'bccRow', 'variantField', 'focus', 'formatting', 'title', 'subject'];
    static values = { autosaveUrl: String, undoSeconds: Number, variant: String, signatures: Object, me: String };

    connect() {
        this.previousFrom = this.hasFromTarget ? this.fromTarget.value : '';
        this.abort = new AbortController();
        const { signal } = this.abort;
        window.addEventListener('pagehide', () => this.flush(true), { signal });
        window.addEventListener('beforeunload', (event) => { if (this.element.dataset.pending && !this.fits()) event.preventDefault(); }, { signal });
        // Another message opens here: this one makes room, it is not closed.
        document.addEventListener('turbo:before-frame-render', (event) => {
            if (event.target.id === 'compose-dock' && event.target.contains(this.element) && this.element.dataset.touched) this.aside();
        }, { signal });
        window.addEventListener('online', () => { if (this.element.dataset.failed) this.retry(); }, { signal });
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
        // Sending was asked for: it does not wait for the end of the countdown.
        if (leaving && this.element.dataset.pending && !this.element.dataset.done && this.fits()) {
            const data = this.payload();
            data.set('action', 'send');
            data.set('leaving', '1');
            if (navigator.sendBeacon(this.element.getAttribute('action'), data)) {
                this.element.dataset.done = '1';
                return;
            }
        }
        const waiting = leaving && this.element.dataset.pending;
        if (this.element.dataset.done || (!waiting && (!this.element.dataset.dirty || this.element.dataset.pending))) return;
        delete this.element.dataset.dirty;
        navigator.sendBeacon(this.autosaveUrlValue, this.payload());
    }

    /* Small enough to leave with the page. */
    fits() {
        if (this.element.querySelector('input[type=file]')?.files.length) return false;
        let size = 0;
        for (const value of this.payload().values()) size += typeof value === 'string' ? value.length : 1e9;
        return size < 50_000;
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

    async send(event) {
        event.preventDefault();
        const tooLarge = this.element.querySelector('.compose__too-large:not([hidden])');
        if (tooLarge) {
            tooLarge.scrollIntoView({ block: 'nearest' });
            return;
        }
        this.dispatch('commit', { prefix: 'compose' });
        if (!await this.sure()) return;
        clearTimeout(this.saveTimer);
        delete this.element.dataset.failed;
        const outbox = document.getElementById('outbox');
        if (this.undoSecondsValue <= 0 || this.variantValue === 'page' || !outbox) {
            this.element.requestSubmit(this.sendButtonTarget);
            return;
        }
        this.element.dataset.pending = '1';
        this.move(outbox, true);
    }

    /* Writing from another address brings its signature, and takes the other one away. */
    sender() {
        if (!this.hasFromTarget) return;
        const before = this.signaturesValue[this.previousFrom] ?? '';
        const after = this.signaturesValue[this.fromTarget.value] ?? '';
        this.previousFrom = this.fromTarget.value;
        if (before !== after) {
            this.element.querySelector('[data-controller~="editor"]')?.dispatchEvent(new CustomEvent('mailbox:signature', { detail: { before, after } }));
        }
    }

    /*
     * Many people of several places in To and Cc: each one would get all the
     * others' addresses. Offered: Bcc for them, and one's own address in To.
     */
    async private() {
        const field = (name) => this.element.querySelector(`input[type=hidden][name="${name}"]`);
        const addresses = (name) => (field(name)?.value.match(/[^\s<>,;"]+@[^\s<>,;"]+/g) ?? []);
        const visible = [...addresses('to'), ...addresses('cc')];
        const places = new Set(visible.map((a) => a.split('@').pop().toLowerCase()));
        if (visible.length <= 10 || places.size < 2) return true;
        const choice = await chooseDialog(t('Everyone will see the {n} addresses of To and Cc. Put them in Bcc instead?', { n: visible.length }), [
            { value: 'send', label: t('Send as it is') },
            { value: 'bcc', label: t('Put them in Bcc'), primary: true },
        ]);
        if (choice !== 'bcc') return choice === 'send';
        const own = this.hasFromTarget && this.fromTarget.value ? this.fromTarget.value : this.meValue;
        const set = (name, value) => field(name)?.closest('[data-controller~="recipients"]')?.dispatchEvent(new CustomEvent('recipients:set', { detail: value }));
        set('bcc', [field('bcc')?.value, field('to')?.value, field('cc')?.value].filter(Boolean).join(', '));
        set('cc', '');
        set('to', own);
        this.bccRowTarget.hidden = false;
        return true;
    }

    /* What people forget. */
    async sure() {
        const button = this.sendButtonTarget;
        const text = (this.element.querySelector('.editor__text')?.innerText ?? '').replace(/^--\s[\s\S]*$/m, '');
        const files = this.element.querySelector('input[type=file]')?.files.length || this.element.querySelector('[name="keep[]"]:checked');
        if (!files && ATTACHMENT.test(text) && !await confirmDialog(t('Your message speaks of an attachment, but has none. Send it?'), null, button)) return false;
        if (!await this.private()) return false;
        const suspect = this.element.querySelector('.recipient.is-suspect');
        if (suspect && !await confirmDialog(t('{address} looks like a typo. Send anyway?', { address: suspect.title }), null, button)) return false;
        return this.subjectTarget.value.trim() !== '' || confirmDialog(t('Send without a subject?'), null, button);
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
        this.element.dataset.failed = '1';
        this.statusTarget.classList.add('is-error');
        this.statusTarget.textContent = t('Not sent: your message is still here.');
    }

    /* The network is back: the countdown starts again, and can be stopped. */
    retry() {
        delete this.element.dataset.failed;
        this.statusTarget.classList.remove('is-error');
        this.statusTarget.textContent = '';
        const outbox = document.getElementById('outbox');
        if (!outbox || this.undoSecondsValue <= 0) return this.sendNow();
        this.element.dataset.pending = '1';
        this.move(outbox, true);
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
        const dock = document.getElementById('compose-dock');
        if (!dock.contains(this.element)) {
            const other = dock.querySelector('form.compose');
            if (other) {
                other.classList.add('is-minimized');
                other.dataset.moved = '1';
                document.getElementById('compose-others').append(other);
            }
            this.element.classList.remove('is-minimized');
            this.move(dock, false);
            return;
        }
        this.element.classList.remove('is-minimized');
    }

    aside() {
        this.element.classList.add('is-minimized');
        this.element.classList.remove('is-maximized');
        this.move(document.getElementById('compose-others'), true);
    }

    retitle() {
        this.titleTarget.textContent = this.subjectTarget.value.trim() || this.titleTarget.dataset.heading;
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
