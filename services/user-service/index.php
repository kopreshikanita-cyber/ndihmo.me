<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/UserRepository.php';
require_once __DIR__ . '/src/UserController.php';

$request = Request::capture();
if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();
$c = new UserController(new UserRepository(Database::connect(DB_NAME)));

$router->get('/profile', [$c, 'profile']);
$router->put('/profile', [$c, 'updateProfile']);
$router->post('/verification', [$c, 'submitVerification']);

$router->post('/internal/users', [$c, 'internalCreate']);
$router->get('/internal/users', [$c, 'internalList']);
$router->get('/internal/users/{id}', [$c, 'internalShow']);
$router->put('/internal/users/{id}/role', [$c, 'internalRole']);
$router->get('/internal/verifications', [$c, 'internalVerifications']);
$router->put('/internal/verifications/{id}', [$c, 'internalReviewVerification']);
$router->get('/internal/stats', [$c, 'stats']);

$router->dispatch($request);
