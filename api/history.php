<?php
/**
 * GET /api/history.php
 * Returns the post history as JSON.
 * Accepts optional query params: ?limit=20&offset=0
 */

require_once dirname(__DIR__) . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$limit  = min((int)($_GET['limit']  ?? 20), 100);
$offset = max((int)($_GET['offset'] ?? 0),  0);

$history = load_history();
$total   = count($history);
$slice   = array_slice($history, $offset, $limit);

// Attach public image URLs
$base_url = rtrim('http://' . $_SERVER['HTTP_HOST'] . '/pgenerator/output/posts', '/') . '/';
foreach ($slice as &$entry) {
    if (!empty($entry['image'])) {
        $entry['image_url'] = $base_url . rawurlencode($entry['image']);
    }
}
unset($entry);

json_response([
    'success' => true,
    'total'   => $total,
    'offset'  => $offset,
    'limit'   => $limit,
    'history' => $slice,
]);
