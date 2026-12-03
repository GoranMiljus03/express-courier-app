<?php
// Zajednički <head> deo za sve stranice. Pre uključivanja postaviti $naslov.
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#16a34a">
    <title><?= e(isset($naslov) ? $naslov . ' · EcoExpress' : 'EcoExpress – kurirska služba') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= OSNOVA ?>assets/img/logo.svg">

    <!-- Fontovi: Plus Jakarta Sans za naslove, Inter za tekst i tabele (Google Fonts) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 i Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Naš stil (boje, fontovi, dezen, komponente) -->
    <link href="<?= OSNOVA ?>assets/css/style.css" rel="stylesheet">
</head>
