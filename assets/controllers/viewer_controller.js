import { Controller } from '@hotwired/stimulus';

/*
 * Attachments open over the page instead of in a new tab: pictures as they
 * are, text in the page's own type, PDFs drawn page by page by PDF.js, a
 * forwarded message in a sandboxed frame given the colours of the theme.
 * A click with Ctrl, Cmd or the middle button still opens a tab.
 */
export default class extends Controller {
    static targets = ['title', 'status', 'download', 'tab', 'body'];
    static values = { page: String, failed: String };

    connect() {
        this.onClick = (event) => {
            const link = event.target.closest?.('a[data-viewer]');
            if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            this.open(link);
        };
        document.addEventListener('click', this.onClick);
    }

    disconnect() {
        document.removeEventListener('click', this.onClick);
    }

    open(link) {
        this.reset();
        this.links = [...document.querySelectorAll('a.attachment__name[data-viewer]')];
        this.current = link.closest('.pictures') ? this.links.find((l) => l.dataset.viewerDownload === link.dataset.viewerDownload) ?? link : link;
        this.titleTarget.textContent = link.dataset.viewerName;
        this.downloadTarget.href = link.dataset.viewerDownload;
        this.tabTarget.href = link.href;
        const kind = link.dataset.viewer;
        this.element.dataset.kind = kind;
        if (!this.element.open) this.element.showModal();
        this.bodyTarget.focus();
        ({ image: this.image, text: this.text, pdf: this.pdf, message: this.message })[kind]?.call(this, link.href);
    }

    image(url) {
        const img = document.createElement('img');
        img.src = url;
        img.alt = this.titleTarget.textContent;
        img.className = 'viewer__image';
        img.addEventListener('error', () => this.fail());
        this.bodyTarget.append(img);
    }

    async text(url) {
        try {
            const response = await fetch(url, { signal: this.abort.signal });
            if (!response.ok) throw new Error(String(response.status));
            const pre = document.createElement('pre');
            pre.className = 'viewer__text';
            pre.dir = 'auto';
            pre.textContent = await response.text();
            this.bodyTarget.append(pre);
        } catch (error) {
            if (error.name !== 'AbortError') this.fail();
        }
    }

    message(url) {
        const frame = document.createElement('iframe');
        frame.className = 'viewer__frame';
        frame.title = this.titleTarget.textContent;
        frame.setAttribute('sandbox', 'allow-popups allow-popups-to-escape-sandbox');
        frame.setAttribute('referrerpolicy', 'no-referrer');
        const colours = new URLSearchParams(this.colours());
        frame.src = `${url}&${colours}`;
        this.bodyTarget.append(frame);
    }

    async pdf(url) {
        const abort = this.abort;
        try {
            const pdfjs = await import('pdfjs-dist/build/pdf.min.mjs');
            pdfjs.GlobalWorkerOptions.workerSrc = import.meta.resolve('pdfjs-dist/build/pdf.worker.min.mjs');
            const task = pdfjs.getDocument({ url, isEvalSupported: false, useWasm: false, enableXfa: false });
            this.task = task;
            const doc = await task.promise;
            if (abort.signal.aborted) return;
            const pages = document.createElement('div');
            pages.className = 'viewer__pages';
            this.bodyTarget.append(pages);
            // Pages are drawn when they come near the screen, not all at once.
            const first = await doc.getPage(1);
            const base = first.getViewport({ scale: 1 });
            const observer = new IntersectionObserver((entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting && !entry.target.dataset.drawn) {
                        entry.target.dataset.drawn = '1';
                        this.draw(doc, Number(entry.target.dataset.page), entry.target);
                    }
                }
                this.showPage(entries, doc.numPages);
            }, { root: this.bodyTarget, rootMargin: '600px 0px' });
            this.observer = observer;
            for (let n = 1; n <= doc.numPages; n++) {
                const page = document.createElement('div');
                page.className = 'viewer__page';
                page.dataset.page = String(n);
                page.style.aspectRatio = `${base.width} / ${base.height}`;
                pages.append(page);
                observer.observe(page);
            }
            this.statusTarget.textContent = this.pageValue.replace('%page%', '1').replace('%pages%', String(doc.numPages));
        } catch (error) {
            if (!abort.signal.aborted) this.fail();
        }
    }

    async draw(doc, number, holder) {
        const page = await doc.getPage(number);
        const unscaled = page.getViewport({ scale: 1 });
        const scale = (holder.clientWidth || this.bodyTarget.clientWidth) / unscaled.width;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const viewport = page.getViewport({ scale: scale * ratio });
        const canvas = document.createElement('canvas');
        canvas.width = Math.floor(viewport.width);
        canvas.height = Math.floor(viewport.height);
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', this.pageValue.replace('%page%', String(number)).replace('%pages%', String(doc.numPages)));
        holder.style.aspectRatio = `${unscaled.width} / ${unscaled.height}`;
        holder.append(canvas);
        await page.render({ canvas, canvasContext: canvas.getContext('2d'), viewport }).promise;
    }

    showPage(entries, pages) {
        const visible = entries.filter((e) => e.isIntersecting && e.intersectionRatio > 0).map((e) => Number(e.target.dataset.page));
        if (visible.length) this.statusTarget.textContent = this.pageValue.replace('%page%', String(Math.min(...visible))).replace('%pages%', String(pages));
    }

    /** The theme's colours, for the frame of a forwarded message. */
    colours() {
        const style = getComputedStyle(this.element);
        const hex = (value) => {
            const ctx = document.createElement('canvas').getContext('2d');
            ctx.fillStyle = '#000000';
            ctx.fillStyle = value;
            return /^#[0-9a-f]{6}$/i.test(ctx.fillStyle) ? ctx.fillStyle.slice(1) : null;
        };
        const out = {};
        for (const [key, value] of [['bg', style.backgroundColor], ['fg', style.color], ['line', style.getPropertyValue('--mb-border')], ['muted', style.getPropertyValue('--mb-text-muted')], ['link', style.getPropertyValue('--mb-accent')]]) {
            const colour = value && hex(value.trim());
            if (colour) out[key] = colour;
        }
        return out;
    }

    key(event) {
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
        if (this.element.dataset.kind === 'pdf' || this.element.dataset.kind === 'text') return;
        const index = this.links.indexOf(this.current);
        const step = (event.key === 'ArrowRight') === (document.dir !== 'rtl') ? 1 : -1;
        const next = this.links[index + step];
        if (index >= 0 && next) {
            event.preventDefault();
            this.open(next);
        }
    }

    fail() {
        this.bodyTarget.replaceChildren();
        const p = document.createElement('p');
        p.className = 'viewer__failed';
        p.textContent = this.failedValue;
        this.bodyTarget.append(p);
    }

    close() {
        this.element.close();
    }

    reset() {
        this.abort?.abort();
        this.abort = new AbortController();
        this.observer?.disconnect();
        this.task?.destroy();
        this.task = null;
        this.bodyTarget.replaceChildren();
        this.statusTarget.textContent = '';
    }
}
