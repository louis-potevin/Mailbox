import { Controller } from '@hotwired/stimulus';
import { t } from '../i18n.js';

const decode = (text) => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0));
const encode = (bytes) => btoa(String.fromCharCode(...new Uint8Array(bytes))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

/* What the server needs of a credential, as JSON. */
const toJson = (credential) => {
    const { response } = credential;
    const data = { clientDataJSON: encode(response.clientDataJSON) };
    if (response.attestationObject) {
        data.attestationObject = encode(response.attestationObject);
        data.transports = response.getTransports?.() ?? [];
    } else {
        data.authenticatorData = encode(response.authenticatorData);
        data.signature = encode(response.signature);
        data.userHandle = response.userHandle ? encode(response.userHandle) : null;
    }
    return JSON.stringify({ id: credential.id, rawId: encode(credential.rawId), type: credential.type, response: data, clientExtensionResults: {} });
};

/*
 * Passkeys. The device proves who one is, and gives the secret that opens
 * the encrypted messages (the "prf" extension).
 */
export default class extends Controller {
    static targets = ['button', 'status', 'name'];
    static values = { mode: String, optionsUrl: String, url: String, back: String, host: Boolean };

    connect() {
        if (!window.PublicKeyCredential || !this.hostValue) {
            this.buttonTargets.forEach((b) => { b.disabled = true; });
            if (this.modeValue === 'create') this.say(this.hostValue ? t('This browser does not know passkeys.') : t('Passkeys need a domain name: they do not work on an IP address.'));
            else if (!this.hasNameTarget) this.element.hidden = true;
            return;
        }
        if (this.modeValue === 'login') this.suggest();
    }

    disconnect() {
        this.waiting?.abort();
    }

    /* The browser offers passkeys in the address field, without a click. */
    async suggest() {
        if (!await PublicKeyCredential.isConditionalMediationAvailable?.()) return;
        this.waiting = new AbortController();
        try {
            await this.use({ mediation: 'conditional', signal: this.waiting.signal });
        } catch {
            // Nobody chose one.
        }
    }

    async start(event) {
        event.preventDefault();
        this.waiting?.abort();
        this.say('');
        this.buttonTargets.forEach((b) => { b.disabled = true; });
        try {
            await (this.modeValue === 'create' ? this.create() : this.use({}));
        } catch (error) {
            this.say(error.name === 'NotAllowedError' ? t('Cancelled, or no passkey was found.') : error.name === 'InvalidStateError' ? t('This device already has a passkey for this account.') : error.message);
        } finally {
            this.buttonTargets.forEach((b) => { b.disabled = false; });
        }
    }

    async use(more) {
        const options = await this.ask(this.optionsUrlValue, {});
        const credential = await navigator.credentials.get({
            ...more,
            publicKey: {
                challenge: decode(options.challenge),
                rpId: options.rpId,
                userVerification: 'required',
                allowCredentials: options.allow.map((id) => ({ type: 'public-key', id: decode(id) })),
                extensions: { prf: { eval: { first: decode(options.salt) } } },
            },
        });
        await this.finish(credential, credential.getClientExtensionResults().prf?.results?.first, {});
    }

    async create() {
        const options = await this.ask(this.optionsUrlValue, {});
        const salt = decode(options.salt);
        const credential = await navigator.credentials.create({
            publicKey: {
                challenge: decode(options.challenge),
                rp: options.rp,
                user: { ...options.user, id: decode(options.user.id) },
                pubKeyCredParams: options.algorithms.map((alg) => ({ type: 'public-key', alg })),
                excludeCredentials: options.exclude.map((id) => ({ type: 'public-key', id: decode(id) })),
                authenticatorSelection: { residentKey: 'required', requireResidentKey: true, userVerification: 'required' },
                attestation: 'none',
                extensions: { prf: { eval: { first: salt } } },
            },
        });
        let secret = credential.getClientExtensionResults().prf?.results?.first;
        // Many devices give it only when the passkey is used.
        if (!secret && credential.getClientExtensionResults().prf?.enabled !== false) {
            this.say(t('One more time, to unlock your messages.'));
            const used = await navigator.credentials.get({
                publicKey: {
                    challenge: crypto.getRandomValues(new Uint8Array(32)),
                    rpId: options.rp.id,
                    userVerification: 'required',
                    allowCredentials: [{ type: 'public-key', id: credential.rawId }],
                    extensions: { prf: { eval: { first: salt } } },
                },
            });
            secret = used.getClientExtensionResults().prf?.results?.first;
        }
        await this.finish(credential, secret, { name: this.hasNameTarget ? this.nameTarget.value : '' });
    }

    async finish(credential, secret, more) {
        if (!secret) throw new Error(t('This device cannot open encrypted messages with a passkey. Try another browser, or a phone.'));
        const { to } = await this.ask(this.urlValue, { ...more, credential: toJson(credential), prf: encode(secret), back: this.backValue });
        // A fragment alone would not load the page again.
        const target = new URL(to, window.location.href);
        if (target.pathname === window.location.pathname) window.location.reload();
        else window.location.assign(target);
    }

    async ask(url, body) {
        const response = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) });
        if (response.redirected || !response.headers.get('Content-Type')?.includes('json')) throw new Error(t('Reload the page and try again.'));
        const data = await response.json();
        if (!response.ok) throw new Error(data.error ?? t('Reload the page and try again.'));
        return data;
    }

    say(text) {
        if (this.hasStatusTarget) {
            this.statusTarget.textContent = text;
            this.statusTarget.hidden = text === '';
        }
    }
}
