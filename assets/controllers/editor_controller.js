import { Controller } from '@hotwired/stimulus';
import { Editor } from '@tiptap/core';
import { StarterKit } from '@tiptap/starter-kit';
import { Placeholder } from '@tiptap/extension-placeholder';
import { Image } from '@tiptap/extension-image';
import { t } from '../i18n.js';
import { promptUrl } from '../dialog.js';
import { nonce } from '../csp.js';

/* stimulusFetch: 'lazy' */
/*
 * Rich text editor (Tiptap). Only what its schema knows can be written or
 * pasted; the server cleans the result again. Pasted or dropped pictures
 * are placed in the text. The quoted message stays outside the editor, so
 * its formatting is kept as it was.
 */
const MAX_IMAGE = 5 * 1024 * 1024;

export default class extends Controller {
    static targets = ['area', 'output', 'button', 'quote', 'more', 'quoteField'];
    static values = { placeholder: String };

    connect() {
        this.editor = new Editor({
            element: this.areaTarget,
            content: this.outputTarget.value,
            injectNonce: nonce,
            autofocus: this.areaTarget.hasAttribute('data-focus') && !this.element.closest('form').dataset.moved ? (this.areaTarget.dataset.focus || 'start') : false,
            extensions: [
                StarterKit.configure({ heading: false, codeBlock: false, horizontalRule: false, link: { openOnClick: false, protocols: ['http', 'https', 'mailto'] } }),
                Placeholder.configure({ placeholder: this.placeholderValue }),
                Image.configure({ allowBase64: true }),
            ],
            editorProps: {
                attributes: { class: 'editor__text', dir: 'auto', role: 'textbox', 'aria-multiline': 'true', 'aria-label': this.placeholderValue },
                handlePaste: (view, event) => this.images(event.clipboardData),
                handleDrop: (view, event, slice, moved) => !moved && this.images(event.dataTransfer),
                handleKeyDown: (view, event) => {
                    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                        event.preventDefault();
                        this.link();
                        return true;
                    }
                    return false;
                },
            },
            onUpdate: () => {
                this.outputTarget.value = this.editor.getHTML();
                this.outputTarget.dispatchEvent(new Event('input', { bubbles: true }));
            },
            onTransaction: () => this.state(),
        });
        this.element.addEventListener('mailbox:signature', (event) => this.signature(event.detail));
    }

    /**
     * Puts another signature in place of the one there: from its "-- " line
     * to the end. None there and one was there before: the writer took it
     * away, and it stays away.
     */
    signature({ before, after }) {
        const html = this.editor.getHTML();
        const at = html.lastIndexOf('<p>-- <br>');
        const block = after.replace(/^<div class="signature">/, '<p>').replace(/<\/div>$/, '</p>');
        if (at < 0 && (before || !after)) return;
        this.editor.commands.setContent((at < 0 ? html : html.slice(0, at)) + block, { emitUpdate: true });
    }

    disconnect() {
        this.outputTarget.value = this.editor.getHTML();
        this.editor.destroy();
    }

    /** Adds HTML where the cursor is (a template). */
    insert(html) {
        this.editor.chain().focus().insertContent(html).run();
        this.outputTarget.value = this.editor.getHTML();
        this.element.dispatchEvent(new Event('input', { bubbles: true }));
    }

    run({ params: { command } }) {
        this.editor.chain().focus()[command]().run();
    }

    clear() {
        this.editor.chain().focus().unsetAllMarks().clearNodes().run();
    }

    async link() {
        if (this.editor.isActive('link')) {
            this.editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }
        const url = await promptUrl(t('Link address'));
        if (!url) return;
        const chain = this.editor.chain().focus();
        if (this.editor.state.selection.empty) chain.insertContent({ type: 'text', text: url, marks: [{ type: 'link', attrs: { href: url } }] }).run();
        else chain.setLink({ href: url }).run();
    }

    images(transfer) {
        const files = [...(transfer?.files ?? [])].filter((file) => /^image\/(png|jpeg|gif|webp)$/.test(file.type) && file.size <= MAX_IMAGE);
        // Other files are attachments.
        if (files.length === 0 || files.length !== transfer.files.length) return false;
        files.forEach(async (file) => {
            const reader = new FileReader();
            reader.addEventListener('load', () => this.editor.chain().focus().setImage({ src: reader.result, alt: file.name }).run(), { once: true });
            reader.readAsDataURL(file);
        });
        return true;
    }

    /* Toolbar buttons show what applies at the cursor. */
    state() {
        this.buttonTargets.forEach((button) => button.setAttribute('aria-pressed', String(this.editor?.isActive(button.dataset.mark) ?? false)));
    }

    unfold() {
        this.quoteTarget.hidden = !this.quoteTarget.hidden;
        this.moreTarget.setAttribute('aria-expanded', String(!this.quoteTarget.hidden));
    }

    removeQuote() {
        this.quoteFieldTarget.value = '';
        this.quoteTarget.remove();
        this.moreTarget.remove();
        this.quoteFieldTarget.dispatchEvent(new Event('input', { bubbles: true }));
    }
}
