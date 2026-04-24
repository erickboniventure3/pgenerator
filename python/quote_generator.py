"""
WISEWORDS Quote Generator
Uses OpenAI API to generate original mental healing quotes.
"""

import json
from openai import OpenAI


def generate_quote(config: dict) -> dict:
    """
    Generate a mental healing quote with caption and hashtags.

    Returns a dict with keys: quote, caption, theme, hashtags, full_caption
    """
    openai_cfg = config.get("openai", {})
    api_key = openai_cfg.get("api_key", "")
    model = openai_cfg.get("model", "gpt-4o-mini")
    custom_hashtags = config.get("post", {}).get(
        "hashtags",
        "#WISEWORDS #MentalHealth #Healing #SelfLove #InnerPeace",
    )

    if not api_key or api_key == "YOUR_OPENAI_API_KEY_HERE":
        raise ValueError(
            "OpenAI API key is not configured. Please update data/config.json"
        )

    client = OpenAI(api_key=api_key)

    system_prompt = (
        "You are a compassionate mental wellness coach and poet who creates "
        "beautiful, healing content for social media. Your words are warm, "
        "empathetic, and genuinely uplifting — never generic or hollow."
    )

    user_prompt = """Generate a mental healing inspirational quote for a daily social media post.

Requirements:
- Quote: 1–3 sentences, calming, motivational, reflective, focused on emotional healing.
- Caption: 2–3 sentences expanding on the quote's theme, written as a warm, personal message.
- Theme: a single descriptive word (e.g., healing, peace, resilience, hope, self-love, gratitude).
- Vary the style each call — sometimes poetic, sometimes conversational, sometimes deeply philosophical.

Return ONLY valid JSON, no markdown, no code fences:
{
  "quote": "Your inspiring quote here.",
  "caption": "Your social media caption here.",
  "theme": "singleword"
}"""

    response = client.chat.completions.create(
        model=model,
        messages=[
            {"role": "system", "content": system_prompt},
            {"role": "user", "content": user_prompt},
        ],
        temperature=0.92,
        max_tokens=350,
    )

    raw = response.choices[0].message.content.strip()

    # Strip markdown code fences if present
    if raw.startswith("```"):
        parts = raw.split("```")
        raw = parts[1].lstrip("json").strip() if len(parts) > 1 else raw

    data = json.loads(raw)

    # Ensure required keys exist
    for key in ("quote", "caption", "theme"):
        if key not in data:
            raise ValueError(f"OpenAI response missing key: {key}")

    data["hashtags"] = custom_hashtags
    data["full_caption"] = f"{data['caption']}\n\n{custom_hashtags}"

    return data
