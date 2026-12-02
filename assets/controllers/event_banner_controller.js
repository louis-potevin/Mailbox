import { Controller } from '@hotwired/stimulus';

/* Closes the banner of a special event, for this event only: a cookie tells
   the server not to show it again (no flash on the next page). */
export default class extends Controller {
    static values = { key: String };

    close() {
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `mb_event_closed=${encodeURIComponent(this.keyValue)}; Path=/; Max-Age=${60 * 60 * 24 * 120}; SameSite=Lax${secure}`;
        this.element.remove();
    }
}
