<?php

final class Request
{
    public string $method = 'GET';
    public string $path = '/';
    public array $query = [];
    public array $body = [];
    public string $rawBody = '';
    public array $headers = [];
    public array $params = [];

    public static function capture(): self
    {
        $r = new self();
        $r->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

      
        $path = $_SERVER['PATH_INFO'] ?? ($_SERVER['ORIG_PATH_INFO'] ?? '');
        if ($path === '' && isset($_GET['route'])) {
            $path = (string) $_GET['route'];
        }
        $r->path = '/' . trim($path, '/');

        $r->query = $_GET;
        unset($r->query['route']);

        $r->rawBody = (string) file_get_contents('php://input');
        $decoded = $r->rawBody !== '' ? json_decode($r->rawBody, true) : null;
        if ($r->rawBody !== '' && !is_array($decoded) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'json') !== false) {
            throw new ApiException('Trupi i kërkesës nuk është JSON valid.', 400);
        }
        $r->body = is_array($decoded) ? $decoded : $_POST;

        $headers = function_exists('getallheaders') ? (getallheaders() ?: []) : [];
        foreach ($_SERVER as $key => $value) {
            if (strpos($key, 'HTTP_') === 0) {
                $name = str_replace('_', '-', substr($key, 5));
                $headers[$name] = $headers[$name] ?? $value;
            }
        }
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $headers['Authorization'] = $headers['Authorization'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        foreach ($headers as $name => $value) {
            $r->headers[strtolower((string) $name)] = (string) $value;
        }
        return $r;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function input(string $key, $default = null)
    {
        return $this->body[$key] ?? $default;
    }

    public function queryParam(string $key, $default = null)
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public function param(string $key): string
    {
        return (string) ($this->params[$key] ?? '');
    }

    public function intParam(string $key): int
    {
        $value = $this->param($key);
        if (!ctype_digit($value)) {
            throw new ApiException('ID e pavlefshme.', 400);
        }
        return (int) $value;
    }

    public function bearerToken(): ?string
    {
        $auth = $this->header('authorization') ?? '';
        if (preg_match('/^Bearer\s+(\S+)$/i', $auth, $m)) {
            return $m[1];
        }
        return null;
    }
}
