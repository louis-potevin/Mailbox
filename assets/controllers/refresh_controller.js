import { Controller } from '@hotwired/stimulus';

/* A frame that shows something in progress: loads itself again and again. */
export default class extends Controller {
    static values = { url: String, every: Number };

    connect() {
        this.timer = setTimeout(() => this.load(), this.everyValue);
    }

    disconnect() {
        clearTimeout(this.timer);
    }

    async load() {
        if (document.hidden) return this.connect();
        try {
            const response = await fetch(this.urlValue, { headers: { Accept: 'text/html' } });
            if (!response.ok || response.redirected) return;
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const frame = page.getElementById(this.element.id);
            if (frame) this.element.replaceWith(frame);
        } catch {
            this.connect();
        }
    }
}
