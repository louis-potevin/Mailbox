import { Controller } from '@hotwired/stimulus';

/*
 * The sections of a page: goes to the one clicked, shows the one being read.
 * Not left to Turbo: it renders the page again (the scroll of the application
 * is lost) and does not find titles with accents.
 */
export default class extends Controller {
    connect() {
        this.links = new Map([...this.element.querySelectorAll('a[href^="#"]')].map((a) => [decodeURIComponent(a.hash.slice(1)), a]));
        this.page = this.element.parentElement;
        this.abort = new AbortController();
        // Links of the list, and those of the text to its own sections.
        this.page.addEventListener('click', (event) => this.follow(event), { capture: true, signal: this.abort.signal });
        this.observer = new IntersectionObserver((entries) => {
            const seen = entries.filter((e) => e.isIntersecting).map((e) => e.target.id).find((id) => this.links.has(id));
            if (seen && Date.now() > (this.until ?? 0)) this.mark(seen);
        }, { rootMargin: '-60px 0px -70% 0px' });
        this.links.forEach((_, id) => { const heading = document.getElementById(id); if (heading) this.observer.observe(heading); });
        const menu = document.querySelector('.docs__list');
        const current = menu?.querySelector('[aria-current="page"]');
        if (current) menu.scrollTop = current.offsetTop - menu.offsetTop - menu.clientHeight / 3;
        // Opened at a section: from a search, or a shared link.
        if (location.hash.length > 1) this.frame = requestAnimationFrame(() => { this.frame = requestAnimationFrame(() => this.go(this.decode(location.hash))); });
    }

    disconnect() {
        cancelAnimationFrame(this.frame);
        this.abort.abort();
        this.observer.disconnect();
    }

    follow(event) {
        const link = event.target.closest?.('a[href*="#"]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search) return;
        if (!this.go(this.decode(url.hash))) return;
        event.preventDefault();
        event.stopPropagation();
        history.replaceState(history.state, '', url.hash);
    }

    go(id) {
        const heading = id && document.getElementById(id);
        if (!heading) return false;
        heading.scrollIntoView({ block: 'start' });
        // For the keyboard: reading goes on from there.
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
        this.until = Date.now() + 600;
        this.mark(id);
        return true;
    }

    mark(id) {
        const link = this.links.get(id);
        if (!link) return;
        this.links.forEach((a) => a.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'true');
        const box = this.element.getBoundingClientRect();
        const at = link.getBoundingClientRect();
        if (at.top < box.top || at.bottom > box.bottom) this.element.scrollTop += at.top - box.top - box.height / 3;
    }

    decode(hash) {
        try {
            return decodeURIComponent(hash.slice(1));
        } catch {
            return hash.slice(1);
        }
    }
}
