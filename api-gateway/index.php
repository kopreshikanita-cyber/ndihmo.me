<?php
/**
 * API Gateway: pika e vetme hyrëse për frontend-in.
 *  - verifikon token-in te auth-service dhe i kalon shërbimeve X-User-* (+ çelësin e brendshëm),
 *  - e drejton çdo kërkesë te shërbimi përkatës,
 *  - nuk i ekspozon kurrë endpoint-et /internal/*.
 */

require_once __DIR__ . '/../shared/bootstrap.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// prefiksi në gateway => shërbimi
const GATEWAY_ROUTES = [
    'auth'         => 'auth',
    'users'        => 'user',
    'help'         => 'help-request',
    'donations'    => 'donation',
    'distribution' => 'distribution',
    'admin'        => 'admin',
];

// Endpoint-et pa kyçje: "METODA /rruga" ose me * në fund për prefiks.
const PUBLIC_ROUTES = [
    'POST /auth/register',
    'POST /auth/login',
    'GET /help/categories',
    'GET /help/public-stats',
    'POST /contact',
];

// Endpoint-et ku kyçja është opsionale (zotëruesi sheh më shumë të dhëna).
const OPTIONAL_AUTH_ROUTES = [
    'GET /help/requests',
    'GET /help/requests/*',
];

function route_matches(string $key, array $patterns): bool
{
    foreach ($patterns as $p) {
        if ($p === $key || (substr($p, -1) === '*' && strpos($key, substr($p, 0, -1)) === 0)) {
            return true;
        }
    }
    return false;
}

$request = Request::capture();
$path = $request->path;

if ($path === '/' || $path === '/health') {
    Response::success(['service' => 'api-gateway', 'status' => 'ok', 'time' => date('c')], 'API Gateway është aktiv.');
}

if (preg_match('#(^|/)(internal)(/|$)#i', $path) || strpos($path, '..') !== false) {
    throw new ApiException('Endpoint-i nuk u gjet: ' . $request->method . ' ' . $path, 404);
}

// /contact shkon te admin-service
if ($path === '/contact') {
    $prefix = 'admin';
    $rest = '/contact';
} else {
    $segments = explode('/', trim($path, '/'), 2);
    $prefix = $segments[0];
    $rest = '/' . ($segments[1] ?? '');
    if (!isset(GATEWAY_ROUTES[$prefix])) {
        throw new ApiException('Endpoint-i nuk u gjet: ' . $request->method . ' ' . $path, 404);
    }
}
$service = GATEWAY_ROUTES[$prefix];
$key = $request->method . ' ' . $path;

$headers = [];
$user = null;
$isPublic = route_matches($key, PUBLIC_ROUTES);
$optional = route_matches($key, OPTIONAL_AUTH_ROUTES);

$token = $request->bearerToken();
if ($token !== null && !$isPublic) {
    try {
        $user = ServiceClient::data('auth', 'POST', '/internal/verify-token', ['token' => $token]);
    } catch (ApiException $e) {
        if (!$optional) {
            throw $e;
        }
    }
}
if ($user === null && !$isPublic && !$optional) {
    throw new ApiException('Duhet të jeni të kyçur për këtë veprim.', 401);
}
if ($user !== null) {
    $headers[] = 'X-User-Id: ' . (int) $user['id'];
    $headers[] = 'X-User-Role: ' . $user['role'];
    $headers[] = 'X-User-Email: ' . $user['email'];
    $headers[] = 'Authorization: Bearer ' . $token; // auth-service e përdor për logout
}
if (($ip = $_SERVER['REMOTE_ADDR'] ?? '') !== '') {
    $headers[] = 'X-Forwarded-For: ' . $ip;
}

$hasBody = in_array($request->method, ['POST', 'PUT', 'PATCH'], true);
$res = ServiceClient::call($service, $request->method, $rest, $hasBody ? $request->body : null, $request->query, $headers);
Response::json($res['body'], $res['status']);
