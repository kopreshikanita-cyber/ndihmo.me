<?php

final class Health
{
    public static function report(string $dbName): void
    {
        $db = 'ok';
        try {
            Database::connect($dbName)->query('SELECT 1');
        } catch (Throwable $e) {
            $db = 'gabim: ' . $e->getMessage();
        }
        Response::success([
            'service'  => SERVICE_NAME,
            'status'   => $db === 'ok' ? 'ok' : 'degraded',
            'database' => ['name' => $dbName, 'status' => $db],
            'time'     => date('c'),
        ], 'Shërbimi është aktiv.');
    }
}
