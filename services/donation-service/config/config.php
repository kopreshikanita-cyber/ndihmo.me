<?php

define('SERVICE_NAME', 'donation-service');
define('DB_NAME', getenv('NDIHMO_DB_DONATIONS') ?: 'ndihmo_donations');

const DONATION_STATUSES = ['pledged', 'confirmed', 'received', 'distributed', 'cancelled'];

// Të dhënat e transferit bankar që shfaqen te donatorët. Vendosni IBAN-in real me NDIHMO_IBAN.
const BANK_INFO = [
    'beneficiary' => 'Kryqi i Kuq i Kosovës',
    'bank'        => 'Banka e përzgjedhur nga KKK',
    'iban'        => 'XK00 0000 0000 0000 0000', // placeholder: zëvendësojeni me IBAN-in real të KKK
];
