<?php
// Podaci za povezivanje na MySQL bazu (podrazumevana XAMPP podešavanja)
$host = 'localhost';
$db   = 'ecoexpress_bp';
$user = 'root';
$pass = ''; // Na XAMPP-u root korisnik podrazumevano nema lozinku

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    // Greške se prijavljuju kao izuzeci
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Rezultati se vraćaju kao asocijativni nizovi ($red['kolona'])
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Isključujemo emulaciju prepared statement-a (bolja zaštita od SQL injekcije)
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Detalje greške upisujemo u log, a posetiocu prikazujemo opštu poruku
    error_log("EcoExpress DB greška: " . $e->getMessage());
    die("Trenutno nije moguće uspostaviti vezu sa bazom. Pokušajte kasnije.");
}
