<?php
class Database
{
    private static array $connections = [];

    public static function connect(string $dbName): PDO
    {
        if (!isset(self::$connections[$dbName])) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, $dbName);
            try {
                self::$connections[$dbName] = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                throw new ApiException(
                    "Nuk u arrit lidhja me databazën '$dbName'. Kontrolloni nëse MySQL është ndezur në XAMPP dhe nëse databaza është importuar.",
                    500,
                    APP_ENV === 'development' ? ['database' => $e->getMessage()] : []
                );
            }
        }
        return self::$connections[$dbName];
    }
}
