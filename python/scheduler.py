"""
WISEWORDS Scheduler
Runs the generator every day at the configured time.

Usage:
  python scheduler.py            # Start scheduler (blocking)
  python scheduler.py --run-now  # Run immediately, then keep scheduling
"""

import sys
import json
import logging
import schedule
import time
from datetime import datetime
from pathlib import Path

SCRIPT_DIR  = Path(__file__).parent
BASE_DIR    = SCRIPT_DIR.parent
CONFIG_FILE = BASE_DIR / "data" / "config.json"

sys.path.insert(0, str(SCRIPT_DIR))
import generator


def _load_config() -> dict:
    with open(CONFIG_FILE, encoding="utf-8") as f:
        return json.load(f)


def _run_job() -> None:
    logging.info(f"Scheduled job triggered at {datetime.now().isoformat()}")
    generator.run()


def main() -> None:
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s  %(levelname)-8s %(message)s",
        handlers=[logging.StreamHandler(sys.stdout)],
    )
    logger = logging.getLogger("scheduler")

    config = _load_config()
    sched_cfg = config.get("schedule", {})
    post_time = sched_cfg.get("time", "09:00")
    enabled   = sched_cfg.get("enabled", True)

    if not enabled:
        logger.info("Scheduler is disabled in config.json — exiting.")
        return

    logger.info(f"WISEWORDS Scheduler started. Daily post time: {post_time} UTC")

    schedule.every().day.at(post_time).do(_run_job)

    # Optional: run immediately on first launch
    if "--run-now" in sys.argv:
        logger.info("--run-now flag detected — running immediately …")
        _run_job()

    # Keep the process alive
    while True:
        schedule.run_pending()
        time.sleep(30)


if __name__ == "__main__":
    main()
