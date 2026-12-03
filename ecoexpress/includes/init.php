<?php
// Zajednički početak svake stranice: sesija, baza i pomoćne funkcije.
// Na vrhu svake stranice dovoljno je: require __DIR__ . '/includes/init.php';

date_default_timezone_set('Europe/Belgrade');

// Kolačić sesije nije dostupan JavaScript-u (httponly) i ne šalje se sa tuđih sajtova (samesite)
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

require __DIR__ . '/baza.php';
require __DIR__ . '/funkcije.php';

// Relativna putanja do korena projekta: '' za index.php i login.php, '../' za stranice u podfolderima
// (admin/, operater/, kurir/). Koristi se za linkove u meniju i za CSS/JS fajlove.
$folder_stranice = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
$folder_projekta = realpath(dirname(__DIR__));
define('OSNOVA', $folder_stranice === $folder_projekta ? '' : '../');
