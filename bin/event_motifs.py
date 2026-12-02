"""The drawings at the foot of the sidebar, one per event (200 x 120, flat colours).

Used by bin/event-styles.py. Each drawing is made for the colour of its
sidebar, light and dark alike: what sits on a light sidebar has a dark
outline, and the other way round.
"""
import math


def _pts(points):
    return ' '.join(f'{x:.1f},{y:.1f}' for x, y in points)


def _rot(points, angle, cx=0.0, cy=0.0, dx=0.0, dy=0.0):
    a = math.radians(angle)
    return [(cx + (x - cx) * math.cos(a) - (y - cy) * math.sin(a) + dx, cy + (x - cx) * math.sin(a) + (y - cy) * math.cos(a) + dy) for x, y in points]


def holly_leaf(length=62, width=15, spikes=4):
    """A holly leaf along the x axis, tip at 0, stalk at length: points of each spike, hollows between."""
    top, step = [], length / (spikes + 0.6)
    for i in range(spikes + 1):
        x = i * step
        top.append((x, -width * (0.15 if i == 0 else 1.0) * (1 - 0.35 * (i / spikes) ** 2)))
        if i < spikes:
            top.append((x + step / 2, -width * 0.55))
    top.append((length, -2.5))
    bottom = [(x, -y) for x, y in reversed(top)]
    return [(0, 0)] + top + [(length + 6, 0)] + bottom


def snowflake(cx, cy, r, colour, width=2.2):
    arms = []
    for k in range(6):
        a = math.radians(60 * k - 90)
        ex, ey = cx + r * math.cos(a), cy + r * math.sin(a)
        arms.append(f'M{cx:.1f} {cy:.1f}L{ex:.1f} {ey:.1f}')
        for f, l in ((0.55, 0.32), (0.8, 0.22)):
            bx, by = cx + r * f * math.cos(a), cy + r * f * math.sin(a)
            for s in (-1, 1):
                b = a + s * math.radians(45)
                arms.append(f'M{bx:.1f} {by:.1f}l{r * l * math.cos(b):.1f} {r * l * math.sin(b):.1f}')
    return f"<path d='{''.join(arms)}' stroke='{colour}' stroke-width='{width}' stroke-linecap='round' fill='none'/>"


def christmas():
    leaf = holly_leaf()
    left = _rot(leaf, -155, 0, 0, 100, 76)
    right = _rot(leaf, -25, 0, 0, 100, 76)
    return (
        snowflake(38, 46, 17, '#cfe6da') + snowflake(165, 34, 12, '#cfe6da', 1.8) + snowflake(170, 92, 7, '#cfe6da', 1.5)
        + f"<polygon points='{_pts(left)}' fill='#3f9e6b' stroke='#0d3021' stroke-width='1.5' stroke-linejoin='round'/>"
        + f"<polygon points='{_pts(right)}' fill='#4fb47c' stroke='#0d3021' stroke-width='1.5' stroke-linejoin='round'/>"
        + "<path d='M100 76L45 50M100 76L155 50' stroke='#0d3021' stroke-opacity='.45' stroke-width='1.3'/>"
        + ''.join(f"<circle cx='{x}' cy='{y}' r='8' fill='#d8343f' stroke='#7a1219' stroke-width='1.2'/><circle cx='{x - 2.5}' cy='{y - 2.8}' r='2.2' fill='#fff' fill-opacity='.8'/>" for x, y in ((92, 80), (108, 80), (100, 93)))
    )


def newyear():
    def glass(tilt, dx):
        bowl = "M-17 -26h34q-2 22-17 24q-15-2-17-24z"
        wine = "M-15.5 -21h31q-2.5 16-15.5 18q-13-2-15.5-18z"
        return (f"<g transform='translate({dx} 92) rotate({tilt})'>"
                f"<path d='{wine}' fill='#f2c14e'/>"
                f"<path d='{bowl}' fill='#fff' fill-opacity='.12' stroke='#f6e7b0' stroke-width='2.2' stroke-linejoin='round'/>"
                "<path d='M0 -2v24M-12 24h24' stroke='#f6e7b0' stroke-width='2.4' stroke-linecap='round'/>"
                "<circle cx='-5' cy='-12' r='1.6' fill='#fff8dc'/><circle cx='3' cy='-16' r='1.2' fill='#fff8dc'/><circle cx='6' cy='-10' r='1' fill='#fff8dc'/>"
                "</g>")
    burst = ''.join(f"<path d='M100 {38 - 0}m{10 * math.cos(math.radians(a)):.1f} {10 * math.sin(math.radians(a)):.1f}l{9 * math.cos(math.radians(a)):.1f} {9 * math.sin(math.radians(a)):.1f}' stroke='{c}' stroke-width='2.6' stroke-linecap='round'/>"
                    for a, c in zip(range(-90, 270, 30), ['#f2c14e', '#e86f9b', '#7aa2ff'] * 4))
    stars = ''.join(f"<path d='M{x} {y - s}L{x + s * .3} {y - s * .3}L{x + s} {y}L{x + s * .3} {y + s * .3}L{x} {y + s}L{x - s * .3} {y + s * .3}L{x - s} {y}L{x - s * .3} {y - s * .3}z' fill='#f6e7b0'/>"
                    for x, y, s in ((36, 30, 6), (166, 46, 5), (150, 20, 3.5), (52, 62, 3)))
    return burst + stars + glass(16, 79) + glass(-16, 120)


def valentine():
    heart = lambda x, y, s, c: f"<path transform='translate({x} {y}) scale({s})' d='M0 8C-9 2-12-3-9.5-6.5c2.5-3.2 7-2.5 9.5 1.2 2.5-3.7 7-4.4 9.5-1.2C12-3 9 2 0 8z' fill='{c}'/>"
    return (
        "<g transform='rotate(-6 100 70)'>"
        "<rect x='58' y='42' width='84' height='56' rx='4' fill='#fff' stroke='#c2185b' stroke-width='2'/>"
        "<path d='M60 45l40 30 40-30' fill='none' stroke='#c2185b' stroke-width='2' stroke-linejoin='round'/>"
        "<path d='M60 96l28-22M140 96l-28-22' stroke='#f3b6c8' stroke-width='1.6'/>"
        "<circle cx='100' cy='74' r='11' fill='#d6336c' stroke='#9c1f4d' stroke-width='1.5'/>"
        + heart(100, 73, 0.62, '#ffe3ea') + "</g>"
        + heart(38, 46, 1.25, '#e8507a') + heart(164, 36, 0.95, '#f48fb1') + heart(168, 92, 0.7, '#e8507a') + heart(30, 92, 0.6, '#f48fb1')
    )


def easter():
    def egg(cx, cy, rx, ry, fill, band, kind, tilt):
        clip = f"e{cx}"
        deco = {
            'zigzag': f"<path d='M{cx - rx} {cy}" + ''.join(f"l{rx / 3:.1f} {(-1) ** i * 6}" for i in range(6)) + f"' fill='none' stroke='{band}' stroke-width='3' stroke-linejoin='round'/>",
            'dots': ''.join(f"<circle cx='{cx + dx}' cy='{cy + dy}' r='3' fill='{band}'/>" for dx, dy in ((-9, -10), (8, -6), (-5, 8), (10, 12), (0, -22))),
            'bands': f"<rect x='{cx - rx}' y='{cy - 6}' width='{2 * rx}' height='5' fill='{band}'/><rect x='{cx - rx}' y='{cy + 5}' width='{2 * rx}' height='3' fill='{band}'/>",
        }[kind]
        return (f"<g transform='rotate({tilt} {cx} {cy})'><clipPath id='{clip}'><ellipse cx='{cx}' cy='{cy}' rx='{rx}' ry='{ry}'/></clipPath>"
                f"<ellipse cx='{cx}' cy='{cy}' rx='{rx}' ry='{ry}' fill='{fill}'/><g clip-path='url(#{clip})'>{deco}</g>"
                f"<ellipse cx='{cx}' cy='{cy}' rx='{rx}' ry='{ry}' fill='none' stroke='#5b4a7a' stroke-opacity='.55' stroke-width='1.5'/></g>")
    grass = ''.join(f"<path d='M{x} 104q{(-1) ** i * 3} -10 {(-1) ** i * 6 + 2} -{14 + (i * 7) % 9}q-1 10 {4} {14 + (i * 7) % 9}z' fill='{'#7cc576' if i % 2 else '#5fae5a'}'/>" for i, x in enumerate(range(34, 172, 7)))
    flowers = ''.join(f"<g transform='translate({x} {y})'>" + ''.join(f"<circle cx='{4 * math.cos(math.radians(a)):.1f}' cy='{4 * math.sin(math.radians(a)):.1f}' r='3' fill='{c}'/>" for a in range(0, 360, 72)) + "<circle r='2.4' fill='#ffd43b'/></g>"
                      for x, y, c in ((40, 92, '#fff'), (164, 90, '#ffc9de')))
    return (egg(72, 74, 18, 24, '#cdb4ff', '#8f6ee0', 'zigzag', -12) + egg(128, 76, 17, 23, '#a0e7c4', '#2f9e6b', 'bands', 10)
            + egg(100, 70, 20, 27, '#ffd6a5', '#f08c3a', 'dots', 0) + grass + flowers)


def summer():
    rim = [40 + 20 * k for k in range(7)]
    canopy = ''.join(
        f"<path d='M100 24Q{(rim[k] + 100) / 2 - (100 - rim[k]) * .15:.1f} {28 if k < 3 else 26} {rim[k]} 58Q{(rim[k] + rim[k + 1]) / 2:.1f} 51 {rim[k + 1]} 58Q{(rim[k + 1] + 100) / 2 + (rim[k + 1] - 100) * .15:.1f} 28 100 24z' fill='{'#ef4444' if k % 2 == 0 else '#fff'}' stroke='#0c3a4a' stroke-width='1.3' stroke-linejoin='round'/>"
        for k in range(6))
    ball = ("<circle cx='150' cy='92' r='13' fill='#fff' stroke='#0c3a4a' stroke-width='1.4'/>"
            "<path d='M137.5 88a14 14 0 0 1 25 0z' fill='#3b82f6'/><path d='M138 97a14 14 0 0 0 24 0z' fill='#facc15'/>"
            "<circle cx='150' cy='92' r='13' fill='none' stroke='#0c3a4a' stroke-width='1.4'/>")
    return ("<circle cx='42' cy='34' r='13' fill='#ffd166' stroke='#e0a800' stroke-width='1.4'/>"
            + ''.join(f"<path d='M{42 + 18 * math.cos(math.radians(a)):.1f} {34 + 18 * math.sin(math.radians(a)):.1f}l{6 * math.cos(math.radians(a)):.1f} {6 * math.sin(math.radians(a)):.1f}' stroke='#e0a800' stroke-width='2.2' stroke-linecap='round'/>" for a in range(0, 360, 45))
            + "<path d='M10 106q45-14 90-6t90-2v22H10z' fill='#f4d9a6' stroke='#c9a36a' stroke-width='1.2'/>"
            + "<path d='M100 26L96 106' stroke='#7a5a3a' stroke-width='3' stroke-linecap='round'/>" + canopy + "<circle cx='100' cy='23' r='2.5' fill='#0c3a4a'/>" + ball)


def halloween():
    ribs = ("<ellipse cx='100' cy='80' rx='36' ry='27' fill='#f76707'/>"
            "<ellipse cx='100' cy='80' rx='22' ry='27' fill='#ff8c2b'/><ellipse cx='100' cy='80' rx='8' ry='27' fill='#f97c16'/>"
            "<path d='M100 53c-1-8 2-13 7-15' fill='none' stroke='#5c7c2a' stroke-width='4' stroke-linecap='round'/>"
            "<ellipse cx='100' cy='80' rx='36' ry='27' fill='none' stroke='#7a2e00' stroke-width='1.6'/>"
            "<path d='M86 72l8 6h-10zM114 72l-8 6h10zM84 88q16 10 32 0l-4 5-4-3-4 4-4-4-4 4-4-3z' fill='#ffe066' stroke='#7a2e00' stroke-width='.8' stroke-linejoin='round'/>")
    bat = lambda x, y, s: (f"<path transform='translate({x} {y}) scale({s})' d='M0 2c1-3 2-3 3 0 3-1 6-5 6-5 2 3 5 4 10 3-4 3-4 8-8 9-1-3-4-3-6-1-2-2-3 0-5 3-2-3-3-5-5-3-2-2-5-2-6 1-4-1-4-6-8-9 5 1 8 0 10-3 0 0 3 4 6 5 1-3 2-3 3 0z' fill='#9a7cc4'/>")
    return ("<circle cx='160' cy='32' r='16' fill='#fff1b8'/><circle cx='168' cy='27' r='15' fill='#1a1024'/>"
            + bat(46, 34, 1.4) + bat(132, 50, 0.9) + ribs
            + ''.join(f"<circle cx='{x}' cy='{y}' r='1.4' fill='#f3e8ff'/>" for x, y in ((30, 70), (64, 22), (120, 22), (178, 70))))


def blackfriday():
    percent = "<circle cx='-9' cy='-7' r='4.2' fill='none' stroke='#000' stroke-width='3'/><circle cx='9' cy='7' r='4.2' fill='none' stroke='#000' stroke-width='3'/><path d='M10-11L-10 11' stroke='#000' stroke-width='3.2' stroke-linecap='round'/>"
    return ("<g transform='translate(86 62) rotate(-14)'>"
            "<path d='M-48-22H28L48 0 28 22H-48z' fill='#ffd400' stroke='#ffd400' stroke-width='2' stroke-linejoin='round'/>"
            "<circle cx='30' cy='0' r='4.5' fill='#0a0a0a'/>"
            f"<g transform='translate(-12 0)'>{percent}</g></g>"
            "<path d='M120 54q20 10 34 40' fill='none' stroke='#bdbdbd' stroke-width='1.6' stroke-dasharray='3 3'/>"
            "<g transform='translate(150 64)'><path d='M-18 0h36l4 42h-44z' fill='#fff'/><path d='M-9 0v-6a9 9 0 0 1 18 0v6' fill='none' stroke='#fff' stroke-width='3'/><path d='M-8 18h16' stroke='#0a0a0a' stroke-width='3' stroke-linecap='round'/></g>")


MOTIFS = {'christmas': christmas, 'newyear': newyear, 'valentine': valentine, 'easter': easter, 'summer': summer, 'halloween': halloween, 'blackfriday': blackfriday}


def svg(theme: str) -> str:
    return f"<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 200 120'>{MOTIFS[theme]()}</svg>"
