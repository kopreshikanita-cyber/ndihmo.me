<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/HelpRequestRepository.php';
require_once __DIR__ . '/src/HelpRequestController.php';

$request = Request::capture();
if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();
$c = new HelpRequestController(new HelpRequestRepository(Database::connect(DB_NAME)));

$router->get('/categories', [$c, 'categories']);
$router->get('/public-stats', [$c, 'publicStats']);
$router->get('/requests', [$c, 'index']);
$router->get('/requests/{id}', [$c, 'show']);
$router->get('/my-requests', [$c, 'mine']);
$router->post('/requests', [$c, 'create']);
$router->put('/requests/{id}', [$c, 'update']);
$router->put('/requests/{id}/cancel', [$c, 'cancel']);

$router->get('/internal/requests', [$c, 'internalList']);
$router->get('/internal/requests/{id}', [$c, 'internalShow']);
$router->put('/internal/requests/{id}/status', [$c, 'internalStatus']);
$router->put('/internal/users/{id}/verified', [$c, 'internalVerified']);
$router->get('/internal/stats', [$c, 'stats']);

$router->dispatch($request);
