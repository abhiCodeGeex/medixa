"""Draws the Medixa app icon and splash images from the website logo (public/images/medixa/icon.svg).

Run from mobile-app/:  python tool/brand_assets.py
Then:                  flutter pub run flutter_launcher_icons
                       dart run flutter_native_splash:create

The logo is the 64x64 SVG: a gradient circle (#18C3DE -> #0B6FE0 -> #0A3FA8), a white cross,
and a blue "i" (dot + rounded bar). It is redrawn here at high resolution because the website only
has a 512 px PNG and store icons need 1024 px.
"""
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont

OUT = Path(__file__).resolve().parent.parent / 'assets' / 'brand'
SS = 4  # supersampling for smooth edges

STOPS = [(0.0, (0x18, 0xC3, 0xDE)), (0.55, (0x0B, 0x6F, 0xE0)), (1.0, (0x0A, 0x3F, 0xA8))]
NAVY = (0x10, 0x2C, 0x3F)
BRAND_DARK = (0x0A, 0x3F, 0xA8)
BRAND_TEAL = (0x14, 0xB8, 0xC4)
BG = (0xF5, 0xF9, 0xFC)


def gradient(t: float) -> tuple:
    for (t0, c0), (t1, c1) in zip(STOPS, STOPS[1:]):
        if t <= t1:
            f = (t - t0) / (t1 - t0)
            return tuple(round(a + (b - a) * f) for a, b in zip(c0, c1))
    return STOPS[-1][1]


def logo(size: int, circle: bool = True) -> Image.Image:
    """The Medixa mark on a transparent square of `size` px (64 SVG units = whole square)."""
    s = size * SS
    u = s / 64.0
    img = Image.new('RGBA', (s, s), (0, 0, 0, 0))

    if circle:
        # Diagonal gradient (x1=0,y1=0 -> x2=1,y2=1), clipped to the r=30 circle.
        grad = Image.new('RGBA', (s, s))
        px = grad.load()
        for y in range(s):
            for x in range(s):
                px[x, y] = gradient((x + y) / (2 * (s - 1))) + (255,)
        mask = Image.new('L', (s, s), 0)
        ImageDraw.Draw(mask).ellipse([2 * u, 2 * u, 62 * u, 62 * u], fill=255)
        img.paste(grad, (0, 0), mask)

    d = ImageDraw.Draw(img)
    white = (255, 255, 255, 255)
    # Cross: vertical bar 25..39 x 12..52, horizontal bar 12..52 x 25..39, with the SVG's 1-unit rounded stroke.
    r = 1.2 * u
    d.rounded_rectangle([24 * u, 11 * u, 40 * u, 53 * u], radius=r, fill=white)
    d.rounded_rectangle([11 * u, 24 * u, 53 * u, 40 * u], radius=r, fill=white)
    # The "i": dot (r 3.6 at 32,24) and bar (28.6,30 6.8x16, rx 3.4).
    d.ellipse([(32 - 3.6) * u, (24 - 3.6) * u, (32 + 3.6) * u, (24 + 3.6) * u], fill=(0x0B, 0x6F, 0xE0, 255))
    d.rounded_rectangle([28.6 * u, 30 * u, 35.4 * u, 46 * u], radius=3.4 * u, fill=(0x0B, 0x52, 0xCC, 255))

    return img.resize((size, size), Image.LANCZOS)


def on_canvas(mark: Image.Image, canvas: int, fill=None) -> Image.Image:
    out = Image.new('RGBA', (canvas, canvas), fill + (255,) if fill else (0, 0, 0, 0))
    off = (canvas - mark.width) // 2
    out.alpha_composite(mark, (off, off))
    return out


def wordmark(height: int) -> Image.Image:
    """'Medixa' in the website colours (Med dark blue, ixa teal) with the tagline underneath."""
    big = ImageFont.truetype('C:/Windows/Fonts/segoeuib.ttf', int(height * 0.62))
    small = ImageFont.truetype('C:/Windows/Fonts/segoeui.ttf', int(height * 0.2))
    tag = 'Trusted information. Healthier lives.'
    w_med = big.getlength('Med')
    w_total = w_med + big.getlength('ixa')
    w_tag = small.getlength(tag)
    width = int(max(w_total, w_tag)) + 8
    img = Image.new('RGBA', (width, height), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    x0 = (width - w_total) / 2
    d.text((x0, 0), 'Med', font=big, fill=BRAND_DARK + (255,))
    d.text((x0 + w_med, 0), 'ixa', font=big, fill=BRAND_TEAL + (255,))
    d.text(((width - w_tag) / 2, height * 0.74), tag, font=small, fill=(0x5F, 0x73, 0x83, 255))
    return img


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)

    # Launcher icon: full mark, 1024 px. iOS removes alpha, so it gets a white background there.
    logo(1024).save(OUT / 'icon.png')

    # Android adaptive icon: the mark fills ~62% of a 1024 canvas (inside the 66% safe zone) on white.
    on_canvas(logo(640), 1024).save(OUT / 'icon_foreground.png')

    # Splash: the mark alone (the splash tools centre it on the background colour).
    on_canvas(logo(640), 960).save(OUT / 'splash.png')
    # Android 12+ splash icon: must fit a circle of 2/3 of the image -> mark at ~60%.
    on_canvas(logo(600), 960).save(OUT / 'splash_android12.png')
    # Wordmark shown at the bottom of the splash.
    wordmark(240).save(OUT / 'splash_branding.png')

    # Logo used inside the app (login screen).
    logo(512).save(OUT / 'logo.png')
    print('wrote', sorted(p.name for p in OUT.iterdir()))


if __name__ == '__main__':
    main()
