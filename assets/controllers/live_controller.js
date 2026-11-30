import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * Looks for new messages every minute while the page is visible: counters,
 * the tab's title, a line above the list, and a notification if wanted.
 */
const EVERY = 60_000;

export default class extends Controller {
    static targets = ['bar'];
    static values = { url: String, inbox: String, notify: Boolean };

    connect() {
        this.title = document.title;
        this.arrived = 0;
        this.abort = new AbortController();
        document.addEventListener('visibilitychange', () => { if (!document.hidden) this.check(); }, { signal: this.abort.signal });
        this.timer = setInterval(() => { if (!document.hidden || this.notifyValue) this.check(); }, EVERY);
        this.check();
    }

    disconnect() {
        this.abort.abort();
        clearInterval(this.timer);
    }

    async check() {
        const since = Number(sessionStorage.getItem(`mailbox.last${this.urlValue}`) ?? 0);
        try {
            const response = await fetch(`${this.urlValue}?since=${since}`, { headers: { Accept: 'application/json' }, signal: this.abort.signal });
            if (!response.ok || response.redirected) return;
            const { counts, unseen, last, new: fresh } = await response.json();
            sessionStorage.setItem(`mailbox.last${this.urlValue}`, last);
            for (const [id, count] of Object.entries(counts)) {
                const element = document.getElementById(id);
                if (element) element.textContent = count || '';
            }
            document.title = unseen ? `(${unseen}) ${this.title}` : this.title;
            if (fresh.length) this.announce(fresh);
        } catch { /* Offline: the next check will tell. */ }
    }

    announce(fresh) {
        this.arrived += fresh.length;
        if (this.hasBarTarget && location.pathname === this.inboxValue) {
            this.barTarget.hidden = false;
            this.barTarget.firstElementChild.textContent = this.arrived === 1 ? t('1 new message') : t('{n} new messages', { n: this.arrived });
        }
        if (!this.notifyValue || !document.hidden || Notification.permission !== 'granted') return;
        const [first] = fresh;
        const notification = new Notification(fresh.length === 1 ? first.from : t('{n} new messages', { n: fresh.length }), { body: fresh.length === 1 ? first.subject : fresh.map((m) => m.from).join(', '), tag: 'mailbox' });
        notification.addEventListener('click', () => { window.focus(); window.Turbo.visit(this.inboxValue); notification.close(); });
    }
}
