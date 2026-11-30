import { Controller } from '@hotwired/stimulus';

/* Shows which section is being read, and keeps it in sight in the list. */
export default class extends Controller {
    connect() {
        this.links = new Map([...this.element.querySelectorAll('a[href^="#"]')].map((a) => [a.hash.slice(1), a]));
        this.observer = new IntersectionObserver((entries) => {
            const seen = entries.filter((e) => e.isIntersecting).map((e) => e.target.id).find((id) => this.links.has(id));
            if (!seen) return;
            this.links.forEach((a) => a.removeAttribute('aria-current'));
            const link = this.links.get(seen);
            link.setAttribute('aria-current', 'true');
            const box = this.element.getBoundingClientRect();
            const at = link.getBoundingClientRect();
            if (at.top < box.top || at.bottom > box.bottom) this.element.scrollTop += at.top - box.top - box.height / 3;
        }, { rootMargin: '-60px 0px -70% 0px' });
        this.links.forEach((_, id) => { const heading = document.getElementById(id); if (heading) this.observer.observe(heading); });
        const menu = document.querySelector('.docs__list');
        const current = menu?.querySelector('[aria-current="page"]');
        if (current) menu.scrollTop = current.offsetTop - menu.offsetTop - menu.clientHeight / 3;
    }

    disconnect() {
        this.observer.disconnect();
    }
}
