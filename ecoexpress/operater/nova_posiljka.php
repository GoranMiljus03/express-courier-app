<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['operater']);

$kuriri = ucitaj_kurire($pdo);
$greske = [];
$unos = ['posiljalac' => '', 'adresa_primaoca' => '', 'tezina_kg' => '', 'kurir_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();

    foreach ($unos as $polje => $_) {
        $unos[$polje] = ulaz($_POST, $polje);
    }

    // Validacija na serveru (ne oslanjamo se samo na proveru u pregledaču)
    if ($unos['posiljalac'] === '' || mb_strlen($unos['posiljalac']) > 100) {
        $greske['posiljalac'] = 'Unesite ime i prezime pošiljaoca (najviše 100 znakova).';
    }
    if ($unos['adresa_primaoca'] === '' || mb_strlen($unos['adresa_primaoca']) > 255) {
        $greske['adresa_primaoca'] = 'Unesite adresu primaoca (najviše 255 znakova).';
    }

    // Težina se može uneti i sa decimalnim zarezom (npr. 2,5)
    $tezina = filter_var(str_replace(',', '.', $unos['tezina_kg']), FILTER_VALIDATE_FLOAT);
    if ($tezina === false || $tezina < 0.01 || $tezina > 999.99) {
        $greske['tezina_kg'] = 'Težina mora biti broj između 0,01 i 999,99 kg.';
    }

    // Kurir je opcion; ako je izabran, mora postojati i imati ulogu kurir
    $kurir_id = null;
    if ($unos['kurir_id'] !== '') {
        $kurir_id = ceo_broj($unos['kurir_id']);
        if (!in_array($kurir_id, array_map('intval', array_column($kuriri, 'id')), true)) {
            $greske['kurir_id'] = 'Izabrani kurir ne postoji.';
        }
    }

    if (!$greske) {
        $kod = generisi_kod($pdo); // kod se generiše na serveru, korisnik ga ne može izmeniti

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO posiljke (kod_za_pracenje, posiljalac, adresa_primaoca, tezina_kg, kreirao_id, kurir_id)
                               VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$kod, $unos['posiljalac'], $unos['adresa_primaoca'], $tezina, $korisnik['id'], $kurir_id]);
        zapisi_istoriju($pdo, (int) $pdo->lastInsertId(), 'primljeno', $korisnik['id']);
        $pdo->commit();

        postavi_poruku('uspeh', "Pošiljka je kreirana. Kod za praćenje: {$kod}");
        preusmeri('pregled_posiljki.php');
    }
}

// Pomoćna funkcija: CSS klasa i poruka za polje sa greškom
$klasa_polja = fn(string $polje) => isset($greske[$polje]) ? 'is-invalid' : '';

$naslov = 'Nova pošiljka';
$podnaslov = 'Unesite podatke o pošiljci. Kod za praćenje se generiše automatski.';
$aktivna = 'nova';
require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-6">
        <div class="kartica">
            <div class="kartica-zaglavlje">
                <h2><i class="bi bi-box-seam me-2"></i>Podaci o pošiljci</h2>
                <span class="tekst-sitan"><i class="bi bi-magic me-1"></i>Kod se generiše automatski</span>
            </div>

            <form method="POST" class="kartica-telo needs-validation" novalidate>
                <?= csrf_polje() ?>

                <div class="mb-3">
                    <label for="posiljalac" class="form-label">Pošiljalac (ime i prezime)</label>
                    <input type="text" id="posiljalac" name="posiljalac" maxlength="100" required
                           class="form-control <?= $klasa_polja('posiljalac') ?>"
                           value="<?= e($unos['posiljalac']) ?>" placeholder="npr. Petar Petrović">
                    <div class="invalid-feedback"><?= e($greske['posiljalac'] ?? 'Unesite ime i prezime pošiljaoca.') ?></div>
                </div>

                <div class="mb-3">
                    <label for="adresa_primaoca" class="form-label">Adresa primaoca</label>
                    <input type="text" id="adresa_primaoca" name="adresa_primaoca" maxlength="255" required
                           class="form-control <?= $klasa_polja('adresa_primaoca') ?>"
                           value="<?= e($unos['adresa_primaoca']) ?>" placeholder="npr. Bulevar kralja Aleksandra 100, Beograd">
                    <div class="invalid-feedback"><?= e($greske['adresa_primaoca'] ?? 'Unesite adresu primaoca.') ?></div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-sm-5">
                        <label for="tezina_kg" class="form-label">Težina</label>
                        <div class="input-group has-validation">
                            <input type="number" id="tezina_kg" name="tezina_kg" step="0.01" min="0.01" max="999.99" required
                                   class="form-control <?= $klasa_polja('tezina_kg') ?>"
                                   value="<?= e($unos['tezina_kg']) ?>" placeholder="0,00">
                            <span class="input-group-text">kg</span>
                            <div class="invalid-feedback"><?= e($greske['tezina_kg'] ?? 'Unesite težinu od 0,01 do 999,99 kg.') ?></div>
                        </div>
                    </div>
                    <div class="col-sm-7">
                        <label for="kurir_id" class="form-label">Kurir <span class="text-secondary fw-normal">(opciono)</span></label>
                        <select id="kurir_id" name="kurir_id" class="form-select <?= $klasa_polja('kurir_id') ?>">
                            <option value="">Dodeliću kasnije</option>
                            <?php foreach ($kuriri as $kurir): ?>
                                <option value="<?= (int) $kurir['id'] ?>" <?= $unos['kurir_id'] === (string) $kurir['id'] ? 'selected' : '' ?>>
                                    <?= e($kurir['korisnicko_ime']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($greske['kurir_id'] ?? '') ?></div>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-check-lg me-1"></i> Kreiraj pošiljku</button>
                    <a href="dashboard.php" class="btn btn-light">Odustani</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
