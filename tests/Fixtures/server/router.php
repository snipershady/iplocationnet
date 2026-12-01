<?php

declare(strict_types=1);

/*
 * Router for the PHP built-in web server used by the integration suite.
 *
 * /echo          -> echoes method, headers and body as JSON
 * /status/{code} -> empty JSON object with the given HTTP status
 * /sleep         -> waits 2 seconds (timeout tests)
 * /v2/{endpoint} -> recorded fixture of the endpoint, 401 fixture without a Bearer token
 * anything else  -> HTML 404 page, like the real service
 */

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url(is_string($uri) ? $uri : '/', \PHP_URL_PATH);
$path = is_string($path) ? $path : '/';
$body = (string) file_get_contents('php://input');

$headers = [];
foreach ($_SERVER as $name => $value) {
    if (is_string($name) && str_starts_with($name, 'HTTP_')) {
        $headers[strtolower(str_replace('_', '-', substr($name, 5)))] = $value;
    }
}

if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
}

header('Content-Type: application/json; charset=UTF-8');

if ('/echo' === $path) {
    echo json_encode(['method' => $_SERVER['REQUEST_METHOD'] ?? '', 'headers' => $headers, 'body' => $body], \JSON_THROW_ON_ERROR);

    return true;
}

if (1 === preg_match('#^/status/(\d{3})$#', $path, $matches)) {
    http_response_code((int) $matches[1]);
    echo '{}';

    return true;
}

if ('/sleep' === $path) {
    sleep(2);
    echo '{}';

    return true;
}

$fixtures = [
    '/v2/get-ip' => ['get-ip', false],
    '/v2/ip-location' => ['ip-location', true],
    '/v2/ip-country' => ['ip-country', false],
    '/v2/mac-lookup' => ['mac-lookup', false],
    '/v2/proxy-check' => ['proxy-check', true],
    '/v2/proxy-list' => ['proxy-list', true],
    '/v2/smtp-validator' => ['smtp-validator', true],
];

if (!isset($fixtures[$path])) {
    header('Content-Type: text/html; charset=UTF-8');
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>Page Not Found | IPLocation.net API</title></head><body></body></html>';

    return true;
}

[$fixture, $requiresKey] = $fixtures[$path];
if ($requiresKey && 'Bearer test-key' !== ($headers['authorization'] ?? '')) {
    $fixture = 'error-invalid-key';
}

readfile(__DIR__ . '/../api/' . $fixture . '.json');

return true;
