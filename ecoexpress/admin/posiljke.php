<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['admin']);

// Administrator pregleda sve pošiljke (samo čitanje), uz pretragu i filtere
$filteri = filteri_iz_zahteva();
$kuriri = ucitaj_kurire($pdo);
$posiljke = ucitaj_posiljke($pdo, $filteri);
$ukupna_tezina = array_sum(array_column($posiljke, 'tezina_kg'));

$naslov = 'Sve pošiljke';
$podnaslov = 'Pregled svih pošiljaka u sistemu, uz pretragu i filtere.';
$aktivna = 'posiljke';
require __DIR__ . '/../includes/header.php';
?>

<div class="kartica">
    <div class="kartica-zaglavlje">
        <h2>Pošiljke u sistemu</h2>
        <span class="tekst-sitan">
            Prikazano: <strong><?= count($posiljke) ?></strong> ·
            ukupno <strong><?= e(number_format($ukupna_tezina, 1, ',', '.')) ?> kg</strong>
        </span>
    </div>

    <?php require __DIR__ . '/../includes/filter_posiljki.php'; ?>

    <?php if ($posiljke): ?>
        <div class="table-responsive">
            <table class="table tabela table-hover">
                <thead>
                    <tr>
                        <th>Kod</th>
                        <th>Pošiljalac / adresa primaoca</th>
                        <th class="text-end">Težina</th>
                        <th>Kreirao</th>
                        <th>Kurir</th>
                        <th>Status</th>
                        <th>Kreirano</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posiljke as $p): ?>
                        <tr>
                            <td class="kod"><?= e($p['kod_za_pracenje']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($p['posiljalac']) ?></div>
                                <div class="tekst-sitan"><?= e($p['adresa_primaoca']) ?></div>
                            </td>
                            <td class="text-end text-nowrap"><?= e(number_format((float) $p['tezina_kg'], 2, ',', '.')) ?> kg</td>
                            <td><?= $p['operater_ime'] ? e($p['operater_ime']) : '<span class="tekst-sitan">—</span>' ?></td>
                            <td><?= $p['kurir_ime'] ? e($p['kurir_ime']) : '<span class="tekst-sitan">Nije dodeljen</span>' ?></td>
                            <td><?= status_bedz($p['status']) ?></td>
                            <td class="tekst-sitan text-nowrap"><?= e(formatiraj_datum($p['datum_kreiranja'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?= prazno_stanje('search', 'Nema pošiljaka', 'Nijedna pošiljka ne odgovara izabranim filterima.') ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
