#!/usr/bin/env python3
"""
Builds the icon files of the extension for the TYPO3 v13 light and dark themes.

1. Monochrome icons (every visible fill and stroke black or near black, no gradient, no
   embedded style or image) are drawn like the TYPO3 Core icons: their dark colours become
   "currentColor" in the SVG file, so they take the text colour (dark in the light theme,
   light in the dark theme). In an <img> tag currentColor is black: nothing changes there.
   Two-tone icons, which already use currentColor beside other colours (the globe of
   "earth" with its green continents), are kept as they are and follow the same way.
2. These icons are gathered in the sprite Resources/Public/Icons/sprites/monochrome.svg and
   listed in Configuration/MonochromeIcons.php: Configuration/Icons.php registers them with
   the Core SvgSpriteIconProvider, which renders <svg><use href="sprite#identifier"/></svg>
   like the Core icons.
3. The other icons that are mostly dark get, in the dark theme (Resources/Public/Css/darkIcons.css):
   - a thin light halo along their outline when they are coloured (dark blue, brown, purple...)
     or belong to the folder and page families or the HALO list: they keep their colour;
   - a light plate when their dark parts are black or grey (logos with black text or thin
     black details), which a halo would not make readable.
   Each icon is rendered at 32px with rsvg-convert and laid over the TYPO3 dark surface
   (about #1b1b1b); it is dark when at least half of its visible pixels have a contrast ratio
   below 2.5:1 with that surface, and coloured when these dark pixels have an average
   saturation of at least 0.5. Coloured icons readable as they are on a dark background are
   listed in NO_PLATE. The "-h" and "-s" variants get the treatment of their icon.

Needs rsvg-convert (brew install librsvg, apt install librsvg2-bin). Run it after adding or
changing icons, then flush the TYPO3 caches:  python3 Build/build-icons.py
"""
import re
import shutil
import struct
import subprocess
import sys
import xml.etree.ElementTree as ET
import zlib
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
ICONS_PHP = ROOT / 'Configuration' / 'Icons.php'
MONOCHROME_PHP = ROOT / 'Configuration' / 'MonochromeIcons.php'
ICONS_DIR = ROOT / 'Resources' / 'Public' / 'Icons'
SPRITE = ICONS_DIR / 'sprites' / 'monochrome.svg'
DARK_CSS = ROOT / 'Resources' / 'Public' / 'Css' / 'darkIcons.css'
DARK_SURFACE = (27, 27, 27)
MIN_CONTRAST = 2.5
DARK_SHARE = 0.5
SIZE = 32
# Icons that get the halo whatever their saturation: Bootstrap (purple just under MIN_SATURATION),
# TikTok (black square kept black, its white note would vanish on a light one)
HALO = {'apps-pagetree-bootstrap', 'apps-pagetree-bootstrap-h', 'apps-pagetree-social-tiktok', 'apps-pagetree-social-tiktok-h'}
# Icons with no dark-theme treatment: Live (colours readable on a dark background), root-h (copy of
# the Core page tree root icon, fixed grey like the Core one)
NO_PLATE = {'apps-pagetree-live', 'apps-pagetree-live-h', 'apps-pagetree-root-h'}
# Icon families that always get the halo (coloured folders and pages, also the black ones)
HALO_FOLDERS = ('filetree-folder/', 'rounded-folder/', 'pagetree-page/', 'rounded-page/')
MIN_SATURATION = 0.5
MONOCHROME_MAX_LUMINANCE = 0.05  # #333333 and darker
SHAPES = {'path', 'rect', 'circle', 'ellipse', 'polygon', 'polyline', 'line', 'text', 'tspan'}
SKIPPED = {'defs', 'clipPath', 'mask', 'title', 'desc', 'metadata'}
NOT_MONOCHROME = {'style', 'image', 'linearGradient', 'radialGradient', 'pattern', 'use', 'foreignObject'}
GROUP_ATTRIBUTES = ('fill', 'fill-rule', 'clip-rule', 'fill-opacity', 'opacity', 'stroke', 'stroke-width',
                    'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-opacity', 'style')


def decode_png(data):
    """RGBA pixels of an 8-bit RGB or RGBA, non-interlaced PNG (the output of rsvg-convert)."""
    assert data[:8] == b'\x89PNG\r\n\x1a\n'
    pos, idat, width, height, channels = 8, b'', 0, 0, 4
    while pos < len(data):
        length, kind = struct.unpack('>I4s', data[pos:pos + 8])
        chunk = data[pos + 8:pos + 8 + length]
        if kind == b'IHDR':
            width, height, depth, color_type, _, _, interlace = struct.unpack('>IIBBBBB', chunk)
            if depth != 8 or interlace != 0 or color_type not in (2, 6):
                raise ValueError('unexpected PNG format')
            channels = 4 if color_type == 6 else 3
        elif kind == b'IDAT':
            idat += chunk
        pos += 12 + length
    raw, bpp = zlib.decompress(idat), channels
    stride = width * bpp
    pixels, previous = bytearray(), bytearray(stride)
    for y in range(height):
        start = y * (stride + 1)
        kind, line = raw[start], bytearray(raw[start + 1:start + 1 + stride])
        for i in range(stride):
            left = line[i - bpp] if i >= bpp else 0
            up = previous[i]
            up_left = previous[i - bpp] if i >= bpp else 0
            if kind == 1:
                line[i] = (line[i] + left) & 255
            elif kind == 2:
                line[i] = (line[i] + up) & 255
            elif kind == 3:
                line[i] = (line[i] + (left + up) // 2) & 255
            elif kind == 4:
                p = left + up - up_left
                pa, pb, pc = abs(p - left), abs(p - up), abs(p - up_left)
                line[i] = (line[i] + (left if pa <= pb and pa <= pc else up if pb <= pc else up_left)) & 255
        if channels == 4:
            pixels += line
        else:
            for x in range(width):
                pixels += line[x * 3:x * 3 + 3] + b'\xff'
        previous = line
    return pixels


def luminance(rgb):
    def channel(c):
        c = c / 255
        return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = (channel(c) for c in rgb)
    return 0.2126 * r + 0.7152 * g + 0.0722 * b


SURFACE_LUMINANCE = luminance(DARK_SURFACE)


def analyse(svg_file):
    """(is dark, average saturation of the dark pixels)"""
    png = subprocess.run(['rsvg-convert', '-w', str(SIZE), '-h', str(SIZE), str(svg_file)],
                         capture_output=True, check=True).stdout
    pixels = decode_png(png)
    visible = dark = 0
    saturation = 0.0
    for i in range(0, len(pixels), 4):
        alpha = pixels[i + 3] / 255
        if alpha < 0.25:
            continue
        visible += 1
        color = tuple(pixels[i + c] * alpha + DARK_SURFACE[c] * (1 - alpha) for c in range(3))
        if (luminance(color) + 0.05) / (SURFACE_LUMINANCE + 0.05) < MIN_CONTRAST:
            dark += 1
            own = pixels[i:i + 3]
            saturation += (max(own) - min(own)) / max(own) if max(own) else 0
    return visible > 0 and dark / visible >= DARK_SHARE, saturation / dark if dark else 0.0


def parse_color(value):
    value = value.strip().lower()
    if value in ('none', 'transparent'):
        return None
    if value in ('black', 'currentcolor'):
        return (0, 0, 0)
    if value == 'white':
        return (255, 255, 255)
    m = re.fullmatch(r'#([0-9a-f]{3})', value)
    if m:
        return tuple(int(c * 2, 16) for c in m.group(1))
    m = re.fullmatch(r'#([0-9a-f]{6})', value)
    if m:
        return tuple(int(m.group(1)[i:i + 2], 16) for i in (0, 2, 4))
    m = re.fullmatch(r'rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)', value)
    if m:
        return tuple(int(c) for c in m.groups())
    return 'other'


def style_value(element, name):
    m = re.search(r'(?:^|;)\s*' + name + r'\s*:\s*([^;]+)', element.get('style', ''))
    return m.group(1).strip() if m else element.get(name)


def is_dark_color(value):
    color = parse_color(value)
    return isinstance(color, tuple) and luminance(color) < MONOCHROME_MAX_LUMINANCE


def is_monochrome(svg_file):
    """Every visible fill and stroke is black or near black (SVG default fill: black)."""
    try:
        root = ET.parse(svg_file).getroot()
    except ET.ParseError:
        return False
    colors, refused = [], []

    def walk(element, fill, stroke):
        tag = element.tag.rsplit('}', 1)[-1]
        if tag in SKIPPED:
            return
        if tag in NOT_MONOCHROME:
            refused.append(tag)
            return
        value = style_value(element, 'fill')
        fill = value if value is not None else fill
        value = style_value(element, 'stroke')
        stroke = value if value is not None else stroke
        if tag in SHAPES:
            for value in (fill, stroke):
                if value is not None and parse_color(value) is not None:
                    colors.append(value)
        for child in element:
            walk(child, fill, stroke)

    walk(root, 'black', None)
    return not refused and colors != [] and all(is_dark_color(c) for c in colors)


def to_current_color(svg):
    """Dark fill and stroke colours become currentColor; the default fill too.

    A "color" attribute or declaration sets the value of currentColor itself (Inkscape writes
    color="#000000"): it is removed, so the icon takes the text colour.
    """
    def attribute(m):
        return f'{m.group(1)}="currentColor"' if is_dark_color(m.group(2)) else m.group(0)

    def style(m):
        def declaration(d):
            return f'{d.group(1)}:currentColor' if is_dark_color(d.group(2)) else d.group(0)
        return 'style="' + re.sub(r'(fill|stroke)\s*:\s*([^;"]+)', declaration, m.group(1)) + '"'

    svg = re.sub(r'\scolor="[^"]*"', '', svg)
    svg = re.sub(r'(?<=[";])\s*color\s*:\s*[^;"]*;?', '', svg)
    svg = re.sub(r'\b(fill|stroke)="([^"]*)"', attribute, svg)
    svg = re.sub(r'style="([^"]*)"', style, svg)
    root = re.search(r'<svg\b[^>]*>', svg).group(0)
    if not re.search(r'\sfill="', root):
        svg = svg.replace(root, root[:-1].rstrip('/').rstrip() + ' fill="currentColor">', 1)
    return svg


def symbol(identifier, svg):
    """<symbol> of the sprite: root attributes kept on a group, ids prefixed by the identifier."""
    svg = re.sub(r'<\?xml.*?\?>|<!DOCTYPE[^>]*>|<!--.*?-->', '', svg, flags=re.S)
    svg = re.sub(r'<metadata\b.*?</metadata>|<title\b.*?</title>|<desc\b.*?</desc>', '', svg, flags=re.S)
    svg = re.sub(r'<(sodipodi|inkscape):[^>]*?/>|<(sodipodi|inkscape):(\w+)\b.*?</\2:\3>', '', svg, flags=re.S)
    svg = re.sub(r'\s(?!xlink:)[a-zA-Z]+:[a-zA-Z-]+="[^"]*"', '', svg)  # inkscape:, sodipodi:, xml:space...
    m = re.search(r'<svg\b([^>]*)>(.*)</svg>', svg, flags=re.S)
    attributes, content = dict(re.findall(r'([\w:-]+)="([^"]*)"', m.group(1))), m.group(2).strip()
    view_box = attributes.get('viewBox')
    if not view_box:
        width = re.sub(r'[^\d.]', '', attributes.get('width', '16')) or '16'
        height = re.sub(r'[^\d.]', '', attributes.get('height', '16')) or '16'
        view_box = f'0 0 {width} {height}'
    content = re.sub(r'\bid="([^"]+)"', lambda i: f'id="{identifier}-{i.group(1)}"', content)
    content = re.sub(r'url\(#([^)]+)\)', lambda i: f'url(#{identifier}-{i.group(1)})', content)
    content = re.sub(r'href="#([^"]+)"', lambda i: f'href="#{identifier}-{i.group(1)}"', content)
    group = ''.join(f' {name}="{attributes[name]}"' for name in GROUP_ATTRIBUTES if name in attributes)
    return f'<symbol id="{identifier}" viewBox="{view_box}"><g{group}>{content}</g></symbol>'


def main():
    if shutil.which('rsvg-convert') is None:
        sys.exit('rsvg-convert is needed (brew install librsvg, apt install librsvg2-bin)')
    icons = re.findall(r"'([a-z0-9_-]+)'\s*=>\s*'([^']+\.svg)'", ICONS_PHP.read_text())
    icons = [(identifier, ICONS_DIR / file) for identifier, file in icons if (ICONS_DIR / file).is_file()]

    # 1. Monochrome icons drawn with currentColor
    monochrome = [(identifier, file) for identifier, file in icons if is_monochrome(file)]
    for _, file in monochrome:
        svg = file.read_text()
        converted = to_current_color(svg)
        if converted != svg:
            file.write_text(converted)

    # Two-tone icons: already drawn with currentColor, kept as they are
    names = {identifier for identifier, _ in monochrome}
    monochrome += [(identifier, file) for identifier, file in icons
                   if identifier not in names and 'currentcolor' in file.read_text().lower()]

    # 2. Sprite and list of the monochrome icons
    SPRITE.parent.mkdir(exist_ok=True)
    symbols = '\n'.join(symbol(identifier, file.read_text()) for identifier, file in monochrome)
    SPRITE.write_text('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">\n'
                      f'<!-- Generated by Build/build-icons.py: do not edit by hand. -->\n{symbols}\n</svg>\n')
    ET.parse(SPRITE)  # the sprite must be valid XML
    MONOCHROME_PHP.write_text("<?php\n\n/**\n * Generated by Build/build-icons.py: do not edit by hand.\n"
                              " * Icons drawn with currentColor, rendered from Resources/Public/Icons/sprites/monochrome.svg\n"
                              " * by the Core SvgSpriteIconProvider (see Configuration/Icons.php).\n */\n\nreturn [\n"
                              + ''.join(f"    '{identifier}',\n" for identifier, _ in monochrome) + "];\n")

    # 3. Light plate behind the other dark icons in the dark theme
    names = {identifier for identifier, _ in monochrome} | NO_PLATE
    halo, plate, treatment = [], [], {}
    for identifier, file in icons:
        if identifier in names:
            continue
        dark, saturation = analyse(file)
        if dark:
            folder = file.relative_to(ICONS_DIR).as_posix().startswith(HALO_FOLDERS)
            treatment[identifier] = 'halo' if folder or identifier in HALO or saturation >= MIN_SATURATION else 'plate'
    # The "-h" (hidden in menu, 50% opacity) and "-s" (shortcut) variants get the treatment of their
    # icon, so a page keeps the same look when it is hidden in menu; a variant whose icon is
    # drawn with currentColor keeps its own analysis (earth-s)
    registered = {identifier for identifier, _ in icons}
    for identifier in list(treatment):
        base = re.sub(r'-[hs]$', '', identifier)
        if base != identifier and base in registered and base not in names:
            if base in treatment:
                treatment[identifier] = treatment[base]
            else:
                del treatment[identifier]
    halo = [identifier for identifier, kind in treatment.items() if kind == 'halo']
    plate = [identifier for identifier, kind in treatment.items() if kind == 'plate']

    def selectors(identifiers):
        return ',\n'.join(f'[data-identifier="{i}"],[identifier="{i}"]' for i in sorted(set(identifiers)))

    DARK_CSS.write_text(f"""/*
 * Generated by Build/build-icons.py: do not edit by hand.
 *
 * TYPO3 v13 dark theme, for the icons of this extension that are mostly dark and keep their
 * colours, wherever they are shown (page tree, Page Tree Icons module, page properties).
 * Monochrome icons follow the text colour instead (currentColor).
 * light-dark() keeps them unchanged in the light theme.
 * Server-rendered icons carry data-identifier, <typo3-backend-icon> elements carry identifier.
 */

/* {len(halo)} coloured icons (folders, pages...): thin light halo along the outline */
:is(
{selectors(halo)}
) {{
    filter: drop-shadow(0 0 .5px light-dark(transparent, rgba(236, 236, 236, .9)))
        drop-shadow(0 0 .5px light-dark(transparent, rgba(236, 236, 236, .9)));
}}

/* {len(plate)} icons with black or grey details (logos): light plate, drawn by box-shadow
   without moving the layout */
.icon-size-medium, .icon-size-large, .icon-size-mega,
typo3-backend-icon:is([size="medium"], [size="large"], [size="mega"]) {{
    --rticon-plate-spread: 4px;
}}

:is(
{selectors(plate)}
) {{
    background-color: light-dark(transparent, #ececec);
    box-shadow: 0 0 0 var(--rticon-plate-spread, 2px) light-dark(transparent, #ececec);
    border-radius: 3px;
}}
""")

    print(f'{len(monochrome)} monochrome icons (currentColor, sprite), {len(halo)} dark icons with a halo, '
          f'{len(plate)} with a plate, '
          f'{len(icons)} icons in all')


if __name__ == '__main__':
    main()
