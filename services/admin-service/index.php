<?php

require_once __DIR__ . '/../../shared/bootstrap.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/AuditLog.php';
require_once __DIR__ . '/src/AdminController.php';

$request = Request::capture();
if ($request->path === '/health') {
    Health::report(DB_NAME);
}
ServiceAuth::requireServiceKey($request);

$router = new Router();
$c = new AdminController(new AuditLog(Database::connect(DB_NAME)));

$router->post('/contact', [$c, 'contact']);

$router->get('/dashboard', [$c, 'dashboard']);
$router->get('/reports', [$c, 'reports']);
$router->get('/services-health', [$c, 'servicesHealth']);
$router->get('/users', [$c, 'users']);
$router->get('/users/{id}', [$c, 'userDetail']);
$router->put('/users/{id}/status', [$c, 'userStatus']);
$router->put('/users/{id}/role', [$c, 'userRole']);
$router->get('/verifications', [$c, 'verifications']);
$router->put('/verifications/{id}', [$c, 'reviewVerification']);
$router->get('/requests', [$c, 'requests']);
$router->get('/requests/{id}', [$c, 'requestDetail']);
$router->put('/requests/{id}/status', [$c, 'requestStatus']);
$router->get('/donations', [$c, 'donations']);
$router->put('/donations/{id}/status', [$c, 'donationStatus']);
$router->get('/distributions', [$c, 'distributions']);
$router->post('/distributions', [$c, 'createDistribution']);
$router->put('/distributions/{id}/status', [$c, 'distributionStatus']);
$router->get('/audit-log', [$c, 'auditLog']);
$router->get('/messages', [$c, 'messages']);
$router->put('/messages/{id}/read', [$c, 'markMessageRead']);

$router->dispatch($request);
