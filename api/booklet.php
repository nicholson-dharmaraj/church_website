<?php
declare(strict_types=1);
require __DIR__.'/../app/bootstrap.php';
try {
    security_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit; }
    $path = config()['storage_path'] . '/booklets/31-day-promises-en.pdf';
    echo json_encode(['ok'=>true,'available'=>is_file($path)], JSON_THROW_ON_ERROR);
} catch (Throwable $ex) {
    report_failure($ex);
    api_error('The booklet is temporarily unavailable.', 503);
}
