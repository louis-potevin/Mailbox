#!/usr/bin/env python3
"""Writes the identity (run: python3 bin/event-styles.py)

Writes the identity of each event (fonts, chrome, edge, buttons, ambient) into events.css,
between two markers, so it can be generated again."""
import pathlib, random, sys, urllib.parse

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
sys.dont_write_bytecode = True
import event_motifs  # noqa: E402

CSS = pathlib.Path(__file__).resolve().parent.parent / 'assets/styles/events.css'
START, END = '/* ==== identity: generated, do not edit by hand ==== */', '/* ==== end of identity ==== */'


def uri(svg: str) -> str:
    svg = svg.replace('"', "'")
    return 'url("data:image/svg+xml,' + urllib.parse.quote(svg, safe=" =:/',-.") + '")'


def svg(w, h, body):
    return f"<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 {w} {h}' width='{w}' height='{h}'>{body}</svg>"


FONTS = [
    ('Mailbox Christmas', 'mountains-of-christmas-latin-700', 700, 'latin'),
    ('Mailbox New Year', 'limelight-latin-400', 400, 'latin'), ('Mailbox New Year', 'limelight-latin-ext-400', 400, 'ext'),
    ('Mailbox Valentine', 'dancing-script-latin-700', 700, 'latin'), ('Mailbox Valentine', 'dancing-script-latin-ext-700', 700, 'ext'),
    ('Mailbox Easter', 'fredoka-latin-600', 600, 'latin'), ('Mailbox Easter', 'fredoka-latin-ext-600', 600, 'ext'),
    ('Mailbox Summer', 'pacifico-latin-400', 400, 'latin'), ('Mailbox Summer', 'pacifico-latin-ext-400', 400, 'ext'),
    ('Mailbox Halloween', 'creepster-latin-400', 400, 'latin'),
    ('Mailbox Black Friday', 'anton-latin-400', 400, 'latin'), ('Mailbox Black Friday', 'anton-latin-ext-400', 400, 'ext'),
]
RANGES = {
    'latin': 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD',
    'ext': 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF',
}

# chrome: the header and the sidebar (and what opens from them). light / dark.
T = {
    'christmas': dict(
        font="'Mailbox Christmas'", scale=1.12, track='0', upper=False,
        chrome=dict(sidebar='#123d2b', text='#f4efe3', muted='#a9c2b2', border='#1f5a40', surface='#184a32', soft='#24573c', selection='#2d6a4b', accent='#ff8f96', accent_text='#2a0a0d'),
        chrome_dark=None,
        edge=(24, 10, "<rect width='24' height='10' fill='#b8262f'/><path d='M0 2.5l6 5 6-5 6 5 6-5' fill='none' stroke='#fff' stroke-width='1.6'/><circle cx='6' cy='2' r='1' fill='#fff'/><circle cx='18' cy='2' r='1' fill='#fff'/>"),
        page_bg='#fbf8f2', page_bg_dark='#141a16',
        button='background: #b8262f; border-color: #8f1d26; color: #fff; box-shadow: inset 0 -2px 0 rgb(0 0 0 / 0.18);',
        particle='snow',
    ),
    'newyear': dict(
        font="'Mailbox New Year'", scale=1.04, track='0.02em', upper=False,
        chrome=dict(sidebar='#0e1330', text='#f6f0dc', muted='#a8a9c8', border='#272d5c', surface='#151b44', soft='#202758', selection='#2a3266', accent='#f2c14e', accent_text='#1d1500'),
        chrome_dark=None,
        edge=(24, 10, "<rect width='24' height='10' fill='#0e1330'/><path d='M0 0a12 9.5 0 0 0 24 0z' fill='#d4a017'/><path d='M12 0L3 6M12 0l-4 8.6M12 0v9.5M12 0l4 8.6M12 0l9 6' stroke='#0e1330' stroke-width='1'/>"),
        page_bg='#f7f6fb', page_bg_dark='#0b0e22',
        button='background: linear-gradient(180deg, #f5d27a, #c99412); border-color: #a9790c; color: #1d1500;',
        particle='confetti',
        brand_gradient='linear-gradient(90deg, #f7e3a1, #d4a017 45%, #fff2c4 60%, #c99412)',
    ),
    'valentine': dict(
        font="'Mailbox Valentine'", scale=1.22, track='0', upper=False,
        chrome=dict(sidebar='#fff0f3', text='#4a1426', muted='#9b5a6e', border='#f6c9d4', surface='#ffffff', soft='#fde1e8', selection='#fcd5de', accent='#c2185b', accent_text='#fff'),
        chrome_dark=dict(sidebar='#2a1119', text='#ffe3ea', muted='#d49aaa', border='#4a2030', surface='#331520', soft='#43192a', selection='#55203a', accent='#ff7aa8', accent_text='#2a0614'),
        edge=(20, 9, "<path d='M0 0h20a10 9 0 0 1-20 0z' fill='#f29ab5'/><circle cx='10' cy='4' r='1.6' fill='#fff'/><circle cx='5' cy='2.2' r='1.1' fill='#fff'/><circle cx='15' cy='2.2' r='1.1' fill='#fff'/>"),
        page_bg='#fff8fa', page_bg_dark='#1c0f14',
        button='border-radius: 999px;',
        particle='hearts',
    ),
    'easter': dict(
        font="'Mailbox Easter'", scale=1.05, track='0', upper=False,
        chrome=dict(sidebar='#f4fbec', text='#2f3b1e', muted='#6f7d5b', border='#d9ecc4', surface='#ffffff', soft='#e6f4d6', selection='#dff0cb', accent='#6a4bc4', accent_text='#fff'),
        chrome_dark=dict(sidebar='#1b2414', text='#eef6e4', muted='#a5b394', border='#2e3d22', surface='#222d19', soft='#2b3a20', selection='#34472a', accent='#b9a2ff', accent_text='#1a1033'),
        edge=(64, 14, "<path d='M0 1.5Q32 4 64 1.5' fill='none' stroke='#9a8f7a' stroke-width='1'/><path d='M3 2h12l-6 11z' fill='#c9b6f2'/><path d='M19 2.6h12l-6 11z' fill='#a9e2bd'/><path d='M35 2.6h12l-6 11z' fill='#ffe08a'/><path d='M51 2h12l-6 11z' fill='#ffbfd0'/>"),
        page_bg='#fbfdf7', page_bg_dark='#141911',
        button='border-radius: 999px;',
        particle='petals',
    ),
    'summer': dict(
        font="'Mailbox Summer'", scale=1.06, track='0', upper=False,
        chrome=dict(sidebar='#eaf7fb', text='#0c3a4a', muted='#4c7a88', border='#c4e5ee', surface='#ffffff', soft='#d5f0f7', selection='#c9ecf6', accent='#0b7fa6', accent_text='#fff'),
        chrome_dark=dict(sidebar='#0c2530', text='#e4f6fb', muted='#8fb8c4', border='#18404f', surface='#10303c', soft='#15394a', selection='#1b4a5c', accent='#5fd0ef', accent_text='#05222c'),
        edge=(40, 10, "<path d='M0 0h40v4.5q-5 4.5-10 0t-10 0-10 0-10 0z' fill='#19a7c9'/><path d='M0 4.5q5-3 10 0t10 0 10 0 10 0' fill='none' stroke='#fff' stroke-opacity='.8' stroke-width='1.2'/>"),
        page_bg='#fffcf4', page_bg_dark='#0b1a20',
        button='border-radius: 999px;',
        particle='bubbles',
    ),
    'halloween': dict(
        font="'Mailbox Halloween'", scale=1.1, track='0.03em', upper=False,
        chrome=dict(sidebar='#1a1024', text='#f3e8ff', muted='#b39ccc', border='#34204a', surface='#251833', soft='#2f1f42', selection='#3d2656', accent='#ff8a3d', accent_text='#1f0b00'),
        chrome_dark=None,
        edge=(48, 14, "<path d='M0 0h48v3h-3v2a1.5 1.5 0 0 1-3 0V3h-7v8a2 2 0 0 1-4 0V3H21v4a2 2 0 0 1-4 0V3H8v7a2 2 0 0 1-4 0V3H0z' fill='#e8670c'/>"),
        page_bg='#f8f5fb', page_bg_dark='#120b18',
        button='background: #e8670c; border-color: #b84f06; color: #fff; box-shadow: 0 0 0 0 rgb(232 103 12 / 0), 0 0 14px rgb(232 103 12 / 0.35);',
        particle='bats',
    ),
    'blackfriday': dict(
        font="'Mailbox Black Friday'", scale=1.0, track='0.04em', upper=True,
        chrome=dict(sidebar='#0a0a0a', text='#ffffff', muted='#bdbdbd', border='#2a2a2a', surface='#1a1a1a', soft='#262626', selection='#333333', accent='#ffd400', accent_text='#000'),
        chrome_dark=None,
        edge=(28, 10, "<rect width='28' height='10' fill='#ffd400'/><path d='M0 10L7 0h7L7 10zM14 10l7-10h7l-7 10z' fill='#0a0a0a'/>"),
        page_bg='#ffffff', page_bg_dark='#0d0d0d',
        button='background: #ffd400; border: 2px solid #000; color: #000; border-radius: 0; box-shadow: 3px 3px 0 #000; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;',
        particle=None,
    ),
}

CHROME = ':is(.topbar, .sidebar, .site__head, .admin-nav)'
TITLES = ':is(.brand > span, .site__head .brand, .page__head h1, .hero h1, .event-site__title, .reader__event-title)'

out = [START, '', '/* Display faces (OFL / Apache), only downloaded while their event runs. */']
for family, file, weight, rng in FONTS:
    out.append(f'@font-face {{ font-family: "{family.strip(chr(39))}"; font-weight: {weight}; font-display: swap; src: url("../fonts/events/{file}.woff2") format("woff2"); unicode-range: {RANGES[rng]}; }}')

out += ['', '/* The ribbon becomes the edge of each event, below the header. */',
        ':root[data-event] :is(.topbar, .site__head)::after { height: var(--ev-edge-h, 10px); bottom: calc(-1 * var(--ev-edge-h, 10px)); background: var(--ev-edge) repeat-x left top / auto 100%; z-index: 4; }',
        ':root[data-event] .topbar { z-index: 3; }']

def vars_(c):
    return (f"--mb-sidebar: {c['sidebar']}; --mb-text: {c['text']}; --mb-text-muted: {c['muted']}; --mb-border: {c['border']}; "
            f"--mb-surface: {c['surface']}; --mb-surface-raised: {c['surface']}; --mb-bg: {c['surface']}; --mb-accent-soft: {c['soft']}; --mb-selection: {c['selection']}; --mb-accent: {c['accent']}; --mb-accent-text: {c['accent_text']}; --mb-focus: {c['accent']};")

for theme, t in T.items():
    r = f':root[data-event="{theme}"]'
    w, h, body = t['edge']
    out += ['', f'/* ---- {theme} */',
            f'{r} {{ --ev-edge: {uri(svg(w, h, body))}; --ev-edge-h: {h}px; --ev-display: {t["font"]}, var(--mb-font, "IBM Plex Sans"), sans-serif; --ev-motif: {uri(event_motifs.svg(theme))}; }}',
            f'{r} {CHROME} {{ {vars_(t["chrome"])} color: var(--mb-text); }}',
            f'{r} .site__head {{ background: var(--mb-sidebar); }}',
            f'{r} body, {r} .site {{ background-color: {t["page_bg"]}; }}']
    if t['chrome_dark']:
        dark = vars_(t['chrome_dark'])
        out.append(f'{r}[data-color-mode="dark"] {CHROME} {{ {dark} }}')
        out.append(f'@media (prefers-color-scheme: dark) {{ {r}[data-color-mode="system"] {CHROME} {{ {dark} }} }}')
    out.append(f'{r}[data-color-mode="dark"] :is(body, .site) {{ background-color: {t["page_bg_dark"]}; }}')
    out.append(f'@media (prefers-color-scheme: dark) {{ {r}[data-color-mode="system"] :is(body, .site) {{ background-color: {t["page_bg_dark"]}; }} }}')
    title = f'font-family: var(--ev-display); font-weight: 400; letter-spacing: {t["track"]};' + (' text-transform: uppercase;' if t['upper'] else '')
    out.append(f'{r} {TITLES} {{ {title} }}')
    out.append(f'{r} .page__head h1 {{ font-size: calc(1em * {t["scale"]}); }}')
    out.append(f'{r} .event-site__title {{ font-size: calc(clamp(1.35rem, 3vw, 1.9rem) * {t["scale"]} * 1.15); }}')
    out.append(f'{r} .reader__event-title {{ font-size: calc(1.7rem * {t["scale"]}); }}')
    out.append(f'{r} .hero h1 {{ font-size: calc(clamp(2.5rem, 6vw, 4.25rem) * {t["scale"]}); line-height: 1.1; }}')
    out.append(f'{r} .button--primary {{ {t["button"]} }}')
    if t.get('brand_gradient'):
        out.append(f'{r} .brand > span {{ background: {t["brand_gradient"]}; -webkit-background-clip: text; background-clip: text; color: transparent; }}')

# Particles: 14 per layer, the same places for everyone.
rnd = random.Random(7)
SHAPES = {
    'snow': ("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'><g stroke='#8fb6d8' stroke-width='1.6' stroke-linecap='round'><path d='M10 1v18M2.2 5.5l15.6 9M2.2 14.5l15.6-9'/><path d='M10 4l-2-2M10 4l2-2M10 16l-2 2M10 16l2 2' /></g></svg>", 'fall'),
    'hearts': ("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 18'><path d='M10 17S1 11.5 1 5.6A4.6 4.6 0 0 1 10 3.7a4.6 4.6 0 0 1 9 1.9C19 11.5 10 17 10 17z' fill='#e8507a'/></svg>", 'rise'),
    'petals': ("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'><path d='M10 1c5 4 6 10 0 18C4 11 5 5 10 1z' fill='#d9c6ff'/></svg>", 'fall'),
    'bubbles': ("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'><circle cx='10' cy='10' r='8.5' fill='#bfeaf5' fill-opacity='.35' stroke='#4fb7d4' stroke-width='1.3'/><circle cx='7' cy='7' r='2' fill='#fff'/></svg>", 'rise'),
    'bats': ("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 18'><path d='M20 6c1-3 2-3 3 0 3-1 6-5 6-5 2 3 5 4 10 3-4 3-4 8-8 9-1-3-4-3-6-1-2-2-3 0-5 3-2-3-3-5-5-3-2-2-5-2-6 1-4-1-4-6-8-9 5 1 8 0 10-3 0 0 3 4 6 5 1-3 2-3 3 0z' fill='#2a1838'/></svg>", 'fly'),
}
out += ['', '/* The air of each event: in the reading pane while it is empty, and over the pages of the site. Never on a message. */',
        '.event-ambient { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }',
        '.site > .event-ambient { position: fixed; z-index: 6; }',
        '.event-ambient i { position: absolute; display: block; width: 14px; height: 14px; background: center / contain no-repeat; opacity: 0.8; will-change: transform; }',
        '.reader > turbo-frame:has(> .reader__placeholder) { position: relative; overflow: hidden; }',
        '.reader__placeholder { position: relative; z-index: 1; }',
        '.reader__event .event-art { width: min(280px, 70%); margin: 0 auto 14px; }']
for p, (shape, move) in SHAPES.items():
    out.append(f'.event-ambient--{p} i {{ background-image: {uri(shape)}; }}')
out.append('.event-ambient--confetti i { width: 7px; height: 12px; border-radius: 1px; background: #d4a017; }')
for k, c in enumerate(['#e86f9b', '#7aa2ff', '#f2c14e', '#ffffff', '#9be3c4']):
    out.append(f'.event-ambient--confetti i:nth-child(5n+{k + 1}) {{ background: {c}; }}')
out.append('.event-ambient--bats i { width: 34px; height: 16px; opacity: 0.55; }')
out.append('.event-ambient--hearts i, .event-ambient--bubbles i { width: 16px; height: 16px; }')
for n in range(1, 15):
    left, delay, dur, size = rnd.randint(2, 96), round(rnd.uniform(0, 14), 1), round(rnd.uniform(9, 17), 1), round(rnd.uniform(0.55, 1.3), 2)
    top = rnd.randint(4, 80)
    out.append(f'.event-ambient i:nth-child({n}) {{ left: {left}%; top: -24px; --s: {size}; animation-delay: -{delay}s; animation-duration: {dur}s; }}')
    out.append(f'.event-ambient--bats i:nth-child({n}), .event-ambient--hearts i:nth-child({n}), .event-ambient--bubbles i:nth-child({n}) {{ top: auto; bottom: -24px; }}')
    out.append(f'.event-ambient--bats i:nth-child({n}) {{ bottom: auto; top: {top}%; left: -40px; animation-duration: {round(dur * 1.6, 1)}s; }}')
out += [
    '@media (prefers-reduced-motion: no-preference) {',
    '  .event-ambient--snow i, .event-ambient--petals i { animation-name: ev-fall; animation-timing-function: linear; animation-iteration-count: infinite; }',
    '  .event-ambient--confetti i { animation-name: ev-confetti; animation-timing-function: linear; animation-iteration-count: infinite; }',
    '  .event-ambient--hearts i, .event-ambient--bubbles i { animation-name: ev-rise; animation-timing-function: ease-in-out; animation-iteration-count: infinite; }',
    '  .event-ambient--bats i { animation-name: ev-fly; animation-timing-function: ease-in-out; animation-iteration-count: infinite; }',
    '}',
    '@keyframes ev-fall { from { transform: translate(0, 0) rotate(0) scale(var(--s)); } 50% { transform: translate(18px, 55vh) rotate(160deg) scale(var(--s)); } to { transform: translate(-10px, 110vh) rotate(320deg) scale(var(--s)); } }',
    '@keyframes ev-confetti { from { transform: translateY(0) rotateX(0) rotateZ(0) scale(var(--s)); } to { transform: translateY(110vh) rotateX(720deg) rotateZ(240deg) scale(var(--s)); } }',
    '@keyframes ev-rise { from { transform: translate(0, 0) scale(var(--s)); opacity: 0; } 10% { opacity: 0.8; } 50% { transform: translate(-14px, -55vh) scale(var(--s)); } to { transform: translate(10px, -110vh) scale(var(--s)); opacity: 0; } }',
    '@keyframes ev-fly { from { transform: translate(0, 0) scale(var(--s)); } 25% { transform: translate(30vw, -30px) scale(var(--s)) scaleY(0.6); } 50% { transform: translate(60vw, 10px) scale(var(--s)); } 75% { transform: translate(90vw, -20px) scale(var(--s)) scaleY(0.6); } to { transform: translate(125vw, 0) scale(var(--s)); } }',
    '@media (prefers-reduced-motion: reduce) { .event-ambient { display: none; } }',
    '/* Halloween: a web in the corner of the empty reading pane. */',
    ':root[data-event="halloween"] .reader > turbo-frame:has(> .reader__placeholder)::before { content: ""; position: absolute; top: 0; inset-inline-end: 0; width: 180px; height: 180px; opacity: 0.35; pointer-events: none; background: '
    + uri("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><g fill='none' stroke='#6b5a80' stroke-width='.8'><path d='M100 0L0 100M100 0L30 100M100 0L65 100M100 0L0 30M100 0L0 65M100 0v100M100 0H0'/><path d='M80 0q2 14 20 20M58 0q4 30 42 42M36 0q6 46 64 64M14 0q8 62 86 86'/></g></svg>") + ' no-repeat top right / contain; }',
    '[dir="rtl"] :root[data-event="halloween"] .reader > turbo-frame::before { transform: scaleX(-1); }',
    '/* Black Friday: the price tag, everywhere a title is. */',
    ':root[data-event="blackfriday"] .page__head h1 { display: inline-block; padding: 2px 12px; background: #ffd400; color: #000; box-shadow: 4px 4px 0 currentColor; }',
    ':root[data-event="blackfriday"][data-color-mode="dark"] .page__head h1 { box-shadow: 4px 4px 0 #fff; }',
    ':root[data-event="blackfriday"] .hero h1 { -webkit-text-stroke: 0; }',
    '@media print { .event-ambient { display: none; } }',
    END]

text = CSS.read_text()
if START in text:
    text = text[:text.index(START)] + text[text.index(END) + len(END):].lstrip('\n')
CSS.write_text(text.rstrip('\n') + '\n\n' + '\n'.join(out) + '\n')
print(len('\n'.join(out)))
