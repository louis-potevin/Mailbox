import { Controller } from '@hotwired/stimulus';

/*
 * On a touch screen, a line pushed aside does what its buttons do: to the
 * left, archive (or Trash where there is no archive); to the right, read or
 * unread. Below a third of the width, it comes back and nothing happens.
 */
const START = 12;

export default class extends Controller {
    connect() {
        this.abort = new AbortController();
        const signal = this.abort.signal;
        this.element.addEventListener('pointerdown', (event) => this.down(event), { signal });
        this.element.addEventListener('pointermove', (event) => this.move(event), { signal });
        for (const type of ['pointerup', 'pointercancel']) this.element.addEventListener(type, (event) => this.up(event), { signal });
        // A swipe is not a tap: the link under the finger must not open.
        this.element.addEventListener('click', (event) => { if (this.swiped) { event.preventDefault(); event.stopPropagation(); this.swiped = false; } }, { capture: true, signal });
    }

    disconnect() {
        this.abort.abort();
    }

    down(event) {
        this.swiped = false;
        const row = event.pointerType === 'touch' && event.target.closest('.row');
        if (!row || event.target.closest('button, input:not([type=checkbox])')) return;
        this.drag = { row, x: event.clientX, y: event.clientY, dx: 0, sideways: null };
    }

    move(event) {
        const drag = this.drag;
        if (!drag) return;
        const dx = event.clientX - drag.x;
        const dy = event.clientY - drag.y;
        if (drag.sideways === null && Math.hypot(dx, dy) > START) drag.sideways = Math.abs(dx) > Math.abs(dy) * 1.5;
        if (!drag.sideways) return;
        const action = this.button(drag.row, dx < 0 ? 'left' : 'right');
        drag.dx = action ? dx : dx / 4;
        drag.row.style.transition = 'none';
        drag.row.style.translate = `${drag.dx}px 0`;
        drag.row.dataset.swipe = dx < 0 ? 'left' : 'right';
        drag.row.classList.toggle('is-swipe-ready', Math.abs(drag.dx) > drag.row.offsetWidth / 3);
    }

    up() {
        const drag = this.drag;
        this.drag = null;
        if (!drag?.sideways) return;
        this.swiped = true;
        const { row, dx } = drag;
        const button = Math.abs(dx) > row.offsetWidth / 3 ? this.button(row, dx < 0 ? 'left' : 'right') : null;
        row.classList.remove('is-swipe-ready');
        row.style.transition = '';
        if (button) {
            row.style.translate = `${Math.sign(dx) * row.offsetWidth}px 0`;
            button.form?.requestSubmit(button);
        } else {
            row.style.translate = '';
            row.addEventListener('transitionend', () => delete row.dataset.swipe, { once: true });
        }
    }

    button(row, side) {
        const actions = side === 'left' ? [':archive', ':trash'] : [':read', ':unread'];
        for (const action of actions) {
            const button = row.querySelector(`.row__actions [name=single][value$="${action}"]`);
            if (button) return button;
        }
        return null;
    }
}
