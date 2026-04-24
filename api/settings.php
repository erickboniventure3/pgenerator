<?php
/**
 * POST /api/settings.php
 * Saves configuration from the dashboard form.
 */

require_once dirname(__DIR__) . '/config.php';

require_post();

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    json_error('Invalid JSON body.');
}

$current = load_config();

// ── Merge allowed fields only (whitelist approach) ────────────────────────────

if (isset($body['openai'])) {
    $current['openai']['api_key'] = (string)($body['openai']['api_key'] ?? $current['openai']['api_key']);
    $current['openai']['model']   = (string)($body['openai']['model']   ?? $current['openai']['model']);
}

if (isset($body['facebook'])) {
    $current['facebook']['page_id']      = (string)($body['facebook']['page_id']      ?? '');
    $current['facebook']['access_token'] = (string)($body['facebook']['access_token'] ?? '');
}

if (isset($body['instagram'])) {
    $current['instagram']['user_id']      = (string)($body['instagram']['user_id']      ?? '');
    $current['instagram']['access_token'] = (string)($body['instagram']['access_token'] ?? '');
}

if (isset($body['schedule'])) {
    $time = (string)($body['schedule']['time'] ?? '09:00');
    // Validate HH:MM format
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
        json_error('Invalid schedule time format. Use HH:MM.');
    }
    $current['schedule']['time']    = $time;
    $current['schedule']['enabled'] = !empty($body['schedule']['enabled']);
    $current['schedule']['timezone'] = (string)($body['schedule']['timezone'] ?? 'UTC');
}

if (isset($body['post'])) {
    $platforms = $body['post']['platforms'] ?? [];
    if (is_array($platforms)) {
        $allowed_platforms = ['facebook', 'instagram'];
        $current['post']['platforms'] = array_values(
            array_intersect($platforms, $allowed_platforms)
        );
    }

    $themes = ['random','calm_blue','healing_purple','warm_sunrise','mint_peace',
               'rose_love','golden_hope','deep_ocean','lavender_calm'];
    $theme = (string)($body['post']['image_theme'] ?? 'random');
    $current['post']['image_theme'] = in_array($theme, $themes) ? $theme : 'random';

    $current['post']['hashtags'] = substr(strip_tags((string)($body['post']['hashtags'] ?? '')), 0, 500);
}

if (isset($body['paths'])) {
    // Only allow public_url to be set from dashboard
    $url = filter_var((string)($body['paths']['public_url'] ?? ''), FILTER_VALIDATE_URL);
    if ($url !== false) {
        $current['paths']['public_url'] = $url;
    }
}

if (save_config($current)) {
    json_response(['success' => true, 'message' => 'Settings saved.']);
} else {
    json_error('Failed to write config file. Check directory permissions.', 500);
}
