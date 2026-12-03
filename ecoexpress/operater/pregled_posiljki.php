<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['operater']);

$filteri = filteri_iz_zahteva();
$kuriri = ucitaj_kurire($pdo);
$posiljke = ucitaj_posiljke($pdo, $filteri);

// Adresa ove stranice sa trenutnim filterima – posle akcije vraćamo se baš ovde
$nazad = 'pregled_posiljki.php';
$aktivni_filteri = array_filter($filteri, fn($vrednost) => $vrednost !== '');
if ($aktivni_filteri) {
    $nazad .= '?' . http_build_query($aktivni_filteri);
}

$naslov = 'Pošiljke';
$podnaslov = 'Pretraga, promena statusa, dodela kurira i brisanje pošiljaka.';
$aktivna = 'posiljke';
require __DIR__ . '/../includes/header.php';
?>

<div class="kartica">
    <div class="kartica-zaglavlje">
        <h2>Sve pošiljke <span class="tekst-sitan fw-normal ms-1">(<?= count($posiljke) ?>)</span></h2>
        <a href="nova_posiljka.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Nova pošiljka</a>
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
                        <th>Kurir</th>
                        <th>Status</th>
                        <th class="kolona-akcije">Akcije</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posiljke as $p): ?>
                        <tr>
                            <td>
                                <div class="kod"><?= e($p['kod_za_pracenje']) ?></div>
                                <div class="tekst-sitan text-nowrap"><?= e(formatiraj_datum($p['datum_kreiranja'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($p['posiljalac']) ?></div>
                                <div class="tekst-sitan"><?= e($p['adresa_primaoca']) ?></div>
                            </td>
                            <td class="text-end text-nowrap"><?= e(number_format((float) $p['tezina_kg'], 2, ',', '.')) ?> kg</td>

                            <!-- Dodela kurira: forma se šalje čim se izabere kurir -->
                            <td>
                                <form method="POST" action="akcije.php">
                                    <?= csrf_polje() ?>
                                    <input type="hidden" name="posiljka_id" value="<?= (int) $p['id'] ?>">
                                    <input type="hidden" name="nazad" value="<?= e($nazad) ?>">
                                    <select name="kurir_id" class="form-select form-select-sm izbor-kurira" data-auto-submit
                                            aria-label="Kurir za pošiljku <?= e($p['kod_za_pracenje']) ?>">
                                        <option value="">— bez kurira —</option>
                                        <?php foreach ($kuriri as $kurir): ?>
                                            <option value="<?= (int) $kurir['id'] ?>" <?= (int) $p['kurir_id'] === (int) $kurir['id'] ? 'selected' : '' ?>>
                                                <?= e($kurir['korisnicko_ime']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <noscript><button type="submit" class="btn btn-light btn-sm mt-1">Dodeli</button></noscript>
                                </form>
                            </td>

                            <td><?= status_bedz($p['status']) ?></td>

                            <td class="kolona-akcije">
                                <div class="d-inline-flex gap-1">
                                    <!-- Promena statusa: padajući meni sa tri statusa -->
                                    <form method="POST" action="akcije.php" class="dropdown">
                                        <?= csrf_polje() ?>
                                        <input type="hidden" name="posiljka_id" value="<?= (int) $p['id'] ?>">
                                        <input type="hidden" name="nazad" value="<?= e($nazad) ?>">
                                        <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown"
                                                data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false">
                                            Status
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <?php foreach (STATUSI as $kljuc => $status): ?>
                                                <li>
                                                    <button type="submit" name="novi_status" value="<?= $kljuc ?>"
                                                            class="dropdown-item <?= $p['status'] === $kljuc ? 'active' : '' ?>">
                                                        <i class="bi bi-<?= $status['ikonica'] ?> me-2"></i><?= e($status['naziv']) ?>
                                                    </button>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </form>

                                    <!-- Brisanje uz potvrdu u modalu -->
                                    <button type="button" class="btn btn-sm btn-brisanje" title="Obriši pošiljku"
                                            data-bs-toggle="modal" data-bs-target="#modalBrisanje"
                                            data-akcija="akcije.php?nazad=<?= e(urlencode($nazad)) ?>"
                                            data-id="<?= (int) $p['id'] ?>" data-naziv="pošiljku <?= e($p['kod_za_pracenje']) ?>">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php elseif ($aktivni_filteri): ?>
        <?= prazno_stanje('search', 'Nema rezultata', 'Nijedna pošiljka ne odgovara izabranim filterima.',
            '<a href="pregled_posiljki.php" class="btn btn-light btn-sm">Poništi filtere</a>') ?>
    <?php else: ?>
        <?= prazno_stanje('inbox', 'Još nema pošiljaka', 'Kreirajte prvu pošiljku i ona će se pojaviti ovde.',
            '<a href="nova_posiljka.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Nova pošiljka</a>') ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
