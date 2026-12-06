"""Render the PWA icons from the SoleGlance logo (public/favicon.svg).

    python scripts/make_icons.py

Pillow cannot read SVG, so the logo's shapes are redrawn here: a filled
circle, a stroked path of cubic Bezier segments and a small accent dot, all
in the favicon's 48x48 coordinate system. Drawing happens at 8x and is then
downsampled for smooth edges.
"""

from __future__ import annotations

from pathlib import Path

from PIL import Image, ImageDraw

OUT = Path(__file__).resolve().parents[1] / "public" / "icons"
INDIGO, ACCENT, WHITE = (79, 70, 229, 255), (165, 180, 252, 255), (255, 255, 255, 255)

# "M14 27c3 5 8 7 13 6 6-1 9-5 8-9-1-3-4-4-8-4h-6c-3 0-5-2-4-5 1-4 6-6 11-4"
START = (14, 27)
SEGMENTS = [  # relative cubic segments (c1, c2, end); "h-6" is a straight line
    ((3, 5), (8, 7), (13, 6)),
    ((6, -1), (9, -5), (8, -9)),
    ((-1, -3), (-4, -4), (-8, -4)),
    ("h", -6),
    ((-3, 0), (-5, -2), (-4, -5)),
    ((1, -4), (6, -6), (11, -4)),
]


def path_points(steps: int = 40) -> list[tuple[float, float]]:
    x, y = START
    pts = [(x, y)]
    for seg in SEGMENTS:
        if seg[0] == "h":
            x += seg[1]
            pts.append((x, y))
            continue
        (a, b), (c, d), (e, f) = seg
        p0, p1, p2, p3 = (x, y), (x + a, y + b), (x + c, y + d), (x + e, y + f)
        for i in range(1, steps + 1):
            t = i / steps
            u = 1 - t
            pts.append((
                u**3 * p0[0] + 3 * u * u * t * p1[0] + 3 * u * t * t * p2[0] + t**3 * p3[0],
                u**3 * p0[1] + 3 * u * u * t * p1[1] + 3 * u * t * t * p2[1] + t**3 * p3[1],
            ))
        x, y = p3
    return pts


def logo(size: int, *, padding: float = 0.0, background=None, mono: bool = False) -> Image.Image:
    """The logo on a square canvas; padding is the fraction left empty on each side."""
    k = 8
    big = size * k
    img = Image.new("RGBA", (big, big), background or (0, 0, 0, 0))
    draw = ImageDraw.Draw(img)
    scale = big * (1 - 2 * padding) / 48
    off = big * padding

    def tx(p):
        return off + p[0] * scale, off + p[1] * scale

    def dot(c, r, fill):
        cx, cy = tx(c)
        draw.ellipse([cx - r * scale, cy - r * scale, cx + r * scale, cy + r * scale], fill=fill)

    stroke_color = WHITE
    if mono:  # notification badge: white glyph only, Android masks it to one colour
        stroke_color, accent = WHITE, WHITE
    else:
        dot((24, 24), 22, INDIGO)
        accent = ACCENT
    width = 3.5 * scale
    # A stroke with round caps and joins is the union of discs along the path;
    # sample densely (and fill straight runs) so the discs overlap.
    pts = [tx(p) for p in path_points()]
    r = width / 2
    for (x0, y0), (x1, y1) in zip(pts, pts[1:]):
        n = max(1, int(((x1 - x0) ** 2 + (y1 - y0) ** 2) ** 0.5 / (r / 4)))
        for i in range(n + 1):
            x, y = x0 + (x1 - x0) * i / n, y0 + (y1 - y0) * i / n
            draw.ellipse([x - r, y - r, x + r, y + r], fill=stroke_color)
    dot((35, 13), 3, accent)
    return img.resize((size, size), Image.LANCZOS)


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    for s in (192, 512):
        logo(s, padding=0.02).save(OUT / f"icon-{s}.png")
    # Maskable icons are cropped to a circle or squircle by the launcher: keep
    # the logo inside the central safe zone (80%) on a solid background.
    logo(512, padding=0.12, background=INDIGO).save(OUT / "maskable-512.png")
    logo(192, padding=0.12, background=INDIGO).save(OUT / "maskable-192.png")
    # iOS ignores transparency and the manifest: an opaque 180px touch icon.
    logo(180, padding=0.08, background=(255, 255, 255, 255)).convert("RGB").save(OUT / "apple-touch-icon.png")
    logo(96, padding=0.04, mono=True).save(OUT / "badge-96.png")
    print("wrote", ", ".join(sorted(p.name for p in OUT.glob("*.png"))))


if __name__ == "__main__":
    main()
