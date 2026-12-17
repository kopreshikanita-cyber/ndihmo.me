<?php

return [
    'auth'         => getenv('NDIHMO_URL_AUTH')         ?: BASE_URL . '/services/auth-service/index.php',
    'user'         => getenv('NDIHMO_URL_USER')         ?: BASE_URL . '/services/user-service/index.php',
    'help-request' => getenv('NDIHMO_URL_HELP_REQUEST') ?: BASE_URL . '/services/help-request-service/index.php',
    'donation'     => getenv('NDIHMO_URL_DONATION')     ?: BASE_URL . '/services/donation-service/index.php',
    'distribution' => getenv('NDIHMO_URL_DISTRIBUTION') ?: BASE_URL . '/services/distribution-service/index.php',
    'admin'        => getenv('NDIHMO_URL_ADMIN')        ?: BASE_URL . '/services/admin-service/index.php',
];
