<?php
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/lib/Api.php';
require_once __DIR__ . '/lib/ApiToken.php';
require_once __DIR__ . '/lib/ApiAuth.php';
require_once __DIR__ . '/lib/Presenter.php';
require_once __DIR__ . '/lib/Push.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function (Throwable $e) {
    if ($e instanceof UserError) {
        Api::fail(422, $e->getMessage());
    }
    error_log('[BEACON API] ' . $e);
    Api::json(['error' => 'Something went wrong on the server.'], 500);
});
