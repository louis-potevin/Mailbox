import { Controller } from '@hotwired/stimulus';

/* A notification opened in a new tab: the server marked it read; show it here too. */
export default class extends Controller {
    opened() {
        const item = this.element.closest('.notification');
        if (!item?.classList.contains('is-unread')) return;
        item.classList.remove('is-unread');
        item.querySelector('.notification__read')?.remove();
        document.querySelectorAll('.bell__count').forEach((count) => {
            const left = (parseInt(count.textContent, 10) || 1) - 1;
            if (left > 0 && count.textContent !== '9+') count.textContent = String(left);
            else if (left <= 0) count.remove();
        });
    }
}
