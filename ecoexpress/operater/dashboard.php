<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['operater']);

// Broj pošiljaka po statusu
$po_statusu = array_fill_keys(array_keys(STATUSI), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS broj FROM posiljke GROUP BY status') as $red) {
    $po_statusu[$red['status']] = (int) $red['broj'];
}

// Pošiljke koje čekaju dodelu kuriru (nisu isporučene i nemaju kurira)
$na_cekanju = $pdo->query("
    SELECT id, kod_za_pracenje, posiljalac, adresa_primaoca, tezina_kg, status, datum_kreiranja
    FROM posiljke
    WHERE kurir_id IS NULL AND status <> 'isporuceno'
    ORDER BY datum_kreiranja
")->fetchAll();

$kuriri = ucitaj_kurire($pdo);

$naslov = 'Kontrolna tabla';
$podnaslov = 'Zdravo, ' . $korisnik['korisnicko_ime'] . '! Šta radimo danas?';
$aktivna = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<!-- Brze akcije -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <a href="nova_posiljka.php" class="brza-akcija istaknuta">
            <span class="stat-ikonica"><i class="bi bi-plus-lg"></i></span>
            <div>
                <div class="fw-bold">Nova pošiljka</div>
                <small>Kod za praćenje se generiše automatski</small>
            </div>
            <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="col-md-6">
        <a href="pregled_posiljki.php" class="brza-akcija">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-boxes"></i></span>
            <div>
                <div class="fw-bold">Sve pošiljke</div>
                <small class="text-secondary">Pretraga, promena statusa i dodela kurira</small>
            </div>
            <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</div>

<!-- Statistika po statusu (klik vodi na filtrirani spisak) -->
<div class="row g-3 mb-4">
    <?php
    $boje = ['primljeno' => 'siva', 'u_transportu' => 'narandzasta', 'isporuceno' => 'zelena'];
    foreach (STATUSI as $kljuc => $status):
    ?>
        <div class="col-4">
            <a href="pregled_posiljki.php?status=<?= $kljuc ?>" class="stat-kartica">
                <span class="stat-ikonica ikonica-<?= $boje[$kljuc] ?>"><i class="bi bi-<?= $status['ikonica'] ?>"></i></span>
                <div>
                    <div class="stat-broj"><?= $po_statusu[$kljuc] ?></div>
                    <div class="stat-naziv"><?= e($status['naziv']) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<!-- Pošiljke koje čekaju dodelu kuriru -->
<div class="kartica">
    <div class="kartica-zaglavlje">
        <h2><i class="bi bi-hourglass-split me-2 text-warning"></i>Čekaju dodelu kuriru <span class="tekst-sitan fw-normal">(<?= count($na_cekanju) ?>)</span></h2>
    </div>

    <?php if ($na_cekanju): ?>
        <div class="table-responsive">
            <table class="table tabela table-hover">
                <thead>
                    <tr><th>Kod</th><th>Adresa primaoca</th><th class="text-end">Težina</th><th>Status</th><th>Dodeli kuriru</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($na_cekanju as $p): ?>
                        <tr>
                            <td>
                                <div class="kod"><?= e($p['kod_za_pracenje']) ?></div>
                                <div class="tekst-sitan"><?= e(formatiraj_datum($p['datum_kreiranja'])) ?></div>
                            </td>
                            <td>
                                <div><?= e($p['adresa_primaoca']) ?></div>
                                <div class="tekst-sitan">Pošiljalac: <?= e($p['posiljalac']) ?></div>
                            </td>
                            <td class="text-end text-nowrap"><?= e(number_format((float) $p['tezina_kg'], 2, ',', '.')) ?> kg</td>
                            <td><?= status_bedz($p['status']) ?></td>
                            <td>
                                <?php if ($kuriri): ?>
                                    <form method="POST" action="akcije.php">
                                        <?= csrf_polje() ?>
                                        <input type="hidden" name="posiljka_id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="nazad" value="dashboard.php">
                                        <select name="kurir_id" class="form-select form-select-sm izbor-kurira" data-auto-submit required
                                                aria-label="Kurir za pošiljku <?= e($p['kod_za_pracenje']) ?>">
                                            <option value="" selected disabled>Izaberite kurira…</option>
                                            <?php foreach ($kuriri as $kurir): ?>
                                                <option value="<?= (int) $kurir['id'] ?>"><?= e($kurir['korisnicko_ime']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <noscript><button type="submit" class="btn btn-light btn-sm mt-1">Dodeli</button></noscript>
                                    </form>
                                <?php else: ?>
                                    <span class="tekst-sitan">Nema kurira u sistemu</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?= prazno_stanje('check2-all', 'Sve je dodeljeno', 'Nijedna pošiljka ne čeka kurira.') ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
