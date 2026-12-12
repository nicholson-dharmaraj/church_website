<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
try {
    security_headers();
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit;
    }
    $path = config()['storage_path'] . '/booklets/31-day-promises-en.pdf';
    if (!is_file($path)) { http_response_code(404); exit; }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="NLF-31-Day-Promises-English.pdf"');
    header('Content-Length: '.filesize($path));
    header('Cache-Control: public, max-age=3600');
    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') exit;
    readfile($path);
} catch (Throwable $ex) {
    report_failure($ex);
    if (!headers_sent()) http_response_code(503);
}
