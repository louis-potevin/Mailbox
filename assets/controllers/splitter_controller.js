import { Controller } from '@hotwired/stimulus';

/* Width of the message list: drag, or arrow keys. Kept in this browser. */
const KEY = 'mailbox.list-width';

export default class extends Controller {
    connect() {
        this.set(Number(localStorage.getItem(KEY)) || 0, false);
        this.element.addEventListener('pointerdown', (event) => this.drag(event));
        this.element.addEventListener('dblclick', () => this.reset());
        this.element.addEventListener('keydown', (event) => {
            const step = { ArrowLeft: -24, ArrowRight: 24 }[event.key];
            if (step) this.set(this.width() + step);
        });
    }

    width() {
        return this.element.previousElementSibling.offsetWidth;
    }

    drag(event) {
        event.preventDefault();
        this.element.setPointerCapture(event.pointerId);
        const left = this.element.previousElementSibling.getBoundingClientRect().left;
        const move = (e) => this.set(e.clientX - left, false);
        this.element.addEventListener('pointermove', move);
        this.element.addEventListener('pointerup', () => {
            this.element.removeEventListener('pointermove', move);
            localStorage.setItem(KEY, this.width());
        }, { once: true });
    }

    set(width, save = true) {
        if (!width) return;
        const clamped = Math.round(Math.max(280, Math.min(width, window.innerWidth * 0.55)));
        document.documentElement.style.setProperty('--mb-list-width', `${clamped}px`);
        this.element.ariaValueNow = clamped;
        if (save) localStorage.setItem(KEY, clamped);
    }

    reset() {
        localStorage.removeItem(KEY);
        document.documentElement.style.removeProperty('--mb-list-width');
    }
}
