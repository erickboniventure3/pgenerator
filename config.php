<?php
/**
 * WISEWORDS — Shared configuration helpers
 * Include this file from every PHP script in the project.
 */

define('BASE_DIR',       __DIR__);
define('CONFIG_FILE',    BASE_DIR . '/data/config.json');
define('HISTORY_FILE',   BASE_DIR . '/data/history.json');
define('OUTPUT_DIR',     BASE_DIR . '/output/posts');
define('PYTHON_SCRIPT',  BASE_DIR . '/python/generator.py');
define('PYTHON_SCHED',   BASE_DIR . '/python/scheduler.py');
define('PYTHON_PREVIEW', BASE_DIR . '/python/preview_generator.py');


// ── Compatibility helpers ───────────────────────────────────────────────────

/** PHP 7.x-compatible starts-with helper. */
function ww_starts_with(string $haystack, string $needle): bool {
    if ($needle === '') {
        return true;
    }
    if (function_exists('str_starts_with')) {
        return str_starts_with($haystack, $needle);
    }
    return strpos($haystack, $needle) === 0;
}


// ── Config I/O ────────────────────────────────────────────────────────────────

function load_config(): array {
    if (!file_exists(CONFIG_FILE)) {
        return default_config();
    }
    $data = json_decode(file_get_contents(CONFIG_FILE), true);
    return is_array($data) ? $data : default_config();
}

function save_config(array $config): bool {
    return file_put_contents(CONFIG_FILE, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) !== false;
}

function default_config(): array {
    return [
        'openai'    => ['api_key' => '', 'model' => 'gpt-4o-mini'],
        'facebook'  => ['page_id' => '', 'access_token' => ''],
        'instagram' => ['user_id' => '', 'access_token' => ''],
        'schedule'  => ['time' => '09:00', 'timezone' => 'UTC', 'enabled' => false],
        'post'      => [
            'platforms'   => ['facebook', 'instagram'],
            'image_theme' => 'random',
            'hashtags'    => '#MentalHealth #Healing #SelfLove #WISEWORDS #MindfulLiving #InnerPeace #DailyWisdom',
        ],
        'paths' => [
            'output_dir'  => '../output/posts',
            'logs_dir'    => '../logs',
            'fonts_dir'   => '../assets/fonts',
            'public_url'  => '',
        ],
    ];
}


// ── History I/O ───────────────────────────────────────────────────────────────

function load_history(): array {
    if (!file_exists(HISTORY_FILE)) {
        return [];
    }
    $data = json_decode(file_get_contents(HISTORY_FILE), true);
    return is_array($data) ? $data : [];
}


// ── Python detection ──────────────────────────────────────────────────────────

function find_python(): string {
    $venv_python = BASE_DIR . '/.venv/Scripts/python.exe';
    if (file_exists($venv_python)) {
        return '"' . $venv_python . '"';
    }

    $candidates = ['python', 'python3', 'py'];
    foreach ($candidates as $cmd) {
        $out = shell_exec(escapeshellcmd($cmd) . ' --version 2>&1');
        if ($out && stripos($out, 'Python') !== false) {
            return $cmd;
        }
    }
    return 'python';
}


// ── Security helpers ──────────────────────────────────────────────────────────

/** Send a JSON response and exit. */
function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Abort with a JSON error. */
function json_error(string $message, int $status = 400): void {
    json_response(['success' => false, 'error' => $message], $status);
}

/** Simple CSRF-style check — POST endpoints only accept POST. */
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_error('Method not allowed.', 405);
    }
}
