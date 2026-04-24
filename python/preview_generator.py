"""
WISEWORDS Preview Generator
Generates a local preview image without calling OpenAI or posting to social media.
"""

import json
import random
import sys
from datetime import datetime
from pathlib import Path

sys.path.insert(0, str(Path(__file__).parent))

from image_generator import generate_image

SCRIPT_DIR = Path(__file__).parent
BASE_DIR = SCRIPT_DIR.parent
CONFIG_FILE = BASE_DIR / "data" / "config.json"

SAMPLE_QUOTES = [
    {
        "quote": "Healing is not about becoming someone new, but about returning to who you were before the world became too loud.",
        "caption": "Be gentle with yourself today. Your peace is progress, even when it is quiet.",
        "theme": "healing",
    },
    {
        "quote": "You do not have to solve everything tonight; rest is also a form of courage.",
        "caption": "Take one deep breath and release what your heart is carrying. Tomorrow can be lighter.",
        "theme": "rest",
    },
    {
        "quote": "Even on heavy days, your heart is still learning how to bloom.",
        "caption": "Growth is not always visible. Trust the small shifts happening within you.",
        "theme": "growth",
    },
    {
        "quote": "Your worth does not shrink on the days you feel uncertain.",
        "caption": "You are still enough while you heal, while you pause, and while you begin again.",
        "theme": "selflove",
    },
    {
        "quote": "Peace begins the moment you stop arguing with your own pace.",
        "caption": "Move gently. Your timeline is valid, and your healing does not need permission.",
        "theme": "peace",
    },
]


def _load_config() -> dict:
    if not CONFIG_FILE.exists():
        raise FileNotFoundError(f"Config not found: {CONFIG_FILE}")
    with open(CONFIG_FILE, encoding="utf-8") as f:
        return json.load(f)


def _load_payload_from_stdin() -> dict:
    if sys.stdin is None or sys.stdin.closed or sys.stdin.isatty():
        return {}

    raw = sys.stdin.read().strip()
    if not raw:
        return {}
    try:
        data = json.loads(raw)
        return data if isinstance(data, dict) else {}
    except json.JSONDecodeError:
        return {}


def run() -> bool:
    try:
        config = _load_config()
        payload = _load_payload_from_stdin()
        quote_data = random.choice(SAMPLE_QUOTES).copy()

        custom_quote = str(payload.get("quote", "")).strip()
        custom_caption = str(payload.get("caption", "")).strip()
        if custom_quote:
            quote_data["quote"] = custom_quote
            quote_data["theme"] = "custom"
        if custom_caption:
            quote_data["caption"] = custom_caption

        hashtags = config.get("post", {}).get(
            "hashtags",
            "#MentalHealth #Healing #SelfLove #WISEWORDS",
        )
        quote_data["hashtags"] = hashtags
        quote_data["full_caption"] = f"{quote_data['caption']}\n\n{hashtags}"

        image_path = generate_image(quote_data, config)
        entry = {
            "id": datetime.now().strftime("preview_%Y%m%d_%H%M%S"),
            "date": datetime.now().isoformat(),
            "quote": quote_data["quote"],
            "caption": quote_data["caption"],
            "hashtags": hashtags,
            "theme": quote_data.get("theme", "healing"),
            "image": Path(image_path).name,
            "platforms": {},
            "status": "preview",
            "preview": True,
        }
        print(json.dumps({"success": True, "data": entry}, ensure_ascii=False))
        return True
    except Exception as exc:
        print(json.dumps({"success": False, "error": str(exc)}, ensure_ascii=False))
        return False


if __name__ == "__main__":
    sys.exit(0 if run() else 1)
