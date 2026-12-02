import { Controller } from '@hotwired/stimulus';

/*
 * A new password: the rules tick as they are met (the same ones the server
 * applies, see PasswordPolicy), and a meter shows how many guesses it would
 * take (zxcvbn, with the dictionaries of the page's language, loaded on the
 * first key). The form cannot be sent while a rule is missing, the password
 * is too easy or the confirmation differs. Leaked passwords are checked by
 * the server only.
 */
const RULES = {
    length: (p) => [...p].length >= 12,
    lower: (p) => /\p{Ll}/u.test(p),
    upper: (p) => /\p{Lu}/u.test(p),
    digit: (p) => /\p{N}/u.test(p),
    symbol: (p) => /[^\p{L}\p{N}]/u.test(p),
};
const PACKS = { fr: 'fr', de: 'de', es: 'es-es', it: 'it', nl: 'nl', pt: 'pt-br', pl: 'pl' };
const LOADERS = {
    fr: () => import('@zxcvbn-ts/language-fr'),
    de: () => import('@zxcvbn-ts/language-de'),
    'es-es': () => import('@zxcvbn-ts/language-es-es'),
    it: () => import('@zxcvbn-ts/language-it'),
    nl: () => import('@zxcvbn-ts/language-nl-be'),
    'pt-br': () => import('@zxcvbn-ts/language-pt-br'),
    pl: () => import('@zxcvbn-ts/language-pl'),
};
let factory = null;

async function load(locale) {
    factory ??= (async () => {
        const pack = PACKS[locale];
        const [{ ZxcvbnFactory }, common, en, own] = await Promise.all([
            import('@zxcvbn-ts/core'),
            import('@zxcvbn-ts/language-common'),
            import('@zxcvbn-ts/language-en'),
            pack ? LOADERS[pack]() : null,
        ]);
        return new ZxcvbnFactory({
            translations: (own ?? en).translations,
            graphs: common.adjacencyGraphs,
            dictionary: { ...common.dictionary, ...en.dictionary, ...(own?.dictionary ?? {}) },
        });
    })();
    return factory;
}

export default class extends Controller {
    static targets = ['input', 'rule', 'meter', 'label', 'hint'];
    static values = { words: Array, from: String, labels: Array, missing: String, weak: String, different: String, locale: String };

    connect() {
        this.confirm = document.querySelector(`[data-password-strength-confirm="${this.inputTarget.id}"]`);
        this.onConfirm = () => this.match();
        this.confirm?.addEventListener('input', this.onConfirm);
    }

    disconnect() {
        this.confirm?.removeEventListener('input', this.onConfirm);
    }

    async check() {
        const password = this.inputTarget.value;
        let missing = 0;
        for (const rule of this.ruleTargets) {
            const met = RULES[rule.dataset.rule](password);
            rule.classList.toggle('is-met', met);
            if (!met) missing += 1;
        }
        this.match();
        if (password === '') {
            this.meterTarget.hidden = true;
            this.hintTarget.textContent = '';
            this.inputTarget.setCustomValidity('');
            return;
        }
        this.inputTarget.setCustomValidity(missing ? this.missingValue : '');
        let zxcvbn;
        try {
            zxcvbn = await load(this.localeValue.split('-')[0]);
        } catch {
            return; // The rules and the server still decide.
        }
        if (this.inputTarget.value !== password) return;
        const result = zxcvbn.check(password, this.words());
        // A missing rule caps the meter: the password will be refused anyway.
        const score = missing ? Math.min(result.score, 1) : result.score;
        this.meterTarget.hidden = false;
        this.meterTarget.dataset.score = String(score);
        this.labelTarget.textContent = this.labelsValue[score] ?? '';
        const weak = !missing && result.score < 3;
        this.hintTarget.textContent = weak ? [result.feedback.warning, this.weakValue].filter(Boolean).join(' ') : '';
        if (!missing) this.inputTarget.setCustomValidity(weak ? this.weakValue : '');
    }

    match() {
        if (!this.confirm) return;
        const differs = this.confirm.value !== '' && this.confirm.value !== this.inputTarget.value;
        this.confirm.setCustomValidity(differs ? this.differentValue : '');
    }

    /** The account's own names, and what is typed in the other fields: none of it should help. */
    words() {
        const typed = this.fromValue ? [...document.querySelectorAll(this.fromValue)].map((e) => e.value) : [];
        return [...this.wordsValue, ...typed].flatMap((w) => String(w).toLowerCase().split(/[\s@._+-]+/)).filter((w) => w.length >= 3);
    }
}
