<?php
// Zaglavlje za prijavljene korisnike: gornja traka sa centriranim menijem i naslov stranice.
// Pre uključivanja postaviti: $korisnik (iz proveri_ulogu), $naslov, $aktivna (ključ stavke menija)
// i opciono $podnaslov (kratak opis ispod naslova).

// Stavke menija za svaku ulogu – korisnik vidi samo stavke svoje uloge
$meni = [
    'admin' => [
        'dashboard' => ['admin/dashboard.php', 'grid-1x2', 'Kontrolna tabla'],
        'posiljke'  => ['admin/posiljke.php', 'boxes', 'Sve pošiljke'],
        'korisnici' => ['admin/korisnici.php', 'people', 'Korisnici'],
    ],
    'operater' => [
        'dashboard' => ['operater/dashboard.php', 'grid-1x2', 'Kontrolna tabla'],
        'nova'      => ['operater/nova_posiljka.php', 'plus-square', 'Nova pošiljka'],
        'posiljke'  => ['operater/pregled_posiljki.php', 'boxes', 'Pošiljke'],
    ],
    'kurir' => [
        'dashboard' => ['kurir/dashboard.php', 'truck', 'Moje pošiljke'],
    ],
];

require __DIR__ . '/head.php';
?>
<body class="panel">

<!-- Gornja traka: logo levo, meni na sredini, korisnik i odjava desno -->
<header class="glavna-traka">
    <div class="container-xl glavna-traka-sadrzaj">
        <a class="logo" href="<?= OSNOVA . pocetna_stranica($korisnik['uloga']) ?>">
            <img src="<?= OSNOVA ?>assets/img/logo.svg" alt="" width="38" height="38">
            <span class="logo-tekst">Eco<span>Express</span></span>
        </a>

        <!-- Meni: na širokim ekranima stalno vidljiv, na užim se otvara dugmetom -->
        <nav class="glavni-meni collapse d-lg-flex" id="glavniMeni" aria-label="Glavni meni">
            <?php foreach ($meni[$korisnik['uloga']] as $kljuc => [$link, $ikonica, $tekst]): ?>
                <?php $je_aktivna = $kljuc === ($aktivna ?? ''); ?>
                <a href="<?= OSNOVA . $link ?>" class="<?= $je_aktivna ? 'aktivna' : '' ?>" <?= $je_aktivna ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $ikonica ?>"></i> <?= e($tekst) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="korisnik-info">
            <span class="avatar"><?= e(mb_strtoupper(mb_substr($korisnik['korisnicko_ime'], 0, 1))) ?></span>
            <span class="d-none d-sm-inline fw-semibold"><?= e($korisnik['korisnicko_ime']) ?></span>
            <span class="d-none d-sm-inline-flex"><?= uloga_bedz($korisnik['uloga']) ?></span>
            <a href="<?= OSNOVA ?>logout.php" class="btn btn-light btn-sm" title="Odjava">
                <i class="bi bi-box-arrow-right"></i><span class="d-none d-md-inline ms-1">Odjava</span>
            </a>
            <button class="btn btn-light btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#glavniMeni"
                    aria-controls="glavniMeni" aria-expanded="false" aria-label="Otvori meni">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </div>
</header>

<!-- Naslov stranice: centriran, preko dezena brze pošte i lišća -->
<section class="stranica-zaglavlje dezen">
    <div class="container-xl">
        <h1><?= e($naslov) ?></h1>
        <?php if (!empty($podnaslov)): ?>
            <p><?= e($podnaslov) ?></p>
        <?php endif; ?>
    </div>
</section>

<main class="container-xl panel-sadrzaj">
    <?php prikazi_poruke(); ?>
