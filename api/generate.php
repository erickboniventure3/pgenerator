<?php
/**
 * POST /api/generate.php
 * Triggers the Python generator and returns JSON status.
 */

require_once dirname(__DIR__) . '/config.php';

require_post();

// Simple rate-limiting: one generation per minute
session_start();
$last = $_SESSION['last_generate'] ?? 0;
if (time() - $last < 60) {
    json_error('Please wait before generating another post.', 429);
}
$_SESSION['last_generate'] = time();

$python = find_python();
$script = escapeshellarg(PYTHON_SCRIPT);
$cmd    = "$python $script";

// Run from the script's directory so relative imports work
$cwd = dirname(PYTHON_SCRIPT);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$process = proc_open($cmd, $descriptors, $pipes, $cwd);

if (!is_resource($process)) {
    json_error('Failed to start Python process.', 500);
}

fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exit_code = proc_close($process);

// Extract JSON from the last line of stdout (logger may emit other lines)
$lines = array_filter(array_map('trim', explode("\n", $stdout)));
$json_line = '';
foreach (array_reverse(array_values($lines)) as $line) {
    if (ww_starts_with($line, '{')) {
        $json_line = $line;
        break;
    }
}

$result = $json_line ? json_decode($json_line, true) : null;

if ($exit_code === 0 && $result && !empty($result['success'])) {
    json_response(['success' => true, 'data' => $result['data'] ?? []]);
} else {
    $stdout_snippet = trim($stdout);
    if (strlen($stdout_snippet) > 500) {
        $stdout_snippet = substr($stdout_snippet, 0, 500) . '...';
    }

    $stderr_snippet = trim($stderr);
    if (strlen($stderr_snippet) > 500) {
        $stderr_snippet = substr($stderr_snippet, 0, 500) . '...';
    }

    $error = $result['error']
        ?? ($stderr_snippet !== '' ? $stderr_snippet : ($stdout_snippet !== '' ? $stdout_snippet : 'Unknown error occurred.'));
    json_response(['success' => false, 'error' => $error], 500);
}
