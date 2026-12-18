<?php

/** Klient HTTP për komunikimin mes shërbimeve (nëpërmjet çelësit të brendshëm X-Service-Key). */
final class ServiceClient
{
    private static ?array $urls = null;

    public static function url(string $service): string
    {
        if (self::$urls === null) {
            self::$urls = require __DIR__ . '/../config/services.php';
        }
        if (!isset(self::$urls[$service])) {
            throw new ApiException("Shërbimi '$service' nuk është i regjistruar.", 500);
        }
        return self::$urls[$service];
    }

    /**
     * Kthen ['status' => int, 'body' => array]. Hedh ApiException(503) vetëm kur shërbimi nuk arrihet fare.
     */
    public static function call(string $service, string $method, string $path, ?array $body = null, array $query = [], array $headers = []): array
    {
        $url = self::url($service) . '/' . ltrim($path, '/');
        if ($query) {
            $url .= '?' . http_build_query($query);
        }

        $requestHeaders = array_merge([
            'Accept: application/json',
            'X-Service-Key: ' . SERVICE_KEY,
        ], $headers);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => SERVICE_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 3,
        ]);
        if ($body !== null) {
            $requestHeaders[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $requestHeaders);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new ApiException("Shërbimi '$service' nuk është i arritshëm tani. Provoni përsëri pas pak.", 503,
                APP_ENV === 'development' ? ['service' => $error] : []);
        }
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new ApiException("Shërbimi '$service' ktheu një përgjigje të papritur (HTTP $status).", 502);
        }
        return ['status' => $status, 'body' => $decoded];
    }

    /** Thërret shërbimin dhe kthen vetëm "data"; gabimet e shërbimit kalojnë si ApiException me të njëjtin status. */
    public static function data(string $service, string $method, string $path, ?array $body = null, array $query = [])
    {
        $res = self::call($service, $method, $path, $body, $query);
        if ($res['status'] >= 400 || empty($res['body']['success'])) {
            throw new ApiException(
                (string) ($res['body']['message'] ?? 'Gabim në shërbimin e brendshëm.'),
                $res['status'] >= 400 ? $res['status'] : 502,
                (array) ($res['body']['errors'] ?? [])
            );
        }
        return $res['body']['data'] ?? null;
    }
}
