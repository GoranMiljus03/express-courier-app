<?php
// Zaglavlje javnih stranica (početna i prijava). Pre uključivanja postaviti $naslov.
require __DIR__ . '/head.php';
$prijavljen = !empty($_SESSION['korisnik_id']);
?>
<body class="javno">

<nav class="javna-navigacija">
    <div class="container">
        <a class="logo" href="<?= OSNOVA ?>index.php">
            <img src="<?= OSNOVA ?>assets/img/logo.svg" alt="" width="38" height="38">
            <span class="logo-tekst">Eco<span>Express</span></span>
        </a>

        <?php if ($prijavljen): ?>
            <a href="<?= OSNOVA . pocetna_stranica($_SESSION['uloga'] ?? '') ?>" class="btn btn-primary">
                <i class="bi bi-grid me-1"></i> <span class="d-none d-sm-inline">Kontrolna </span>tabla
            </a>
        <?php elseif (basename($_SERVER['SCRIPT_NAME']) !== 'login.php'): ?>
            <a href="<?= OSNOVA ?>login.php" class="btn btn-outline-primary">
                <i class="bi bi-person-lock me-1"></i> Prijava<span class="d-none d-sm-inline"> za zaposlene</span>
            </a>
        <?php endif; ?>
    </div>
</nav>
