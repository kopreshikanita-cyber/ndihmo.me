<?php
/**
 * Bashkon të gjitha skemat dhe të dhënat fillestare në një skedar të vetëm për import (phpMyAdmin / mysql).
 *
 *   php tools/build-sql.php            -> database/ndihmo_full.sql (skema + admin)
 *   php tools/build-sql.php --demo     -> database/ndihmo_full.sql (skema + admin + të dhëna demo)
 */

$root = dirname(__DIR__);
$withDemo = in_array('--demo', $argv ?? [], true);

$schemas = [
    'auth-service', 'user-service', 'help-request-service',
    'donation-service', 'distribution-service', 'admin-service',
];

$out = "-- ndihmo.me: skedar i gjeneruar nga tools/build-sql.php (mos e ndryshoni me dorë)\n";
$out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($schemas as $service) {
    $file = "$root/services/$service/database/schema.sql";
    if (!is_file($file)) {
        fwrite(STDERR, "Mungon: $file\n");
        exit(1);
    }
    $out .= "-- ===== $service =====\n" . trim(file_get_contents($file)) . "\n\n";
}

$seeds = ['seed_admin.sql'];
if ($withDemo) {
    $seeds[] = 'seed_demo.sql';
}
foreach ($seeds as $seed) {
    $file = "$root/database/$seed";
    if (!is_file($file)) {
        fwrite(STDERR, "Mungon: $file\n");
        exit(1);
    }
    $out .= "-- ===== $seed =====\n" . trim(file_get_contents($file)) . "\n\n";
}

$out .= "SET FOREIGN_KEY_CHECKS = 1;\n";
$target = "$root/database/ndihmo_full.sql";
file_put_contents($target, $out);
echo "U krijua $target (" . number_format(strlen($out)) . " bajt)\n";
