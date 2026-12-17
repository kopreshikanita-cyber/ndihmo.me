<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/TokenService.php';
require_once __DIR__ . '/src/AccountRepository.php';
require_once __DIR__ . '/src/AuthController.php';

$request = Request::capture();

if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();

$c = new AuthController(new AccountRepository(Database::connect(DB_NAME)));

$router->post('/register', [$c, 'register']);
$router->post('/login', [$c, 'login']);
$router->post('/logout', [$c, 'logout']);
$router->get('/me', [$c, 'me']);
$router->put('/change-password', [$c, 'changePassword']);
$router->post('/internal/verify-token', [$c, 'verifyToken']);
$router->get('/internal/accounts', [$c, 'listAccounts']);
$router->put('/internal/accounts/{id}/status', [$c, 'updateStatus']);
$router->put('/internal/accounts/{id}/role', [$c, 'updateRole']);
$router->get('/internal/stats', [$c, 'stats']);

$router->dispatch($request);
