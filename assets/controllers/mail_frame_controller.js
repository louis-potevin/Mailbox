import { Controller } from '@hotwired/stimulus';

/*
 * Sizes the message iframe to its content, so the reading pane scrolls as
 * one page. The frame runs no script (sandbox); the page measures it.
 */
export default class extends Controller {
    fit() {
        const doc = this.element.contentDocument;
        if (!doc || !doc.documentElement) return;
        const resize = () => {
            this.element.style.height = `${Math.max(120, doc.documentElement.scrollHeight)}px`;
        };
        resize();
        doc.querySelectorAll('img').forEach((img) => img.addEventListener('load', resize));
        this.observer?.disconnect();
        this.observer = new ResizeObserver(resize);
        this.observer.observe(doc.body);
    }

    disconnect() {
        this.observer?.disconnect();
    }
}
