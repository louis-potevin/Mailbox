/* Texts shown by scripts, in the language of the page (see base.html.twig). */
export function t(key, parameters = {}) {
    let messages = {};
    try { messages = JSON.parse(document.getElementById('i18n')?.textContent ?? '{}'); } catch { /* English then */ }
    return Object.entries(parameters).reduce((text, [name, value]) => text.replaceAll(`{${name}}`, value), messages[key] ?? key);
}
