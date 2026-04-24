"""
WISEWORDS Image Generator
Creates beautiful 1080×1080 social-media-ready images using Pillow.
"""

import os
import random
from datetime import datetime
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

# ── Constants ──────────────────────────────────────────────────────────────────
IMG_SIZE = 1080

THEMES = {
    "calm_blue": {
        "bg_start": (30, 70, 160),
        "bg_end": (90, 170, 240),
        "title_color": (255, 255, 255),
        "quote_color": (230, 245, 255),
        "accent_color": (150, 210, 240),
        "shadow_color": (0, 20, 80),
    },
    "healing_purple": {
        "bg_start": (65, 0, 120),
        "bg_end": (175, 130, 215),
        "title_color": (255, 255, 255),
        "quote_color": (250, 235, 255),
        "accent_color": (195, 155, 215),
        "shadow_color": (30, 0, 60),
    },
    "warm_sunrise": {
        "bg_start": (200, 70, 50),
        "bg_end": (255, 210, 120),
        "title_color": (255, 255, 255),
        "quote_color": (255, 250, 235),
        "accent_color": (255, 195, 90),
        "shadow_color": (80, 20, 0),
    },
    "mint_peace": {
        "bg_start": (0, 110, 110),
        "bg_end": (120, 230, 190),
        "title_color": (255, 255, 255),
        "quote_color": (235, 255, 248),
        "accent_color": (120, 230, 190),
        "shadow_color": (0, 40, 40),
    },
    "rose_love": {
        "bg_start": (175, 20, 85),
        "bg_end": (255, 185, 200),
        "title_color": (255, 255, 255),
        "quote_color": (255, 238, 245),
        "accent_color": (255, 175, 190),
        "shadow_color": (70, 0, 35),
    },
    "golden_hope": {
        "bg_start": (160, 110, 0),
        "bg_end": (255, 240, 180),
        "title_color": (70, 35, 0),
        "quote_color": (55, 30, 0),
        "accent_color": (210, 160, 20),
        "shadow_color": (100, 70, 0),
    },
    "deep_ocean": {
        "bg_start": (0, 25, 55),
        "bg_end": (50, 125, 175),
        "title_color": (160, 215, 240),
        "quote_color": (215, 248, 255),
        "accent_color": (90, 175, 220),
        "shadow_color": (0, 10, 25),
    },
    "lavender_calm": {
        "bg_start": (90, 60, 150),
        "bg_end": (210, 195, 240),
        "title_color": (255, 255, 255),
        "quote_color": (248, 245, 255),
        "accent_color": (200, 185, 235),
        "shadow_color": (40, 20, 80),
    },
}


# ── Font loading ───────────────────────────────────────────────────────────────

def _load_font(fonts_dir: str, size: int, bold: bool = False) -> ImageFont.FreeTypeFont:
    """Try preferred fonts in order, fall back to Pillow's default."""
    candidates = []
    if bold:
        candidates = [
            os.path.join(fonts_dir, "PlayfairDisplay-Bold.ttf"),
            os.path.join(fonts_dir, "Raleway-Bold.ttf"),
            os.path.join(fonts_dir, "Lora-Bold.ttf"),
            r"C:\Windows\Fonts\georgiab.ttf",
            r"C:\Windows\Fonts\arialbd.ttf",
            r"C:\Windows\Fonts\calibrib.ttf",
            r"C:\Windows\Fonts\trebucbd.ttf",
        ]
    else:
        candidates = [
            os.path.join(fonts_dir, "PlayfairDisplay-Regular.ttf"),
            os.path.join(fonts_dir, "Lora-Regular.ttf"),
            os.path.join(fonts_dir, "Raleway-Regular.ttf"),
            r"C:\Windows\Fonts\georgia.ttf",
            r"C:\Windows\Fonts\arial.ttf",
            r"C:\Windows\Fonts\calibri.ttf",
            r"C:\Windows\Fonts\trebuc.ttf",
        ]

    for path in candidates:
        if os.path.exists(path):
            try:
                return ImageFont.truetype(path, size)
            except (IOError, OSError):
                continue

    # Absolute fallback — Pillow's built-in bitmap font (no size param)
    return ImageFont.load_default()


# ── Background ─────────────────────────────────────────────────────────────────

def _make_gradient(width: int, height: int, c1: tuple, c2: tuple) -> Image.Image:
    """Diagonal gradient from c1 (top-left) to c2 (bottom-right)."""
    img = Image.new("RGB", (width, height))
    pixels = img.load()
    denom = width + height
    for y in range(height):
        for x in range(width):
            t = (x + y) / denom
            r = int(c1[0] + (c2[0] - c1[0]) * t)
            g = int(c1[1] + (c2[1] - c1[1]) * t)
            b = int(c1[2] + (c2[2] - c1[2]) * t)
            pixels[x, y] = (r, g, b)
    return img


# ── Decorative layer ───────────────────────────────────────────────────────────

def _add_decoration(img: Image.Image, theme: dict) -> Image.Image:
    """Overlay soft geometric accents on top of the gradient."""
    overlay = Image.new("RGBA", img.size, (0, 0, 0, 0))
    draw = ImageDraw.Draw(overlay)
    w, h = img.size
    ac = theme["accent_color"]

    # Soft large circles in opposing corners
    draw.ellipse((-120, -120, 360, 360), fill=(*ac, 28))
    draw.ellipse((w - 340, h - 340, w + 120, h + 120), fill=(*ac, 28))

    # Thin decorative lines — top-left cluster
    for i, offset in enumerate([0, 10, 18]):
        alpha = 160 - i * 40
        draw.line([(75, 82 + offset), (380 - i * 30, 82 + offset)],
                  fill=(*ac, alpha), width=1)

    # Thin decorative lines — bottom-right cluster
    for i, offset in enumerate([0, 10, 18]):
        alpha = 160 - i * 40
        draw.line([(w - 380 + i * 30, h - 82 - offset), (w - 75, h - 82 - offset)],
                  fill=(*ac, alpha), width=1)

    # Small dot row — left mid
    for i in range(5):
        cx = 52 + i * 16
        cy = h // 2
        draw.ellipse((cx - 3, cy - 3, cx + 3, cy + 3), fill=(*ac, 110))

    # Small dot row — right mid
    for i in range(5):
        cx = w - 52 - i * 16
        cy = h // 2
        draw.ellipse((cx - 3, cy - 3, cx + 3, cy + 3), fill=(*ac, 110))

    return Image.alpha_composite(img.convert("RGBA"), overlay)


# ── Text helpers ───────────────────────────────────────────────────────────────

def _text_width(text: str, font: ImageFont.FreeTypeFont) -> int:
    bbox = font.getbbox(text)
    return bbox[2] - bbox[0]


def _text_height(font: ImageFont.FreeTypeFont) -> int:
    bbox = font.getbbox("Ag")
    return bbox[3] - bbox[1]


def _wrap_text(text: str, font: ImageFont.FreeTypeFont, max_width: int) -> list:
    """Word-wrap text to fit within max_width pixels."""
    words = text.split()
    lines, current = [], []
    for word in words:
        test = " ".join(current + [word])
        if _text_width(test, font) <= max_width:
            current.append(word)
        else:
            if current:
                lines.append(" ".join(current))
            current = [word]
    if current:
        lines.append(" ".join(current))
    return lines


def _draw_text_with_shadow(
    draw: ImageDraw.ImageDraw,
    xy: tuple,
    text: str,
    font: ImageFont.FreeTypeFont,
    fill: tuple,
    shadow: tuple,
    shadow_offset: int = 3,
):
    """Draw text with a subtle drop shadow."""
    sx, sy = xy[0] + shadow_offset, xy[1] + shadow_offset
    draw.text((sx, sy), text, font=font, fill=(*shadow, 70))
    draw.text(xy, text, font=font, fill=fill)


# ── Main generator ─────────────────────────────────────────────────────────────

def generate_image(quote_data: dict, config: dict) -> str:
    """
    Generate a 1080×1080 post image and return its absolute file path.
    """
    # ── Paths ──────────────────────────────────────────────────────────────────
    script_dir = Path(__file__).parent
    raw_out = config.get("paths", {}).get("output_dir", "../output/posts")
    raw_fonts = config.get("paths", {}).get("fonts_dir", "../assets/fonts")

    output_dir = Path(raw_out) if Path(raw_out).is_absolute() else script_dir / raw_out
    fonts_dir = raw_fonts if Path(raw_fonts).is_absolute() else str(script_dir / raw_fonts)
    output_dir.mkdir(parents=True, exist_ok=True)

    # ── Theme selection ────────────────────────────────────────────────────────
    setting = config.get("post", {}).get("image_theme", "random")
    theme_name = random.choice(list(THEMES.keys())) if setting not in THEMES else setting
    theme = THEMES[theme_name]

    # ── Build canvas ───────────────────────────────────────────────────────────
    img = _make_gradient(IMG_SIZE, IMG_SIZE, theme["bg_start"], theme["bg_end"])
    img = _add_decoration(img, theme)
    draw = ImageDraw.Draw(img)

    w, h = img.size

    # ── Fonts ──────────────────────────────────────────────────────────────────
    title_font   = _load_font(fonts_dir, 80, bold=True)
    quote_font   = _load_font(fonts_dir, 48, bold=False)
    theme_font   = _load_font(fonts_dir, 30, bold=False)
    date_font    = _load_font(fonts_dir, 26, bold=False)

    tc = (*theme["title_color"], 255)
    qc = (*theme["quote_color"], 255)
    sc = theme["shadow_color"]
    ac = theme["accent_color"]

    # ── Title: #WISEWORDS ─────────────────────────────────────────────────────
    title_text = "#WISEWORDS"
    title_w = _text_width(title_text, title_font)
    title_x = (w - title_w) // 2
    title_y = 105
    _draw_text_with_shadow(draw, (title_x, title_y), title_text,
                           title_font, tc, sc, shadow_offset=4)

    # Underline decoration
    underline_y = title_y + _text_height(title_font) + 18
    draw.line([(w // 2 - 120, underline_y), (w // 2 + 120, underline_y)],
              fill=(*ac, 220), width=2)
    draw.line([(w // 2 - 70, underline_y + 9), (w // 2 + 70, underline_y + 9)],
              fill=(*ac, 120), width=1)

    # ── Quote text ─────────────────────────────────────────────────────────────
    raw_quote = quote_data.get("quote", "")
    quoted = f'\u201c{raw_quote}\u201d'        # Unicode curly quotes
    margin_x = int(w * 0.10)
    max_text_w = w - 2 * margin_x

    lines = _wrap_text(quoted, quote_font, max_text_w)
    line_h = _text_height(quote_font) + 22
    total_text_h = len(lines) * line_h

    # Vertically centre between underline and separator
    content_top = underline_y + 60
    content_bot = h - 220
    quote_start_y = content_top + (content_bot - content_top - total_text_h) // 2
    quote_start_y = max(quote_start_y, content_top)

    for i, line in enumerate(lines):
        lw = _text_width(line, quote_font)
        lx = (w - lw) // 2
        ly = quote_start_y + i * line_h
        _draw_text_with_shadow(draw, (lx, ly), line, quote_font, qc, sc, shadow_offset=2)

    # ── Separator with diamond ─────────────────────────────────────────────────
    sep_y = quote_start_y + total_text_h + 45
    draw.line([(w // 2 - 100, sep_y), (w // 2 - 12, sep_y)], fill=(*ac, 200), width=2)
    draw.line([(w // 2 + 12, sep_y), (w // 2 + 100, sep_y)], fill=(*ac, 200), width=2)
    # Diamond
    d = 7
    cx, cy = w // 2, sep_y
    draw.polygon([(cx, cy - d), (cx + d, cy), (cx, cy + d), (cx - d, cy)],
                 fill=(*ac, 220))

    # ── Theme label ───────────────────────────────────────────────────────────
    theme_label = f"~ {quote_data.get('theme', 'Healing').title()} ~"
    tw = _text_width(theme_label, theme_font)
    draw.text(((w - tw) // 2, sep_y + 22), theme_label,
              font=theme_font, fill=(*theme["title_color"], 170))

    # ── Date stamp ────────────────────────────────────────────────────────────
    date_str = datetime.now().strftime("%B %d, %Y")
    dw = _text_width(date_str, date_font)
    draw.text(((w - dw) // 2, h - 72), date_str,
              font=date_font, fill=(*theme["title_color"], 140))

    # ── Save ──────────────────────────────────────────────────────────────────
    final = img.convert("RGB")
    ts = datetime.now().strftime("%Y%m%d_%H%M%S")
    filename = f"wisewords_{ts}.jpg"
    out_path = output_dir / filename
    final.save(str(out_path), "JPEG", quality=95, optimize=True)

    return str(out_path)
