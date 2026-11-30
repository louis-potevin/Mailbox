/* Nonce of the page first loaded: its policy applies until a full reload,
   while Turbo replaces the meta tag on every visit. */
export const nonce = document.querySelector('meta[name="csp-nonce"]')?.content;
