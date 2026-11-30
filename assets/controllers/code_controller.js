import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

/* A button to copy each example. */
export default class extends Controller {
    connect() {
        this.element.querySelectorAll('pre').forEach((pre) => {
            if (pre.parentElement.classList.contains('code-box')) return;
            const box = document.createElement('div');
            box.className = 'code-box';
            pre.replaceWith(box);
            const button = Object.assign(document.createElement('button'), { type: 'button', className: 'button button--small code-box__copy', textContent: t('Copy') });
            button.addEventListener('click', async () => {
                await navigator.clipboard.writeText(pre.innerText.replace(/\n$/, ''));
                button.textContent = t('Copied');
                setTimeout(() => { button.textContent = t('Copy'); }, 2000);
            });
            box.append(pre, button);
        });
    }
}
