"""
WISEWORDS Social Media Poster
Posts generated images to Facebook Pages and Instagram Business accounts
via the official Meta Graph API.
"""

import requests
from pathlib import Path

GRAPH_API_VERSION = "v19.0"
GRAPH_BASE = f"https://graph.facebook.com/{GRAPH_API_VERSION}"


# ── Facebook ──────────────────────────────────────────────────────────────────

def post_to_facebook(image_path: str, quote_data: dict, config: dict) -> str:
    """
    Upload a photo and caption to a Facebook Page.
    Returns the resulting post ID.
    """
    fb = config.get("facebook", {})
    page_id = fb.get("page_id", "")
    access_token = fb.get("access_token", "")

    if not page_id or page_id == "YOUR_FACEBOOK_PAGE_ID":
        raise ValueError("Facebook Page ID is not configured.")
    if not access_token or access_token == "YOUR_FACEBOOK_PAGE_ACCESS_TOKEN":
        raise ValueError("Facebook Page Access Token is not configured.")

    caption = quote_data.get("full_caption") or quote_data.get("caption", "")

    url = f"{GRAPH_BASE}/{page_id}/photos"
    with open(image_path, "rb") as img_file:
        resp = requests.post(
            url,
            data={"caption": caption, "access_token": access_token},
            files={"source": ("image.jpg", img_file, "image/jpeg")},
            timeout=90,
        )

    result = resp.json()
    if "error" in result:
        msg = result["error"].get("message", "Unknown error")
        raise RuntimeError(f"Facebook API error: {msg}")

    return result.get("post_id") or result.get("id", "unknown")


# ── Instagram ─────────────────────────────────────────────────────────────────

def post_to_instagram(image_path: str, quote_data: dict, config: dict) -> str:
    """
    Publish a photo to an Instagram Business account via the Graph API.
    Instagram requires the image to be accessible at a public HTTPS URL.
    Configure 'paths.public_url' in config.json to point to your server.
    Returns the resulting media ID.
    """
    ig = config.get("instagram", {})
    user_id = ig.get("user_id", "")
    access_token = ig.get("access_token", "")
    public_url = config.get("paths", {}).get("public_url", "")

    if not user_id or user_id == "YOUR_INSTAGRAM_BUSINESS_USER_ID":
        raise ValueError("Instagram User ID is not configured.")
    if not access_token or access_token == "YOUR_INSTAGRAM_ACCESS_TOKEN":
        raise ValueError("Instagram Access Token is not configured.")
    if not public_url or "localhost" in public_url or "YOUR_PUBLIC_DOMAIN" in public_url:
        raise ValueError(
            "Instagram requires a publicly accessible image URL. "
            "Set 'paths.public_url' in config.json to your server's public base URL."
        )

    caption = quote_data.get("full_caption") or quote_data.get("caption", "")
    image_filename = Path(image_path).name
    image_url = public_url.rstrip("/") + "/" + image_filename

    # Step 1 — Create media container
    container_resp = requests.post(
        f"{GRAPH_BASE}/{user_id}/media",
        data={
            "image_url": image_url,
            "caption": caption,
            "access_token": access_token,
        },
        timeout=90,
    )
    container = container_resp.json()
    if "error" in container:
        msg = container["error"].get("message", "Unknown error")
        raise RuntimeError(f"Instagram container creation error: {msg}")

    container_id = container.get("id")
    if not container_id:
        raise RuntimeError("Instagram did not return a container ID.")

    # Step 2 — Publish the container
    publish_resp = requests.post(
        f"{GRAPH_BASE}/{user_id}/media_publish",
        data={"creation_id": container_id, "access_token": access_token},
        timeout=90,
    )
    publish = publish_resp.json()
    if "error" in publish:
        msg = publish["error"].get("message", "Unknown error")
        raise RuntimeError(f"Instagram publish error: {msg}")

    return publish.get("id", "unknown")
