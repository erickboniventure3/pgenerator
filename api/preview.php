<?php
/**
 * POST /api/preview.php
 * Generates a local preview image without requiring OpenAI/Facebook/Instagram APIs.
 */

require_once dirname(__DIR__) . '/config.php';

require_post();

$raw_body = file_get_contents('php://input');
$payload = [];
if ($raw_body !== false && trim($raw_body) !== '') {
    $decoded = json_decode($raw_body, true);
    if (!is_array($decoded)) {
        json_error('Invalid JSON body.');
    }

    $payload['quote'] = isset($decoded['quote'])
        ? substr(trim(strip_tags((string)$decoded['quote'])), 0, 420)
        : '';
    $payload['caption'] = isset($decoded['caption'])
        ? substr(trim(strip_tags((string)$decoded['caption'])), 0, 420)
        : '';
}

$python = find_python();
$script = escapeshellarg(PYTHON_PREVIEW);
$cmd = "$python $script";

$cwd = dirname(PYTHON_PREVIEW);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$process = proc_open($cmd, $descriptors, $pipes, $cwd);

if (!is_resource($process)) {
    json_error('Failed to start preview process.', 500);
}

if (!empty($payload)) {
    fwrite($pipes[0], json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exit_code = proc_close($process);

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
}

$stdout_snippet = trim($stdout);
if (strlen($stdout_snippet) > 500) {
    $stdout_snippet = substr($stdout_snippet, 0, 500) . '...';
}

$stderr_snippet = trim($stderr);
if (strlen($stderr_snippet) > 500) {
    $stderr_snippet = substr($stderr_snippet, 0, 500) . '...';
}

$error = $result['error']
    ?? ($stderr_snippet !== '' ? $stderr_snippet : ($stdout_snippet !== '' ? $stdout_snippet : 'Preview generation failed.'));
json_response(['success' => false, 'error' => $error], 500);
