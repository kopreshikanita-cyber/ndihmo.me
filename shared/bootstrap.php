<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/lib/ApiException.php';
require_once __DIR__ . '/lib/Response.php';
require_once __DIR__ . '/lib/Request.php';
require_once __DIR__ . '/lib/Router.php';
require_once __DIR__ . '/lib/Database.php';
require_once __DIR__ . '/lib/Validator.php';
require_once __DIR__ . '/lib/ServiceAuth.php';
require_once __DIR__ . '/lib/ServiceClient.php';
require_once __DIR__ . '/lib/Health.php';

mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Gabimet PHP kthehen si përjashtime që kapen më poshtë dhe dalin si JSON.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    if ($e instanceof ApiException) {
        Response::error($e->getMessage(), $e->getStatus(), $e->getErrors());
    }
    error_log('[ndihmo.me] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    Response::error(
        'Ndodhi një gabim i brendshëm i serverit.',
        500,
        APP_ENV === 'development' ? ['debug' => $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()] : []
    );
});
