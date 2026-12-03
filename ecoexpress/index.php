<?php
require __DIR__ . '/includes/init.php';

// ---------------------------------------------------------------------
//  Javno praćenje pošiljke (posetilac bez prijave)
// ---------------------------------------------------------------------
$kod = strtoupper(ulaz($_GET, 'kod'));
$posiljka = null;
$istorija = [];

if ($kod !== '') {
    // Posetilac vidi samo status i datume, ne i lične podatke pošiljaoca/primaoca
    $stmt = $pdo->prepare('SELECT id, kod_za_pracenje, status, datum_kreiranja FROM posiljke WHERE kod_za_pracenje = ?');
    $stmt->execute([$kod]);
    $posiljka = $stmt->fetch();

    if ($posiljka) {
        // Vremenska linija: najnovija promena je na vrhu
        $stmt = $pdo->prepare('SELECT status, vreme FROM istorija_statusa WHERE posiljka_id = ? ORDER BY vreme DESC, id DESC');
        $stmt->execute([$posiljka['id']]);
        $istorija = $stmt->fetchAll();
    }
}

// Opisi za vremensku liniju
$opisi_statusa = [
    'primljeno'    => 'Pošiljka je primljena u EcoExpress centru.',
    'u_transportu' => 'Kurir je preuzeo pošiljku i nalazi se na putu.',
    'isporuceno'   => 'Pošiljka je uspešno isporučena primaocu.',
];

$naslov = 'Praćenje pošiljke';
require __DIR__ . '/includes/javni_header.php';
?>

<!-- HERO: veliko polje za praćenje pošiljke, preko dezena brze pošte i lišća -->
<section class="hero dezen">
    <div class="container text-center">
        <span class="hero-oznaka"><i class="bi bi-lightning-charge-fill"></i> Ekološka brza pošta širom Srbije</span>
        <h1>Pratite svoju <span class="istaknuto">pošiljku</span></h1>
        <p class="hero-podnaslov">Unesite kod za praćenje koji ste dobili prilikom slanja i odmah saznajte gde se vaš paket nalazi.</p>

        <form method="GET" action="index.php#rezultat" class="pracenje-forma" role="search">
            <i class="bi bi-search"></i>
            <label for="kod" class="visually-hidden">Kod za praćenje</label>
            <input type="text" id="kod" name="kod" value="<?= e($kod) ?>" placeholder="npr. EE-501457"
                   maxlength="20" autocomplete="off" required>
            <button type="submit" class="btn btn-primary">Prati</button>
        </form>

        <?php if ($kod !== '' && !$posiljka): ?>
            <!-- Pošiljka nije pronađena -->
            <div class="rezultat-kartica" id="rezultat">
                <div class="rezultat-nije-pronadjen">
                    <i class="bi bi-exclamation-circle"></i>
                    <div>
                        <strong>Pošiljka <?= e($kod) ?> nije pronađena.</strong>
                        <div class="text-secondary small">Proverite da li ste kod uneli tačno, u obliku EE-123456.</div>
                    </div>
                </div>
            </div>
        <?php elseif ($posiljka): ?>
            <?php
            // Redni broj trenutnog statusa (0, 1 ili 2) – koristi se za korake napretka
            $kljucevi_statusa = array_keys(STATUSI);
            $trenutni_korak = array_search($posiljka['status'], $kljucevi_statusa, true);
            ?>
            <!-- Pošiljka je pronađena: status, koraci napretka i istorija -->
            <div class="rezultat-kartica" id="rezultat">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <div class="tekst-sitan">Kod za praćenje</div>
                        <div class="rezultat-kod"><?= e($posiljka['kod_za_pracenje']) ?></div>
                    </div>
                    <?= status_bedz($posiljka['status']) ?>
                </div>

                <ol class="koraci">
                    <?php foreach ($kljucevi_statusa as $i => $kljuc): ?>
                        <?php
                        $klasa = '';
                        if ($i < $trenutni_korak) $klasa = 'zavrsen';
                        if ($i === $trenutni_korak) $klasa = 'trenutni';
                        ?>
                        <li class="korak <?= $klasa ?>">
                            <span class="korak-krug"><i class="bi bi-<?= STATUSI[$kljuc]['ikonica'] ?>"></i></span>
                            <?= e(STATUSI[$kljuc]['naziv']) ?>
                        </li>
                    <?php endforeach; ?>
                </ol>

                <?php if ($istorija): ?>
                    <ul class="vremenska-linija mt-4">
                        <?php foreach ($istorija as $promena): ?>
                            <li>
                                <strong><?= e(STATUSI[$promena['status']]['naziv']) ?></strong>
                                <span class="tekst-sitan ms-1"><?= e(formatiraj_datum($promena['vreme'])) ?></span>
                                <div class="text-secondary small"><?= e($opisi_statusa[$promena['status']]) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Tri prednosti usluge -->
<section class="prednosti">
    <div class="container">
        <div class="sekcija-naslov">
            <h2>Zašto EcoExpress?</h2>
            <p>Brza dostava koja čuva prirodu.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="prednost">
                    <div class="prednost-ikonica"><i class="bi bi-recycle"></i></div>
                    <h3>Ekološka dostava</h3>
                    <p>Električna vozila i bicikli u gradu i ambalaža koja se može reciklirati.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="prednost">
                    <div class="prednost-ikonica"><i class="bi bi-lightning-charge"></i></div>
                    <h3>Brza isporuka</h3>
                    <p>Većina pošiljaka stiže već sledećeg radnog dana, na adresu koju izaberete.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="prednost">
                    <div class="prednost-ikonica"><i class="bi bi-geo-alt"></i></div>
                    <h3>Praćenje u svakom trenutku</h3>
                    <p>Uz kod za praćenje uvek znate gde je vaša pošiljka. Prijava nije potrebna.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/javni_footer.php'; ?>
