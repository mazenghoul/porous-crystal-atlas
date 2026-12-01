<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin') {
    http_response_code(403);
    exit;
}
if (($_POST['page'] ?? null) !== 'atlas') {
    http_response_code(400);
    exit;
}

$lock = null;
$temporary = null;
try {
    $lock = fopen(__DIR__ . '/atlas-visit-count.lock', 'c+b');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Could not lock the visit counter.');
    }

    $path = __DIR__ . '/atlas-visit-count.txt';
    $total = 0;
    if (is_file($path)) {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Could not read the visit count.');
        }
        $total = filter_var(trim($contents), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($total === false || $total >= PHP_INT_MAX) {
            throw new RuntimeException('Invalid visit count.');
        }
    }

    $total++;
    // Keep the previous count intact until the update is fully written.
    $temporary = tempnam(__DIR__, '.atlas-visit-');
    if ($temporary === false) {
        throw new RuntimeException('Could not create the visit count update.');
    }
    $contents = $total . "\n";
    if (file_put_contents($temporary, $contents) !== strlen($contents) || !rename($temporary, $path)) {
        throw new RuntimeException('Could not save the visit count.');
    }
    $temporary = null;
    echo json_encode(['total' => $total], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Atlas public counter: ' . $error->getMessage());
    http_response_code(503);
} finally {
    if (is_string($temporary) && is_file($temporary)) {
        unlink($temporary);
    }
    if (is_resource($lock)) {
        fclose($lock);
    }
}
