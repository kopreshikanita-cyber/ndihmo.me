<?php

define('APP_ENV', getenv('NDIHMO_ENV') ?: 'development');


define('BASE_URL', rtrim(getenv('NDIHMO_BASE_URL') ?: 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/' . basename(dirname(__DIR__, 2)), '/'));

define('DB_HOST', getenv('NDIHMO_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int) (getenv('NDIHMO_DB_PORT') ?: 3306));
define('DB_USER', getenv('NDIHMO_DB_USER') ?: 'root');
define('DB_PASS', getenv('NDIHMO_DB_PASS') !== false ? (string) getenv('NDIHMO_DB_PASS') : '');

define('SERVICE_KEY', getenv('NDIHMO_SERVICE_KEY') ?: 'ndihmo-internal-key-ndryshoje-kete-vlere-2026');

define('SERVICE_TIMEOUT', 10);

date_default_timezone_set('Europe/Belgrade');