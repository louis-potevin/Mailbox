import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/*
 * Theme editor: every change is shown in the preview at once, and the
 * readability of the main colour pairs is checked (WCAG contrast).
 */
const FONTS = {
    plex: '"IBM Plex Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    system: 'system-ui, -apple-system, "Segoe UI", Roboto, Ubuntu, Cantarell, sans-serif',
    humanist: '"Seravek", "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif',
    geometric: 'Avenir, Montserrat, Corbel, "URW Gothic", source-sans-pro, sans-serif',
    serif: 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif',
    mono: 'ui-monospace, "Cascadia Code", "Source Code Pro", Menlo, Consolas, "DejaVu Sans Mono", monospace',
};
const SHADOWS = {
    none: 'none',
    soft: '0 1px 2px rgb(0 0 0 / 6%), 0 2px 8px rgb(0 0 0 / 6%)',
    strong: '0 2px 4px rgb(0 0 0 / 10%), 0 8px 24px rgb(0 0 0 / 14%)',
};
const PAIRS = [
    ['text', 'surface', 'Text on the message list', 4.5],
    ['text-muted', 'surface', 'Dates and previews', 3],
    ['accent-text', 'accent', 'Text on buttons', 4.5],
    ['text', 'sidebar', 'Folder names', 4.5],
    ['accent', 'surface', 'Links', 3],
];

export default class extends Controller {
    static targets = ['token', 'picker', 'preview', 'size', 'sizeOut', 'radius', 'radiusOut', 'contrast'];

    connect() {
        this.probe = document.createElement('span');
        this.probe.hidden = true;
        this.element.append(this.probe);
        this.update();
    }

    update(event) {
        const source = event?.target;
        if (source?.type === 'color') {
            this.field(source.dataset.for).value = source.value;
        } else if (source?.dataset?.token) {
            const picker = this.pickerTargets.find((p) => p.dataset.for === source.id);
            if (picker && /^#[0-9a-f]{6}$/i.test(source.value.trim())) picker.value = source.value.trim();
        }
        if (this.hasSizeTarget) {
            this.field('token_font_size').value = `${this.sizeTarget.value}px`;
            this.sizeOutTarget.textContent = `${this.sizeTarget.value}px`;
            this.field('token_radius').value = `${this.radiusTarget.value}px`;
            this.radiusOutTarget.textContent = `${this.radiusTarget.value}px`;
        }
        const values = {};
        this.tokenTargets.forEach((input) => {
            values[input.dataset.token] = input.value.trim();
            let css = input.value.trim();
            if (input.dataset.token === 'font') css = FONTS[css] ?? FONTS.system;
            if (input.dataset.token === 'shadow') css = SHADOWS[css] ?? SHADOWS.soft;
            this.previewTarget.style.setProperty(`--mb-${input.dataset.token}`, css);
        });
        this.checkContrast(values);
    }

    field(id) {
        return this.element.querySelector(`#${CSS.escape(id)}`);
    }

    checkContrast(values) {
        const problems = [];
        for (const [fg, bg, label, minimum] of PAIRS) {
            const ratio = this.ratio(values[fg], values[bg]);
            if (ratio !== null && ratio < minimum) problems.push(`${t(label)}: ${ratio.toFixed(1)}:1 (< ${minimum}:1)`);
        }
        this.contrastTarget.textContent = problems.length ? t('Hard to read: {list}', { list: problems.join(' · ') }) : t('All main colour pairs are readable.');
        this.contrastTarget.classList.toggle('is-bad', problems.length > 0);
    }

    ratio(a, b) {
        const la = this.luminance(a);
        const lb = this.luminance(b);
        if (la === null || lb === null) return null;
        return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
    }

    luminance(color) {
        this.probe.style.color = '';
        this.probe.style.color = color;
        if (!this.probe.style.color) return null;
        this.probe.hidden = false;
        const rgb = getComputedStyle(this.probe).color.match(/[\d.]+/g)?.slice(0, 3).map(Number);
        this.probe.hidden = true;
        if (!rgb) return null;
        const [r, g, b] = rgb.map((v) => {
            const c = v / 255;
            return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
        });
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    }
}
