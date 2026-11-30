import { Controller } from '@hotwired/stimulus';

/* Asks the browser's permission when notifications are turned on. */
export default class extends Controller {
    async ask({ target }) {
        if (!target.checked || !('Notification' in window)) return;
        if (await Notification.requestPermission() !== 'granted') target.checked = false;
    }
}
