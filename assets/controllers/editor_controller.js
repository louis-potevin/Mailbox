import { Controller } from '@hotwired/stimulus';

/*
 * A small rich text editor (bold, italic, lists, quotes, links). The HTML is
 * copied to a hidden field; the server cleans it before sending.
 */
export default class extends Controller {
    static targets = ['area', 'output'];

    connect() {
        this.sync();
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
        const url = window.prompt('Link address (https://…)');
        if (!url) return;
        if (!/^(https?:\/\/|mailto:)/i.test(url.trim())) {
            window.alert('Links must start with https://, http:// or mailto:');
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
