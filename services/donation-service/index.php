<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/DonationRepository.php';
require_once __DIR__ . '/src/DonationController.php';

$request = Request::capture();
if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();
$c = new DonationController(new DonationRepository(Database::connect(DB_NAME)));

$router->get('/requests/{id}/summary', [$c, 'summary']);
$router->post('/donations', [$c, 'create']);
$router->get('/my-donations', [$c, 'mine']);
$router->get('/donations/{id}', [$c, 'show']);
$router->put('/donations/{id}/cancel', [$c, 'cancel']);
$router->get('/internal/donations', [$c, 'internalList']);
$router->get('/internal/donations/{id}', [$c, 'internalShow']);
$router->put('/internal/donations/{id}/status', [$c, 'internalStatus']);
$router->get('/internal/requests/{id}/summary', [$c, 'internalSummary']);
$router->get('/internal/stats', [$c, 'stats']);

$router->dispatch($request);
