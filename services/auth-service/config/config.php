<?php

define('SERVICE_NAME', 'auth-service');
define('DB_NAME', getenv('NDIHMO_DB_AUTH') ?: 'ndihmo_auth');

// Çelësi për nënshkrimin e token-ave (JWT). Në prodhim vendoseni me NDIHMO_JWT_SECRET.
define('JWT_SECRET', getenv('NDIHMO_JWT_SECRET') ?: 'ndihmo-jwt-secret-ndryshoje-kete-vlere-2026');
define('TOKEN_TTL', 60 * 60 * 8);

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);
