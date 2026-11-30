import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * A small rich text editor (bold, italic, lists, quotes, links). The HTML is
 * copied to a hidden field; the server cleans it before sending.
 */
export default class extends Controller {
    static targets = ['area', 'output', 'more'];

    connect() {
        this.sync();
        // The quoted message is folded until asked for.
        const quote = this.areaTarget.querySelector('[data-quote]');
        if (quote && !this.element.dataset.unfolded) {
            quote.classList.add('is-folded');
            this.moreTarget.hidden = false;
        }
        if (this.element.dataset.placed) return;
        this.element.dataset.placed = '1';
        const range = document.createRange();
        range.setStart(this.areaTarget, 0);
        range.collapse(true);
        this.caret = range;
        this.areaTarget.addEventListener('focus', () => {
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(this.caret);
        }, { once: true });
    }

    unfold() {
        this.element.dataset.unfolded = '1';
        this.areaTarget.querySelector('[data-quote]')?.classList.remove('is-folded');
        this.moreTarget.hidden = true;
    }

    exec({ params: { command } }) {
        this.areaTarget.focus();
        document.execCommand(command, false, null);
        this.sync();
    }

    quote() {
        this.areaTarget.focus();
        document.execCommand('formatBlock', false, 'blockquote');
        this.sync();
    }

    link() {
        const url = window.prompt(t('Link address (https://…)'));
        if (!url) return;
        if (!/^(https?:\/\/|mailto:)/i.test(url.trim())) {
            window.alert(t('Links must start with https://, http:// or mailto:'));
            return;
        }
        this.areaTarget.focus();
        document.execCommand('createLink', false, url.trim());
        this.sync();
    }

    key(event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            this.link();
        }
    }

    /* Pasted content arrives as plain text: no foreign styles or scripts. */
    paste(event) {
        const text = event.clipboardData?.getData('text/plain');
        if (text === undefined) return;
        event.preventDefault();
        document.execCommand('insertText', false, text);
    }

    sync() {
        this.outputTarget.value = this.areaTarget.innerHTML;
    }
}
