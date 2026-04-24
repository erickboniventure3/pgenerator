"""
WISEWORDS Main Generator
Orchestrates: quote generation → image creation → social media posting → history logging.
Run directly:  python generator.py
Run via PHP:   exec("python generator.py")
"""

import os
import sys
import json
import logging
from datetime import datetime
from pathlib import Path

# Ensure sibling modules can be imported when called from another directory
sys.path.insert(0, str(Path(__file__).parent))

from quote_generator import generate_quote
from image_generator import generate_image
from social_poster import post_to_facebook, post_to_instagram

SCRIPT_DIR   = Path(__file__).parent
BASE_DIR     = SCRIPT_DIR.parent
CONFIG_FILE  = BASE_DIR / "data" / "config.json"
HISTORY_FILE = BASE_DIR / "data" / "history.json"
LOGS_DIR     = BASE_DIR / "logs"


# ── Helpers ───────────────────────────────────────────────────────────────────

def _load_config() -> dict:
    if not CONFIG_FILE.exists():
        raise FileNotFoundError(f"Config not found: {CONFIG_FILE}")
    with open(CONFIG_FILE, encoding="utf-8") as f:
        return json.load(f)


def _save_history(entry: dict) -> None:
    history = []
    if HISTORY_FILE.exists():
        with open(HISTORY_FILE, encoding="utf-8") as f:
            try:
                history = json.load(f)
            except json.JSONDecodeError:
                history = []
    history.insert(0, entry)
    with open(HISTORY_FILE, "w", encoding="utf-8") as f:
        json.dump(history[:200], f, indent=2, ensure_ascii=False)


def _setup_logging() -> logging.Logger:
    LOGS_DIR.mkdir(parents=True, exist_ok=True)
    log_file = LOGS_DIR / f"generator_{datetime.now().strftime('%Y%m')}.log"
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s  %(levelname)-8s %(message)s",
        handlers=[
            logging.FileHandler(str(log_file), encoding="utf-8"),
            logging.StreamHandler(sys.stdout),
        ],
    )
    return logging.getLogger("wisewords")


# ── Main flow ─────────────────────────────────────────────────────────────────

def run() -> bool:
    logger = _setup_logging()
    logger.info("=" * 60)
    logger.info("WISEWORDS post generation started")

    config = _load_config()
    post_id = datetime.now().strftime("%Y%m%d_%H%M%S")
    history_entry: dict = {"id": post_id, "date": datetime.now().isoformat()}

    try:
        # ── 1. Generate quote ─────────────────────────────────────────────────
        logger.info("Generating AI quote …")
        quote_data = generate_quote(config)
        logger.info(f"Quote: {quote_data['quote'][:80]} …")
        history_entry.update({
            "quote":    quote_data["quote"],
            "caption":  quote_data["caption"],
            "hashtags": quote_data["hashtags"],
            "theme":    quote_data.get("theme", ""),
        })

        # ── 2. Generate image ─────────────────────────────────────────────────
        logger.info("Generating post image …")
        image_path = generate_image(quote_data, config)
        logger.info(f"Image saved: {image_path}")
        history_entry["image"] = Path(image_path).name

        # ── 3. Post to social media ───────────────────────────────────────────
        platforms = config.get("post", {}).get("platforms", [])
        results: dict = {}

        if "facebook" in platforms:
            try:
                fb_id = post_to_facebook(image_path, quote_data, config)
                results["facebook"] = {"success": True, "id": fb_id}
                logger.info(f"Facebook posted — ID: {fb_id}")
            except Exception as exc:
                results["facebook"] = {"success": False, "error": str(exc)}
                logger.error(f"Facebook failed: {exc}")

        if "instagram" in platforms:
            try:
                ig_id = post_to_instagram(image_path, quote_data, config)
                results["instagram"] = {"success": True, "id": ig_id}
                logger.info(f"Instagram posted — ID: {ig_id}")
            except Exception as exc:
                results["instagram"] = {"success": False, "error": str(exc)}
                logger.error(f"Instagram failed: {exc}")

        history_entry["platforms"] = results
        history_entry["status"] = "success"
        _save_history(history_entry)

        logger.info("Post generation completed successfully.")
        print(json.dumps({"success": True, "data": history_entry}, ensure_ascii=False))
        return True

    except Exception as exc:
        logger.error(f"Fatal error: {exc}", exc_info=True)
        history_entry["status"] = "error"
        history_entry["error"] = str(exc)
        _save_history(history_entry)
        print(json.dumps({"success": False, "error": str(exc)}, ensure_ascii=False))
        return False


if __name__ == "__main__":
    sys.exit(0 if run() else 1)
