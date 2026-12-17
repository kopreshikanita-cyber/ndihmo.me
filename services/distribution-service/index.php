<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/DistributionRepository.php';
require_once __DIR__ . '/src/DistributionController.php';

$request = Request::capture();
if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();
$c = new DistributionController(new DistributionRepository(Database::connect(DB_NAME)));


$router->get('/track/request/{id}', [$c, 'trackRequest']);
$router->get('/track/donation/{id}', [$c, 'trackDonation']);

$router->get('/internal/distributions', [$c, 'internalList']);
$router->get('/internal/distributions/{id}', [$c, 'internalShow']);
$router->post('/internal/distributions', [$c, 'create']);
$router->put('/internal/distributions/{id}/status', [$c, 'updateStatus']);
$router->get('/internal/stats', [$c, 'stats']);

$router->dispatch($request);
