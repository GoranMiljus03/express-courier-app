<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['admin']);

$greske = [];   // greške po poljima forme za dodavanje
$unos = ['korisnicko_ime' => '', 'uloga' => 'operater'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();

    // -----------------------------------------------------------------
    //  1. Brisanje korisnika (iz modala za potvrdu)
    // -----------------------------------------------------------------
    if (isset($_POST['obrisi_id'])) {
        $id = ceo_broj($_POST['obrisi_id']);

        // Administrator ne može da obriše samog sebe (provera na serveru)
        if ($id === (int) $korisnik['id']) {
            postavi_poruku('greska', 'Ne možete obrisati sopstveni nalog.');
        } else {
            $stmt = $pdo->prepare('SELECT korisnicko_ime FROM korisnici WHERE id = ?');
            $stmt->execute([$id]);
            $ime = $stmt->fetchColumn();

            if ($ime === false) {
                postavi_poruku('greska', 'Korisnik ne postoji.');
            } else {
                // Pošiljke ostaju u bazi: kreirao_id i kurir_id se automatski postavljaju na NULL
                $pdo->prepare('DELETE FROM korisnici WHERE id = ?')->execute([$id]);
                postavi_poruku('uspeh', "Korisnik „{$ime}“ je obrisan.");
            }
        }
        preusmeri('korisnici.php');
    }

    // -----------------------------------------------------------------
    //  2. Promena uloge postojećeg korisnika
    // -----------------------------------------------------------------
    if (ulaz($_POST, 'akcija') === 'promeni_ulogu') {
        $id = ceo_broj($_POST['korisnik_id'] ?? '');
        $nova_uloga = ulaz($_POST, 'uloga');

        if (!isset(ULOGE[$nova_uloga])) {
            postavi_poruku('greska', 'Izabrana uloga ne postoji.');
        } elseif ($id === (int) $korisnik['id']) {
            postavi_poruku('greska', 'Ne možete promeniti sopstvenu ulogu.');
        } else {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE korisnici SET uloga = ? WHERE id = ?');
            $stmt->execute([$nova_uloga, $id]);

            // Ako korisnik više nije kurir, njegove pošiljke se vraćaju na dodelu
            if ($nova_uloga !== 'kurir') {
                $pdo->prepare('UPDATE posiljke SET kurir_id = NULL WHERE kurir_id = ?')->execute([$id]);
            }
            $pdo->commit();

            postavi_poruku('uspeh', 'Uloga je promenjena u: ' . ULOGE[$nova_uloga]['naziv'] . '.');
        }
        preusmeri('korisnici.php');
    }

    // -----------------------------------------------------------------
    //  3. Dodavanje novog korisnika (uz validaciju svakog polja)
    // -----------------------------------------------------------------
    if (ulaz($_POST, 'akcija') === 'dodaj') {
        $unos['korisnicko_ime'] = ulaz($_POST, 'korisnicko_ime');
        $unos['uloga'] = ulaz($_POST, 'uloga');
        $lozinka = ulaz($_POST, 'lozinka', false);

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $unos['korisnicko_ime'])) {
            $greske['korisnicko_ime'] = 'Od 3 do 50 znakova: slova bez kvačica, brojevi, tačka, crta.';
        } else {
            $provera = $pdo->prepare('SELECT 1 FROM korisnici WHERE korisnicko_ime = ?');
            $provera->execute([$unos['korisnicko_ime']]);
            if ($provera->fetchColumn()) {
                $greske['korisnicko_ime'] = 'Korisničko ime je već zauzeto.';
            }
        }
        if (mb_strlen($lozinka) < 6) {
            $greske['lozinka'] = 'Lozinka mora imati najmanje 6 znakova.';
        }
        if (!isset(ULOGE[$unos['uloga']])) {
            $greske['uloga'] = 'Izaberite ulogu.';
        }

        if (!$greske) {
            // Lozinka se nikada ne čuva u čitljivom obliku, već kao heš
            $stmt = $pdo->prepare('INSERT INTO korisnici (korisnicko_ime, lozinka, uloga) VALUES (?, ?, ?)');
            $stmt->execute([$unos['korisnicko_ime'], password_hash($lozinka, PASSWORD_DEFAULT), $unos['uloga']]);

            postavi_poruku('uspeh', "Korisnik „{$unos['korisnicko_ime']}“ je dodat.");
            preusmeri('korisnici.php');
        }
    }
}

// Lista korisnika sa brojem pošiljaka dodeljenih kuririma
$korisnici = $pdo->query("
    SELECT k.id, k.korisnicko_ime, k.uloga, k.datum_kreiranja,
           (SELECT COUNT(*) FROM posiljke p WHERE p.kurir_id = k.id) AS broj_dodeljenih
    FROM korisnici k
    ORDER BY FIELD(k.uloga, 'admin', 'operater', 'kurir'), k.korisnicko_ime
")->fetchAll();

$naslov = 'Korisnici';
$podnaslov = 'Dodavanje i brisanje naloga i dodela uloga zaposlenima.';
$aktivna = 'korisnici';
require __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Forma za dodavanje korisnika -->
    <div class="col-xl-4">
        <div class="kartica">
            <div class="kartica-zaglavlje"><h2><i class="bi bi-person-plus me-2"></i>Novi korisnik</h2></div>
            <form method="POST" class="kartica-telo needs-validation" novalidate>
                <?= csrf_polje() ?>
                <input type="hidden" name="akcija" value="dodaj">

                <div class="mb-3">
                    <label for="korisnicko_ime" class="form-label">Korisničko ime</label>
                    <input type="text" id="korisnicko_ime" name="korisnicko_ime"
                           class="form-control <?= isset($greske['korisnicko_ime']) ? 'is-invalid' : '' ?>"
                           value="<?= e($unos['korisnicko_ime']) ?>" pattern="[A-Za-z0-9._\-]{3,50}" required>
                    <div class="invalid-feedback"><?= e($greske['korisnicko_ime'] ?? 'Od 3 do 50 znakova: slova bez kvačica, brojevi, tačka, crta.') ?></div>
                </div>

                <div class="mb-3">
                    <label for="lozinka" class="form-label">Lozinka</label>
                    <input type="password" id="lozinka" name="lozinka" minlength="6" autocomplete="new-password"
                           class="form-control <?= isset($greske['lozinka']) ? 'is-invalid' : '' ?>" required>
                    <div class="invalid-feedback"><?= e($greske['lozinka'] ?? 'Lozinka mora imati najmanje 6 znakova.') ?></div>
                </div>

                <div class="mb-4">
                    <label for="uloga" class="form-label">Uloga</label>
                    <select id="uloga" name="uloga" class="form-select <?= isset($greske['uloga']) ? 'is-invalid' : '' ?>" required>
                        <?php foreach (ULOGE as $kljuc => $uloga): ?>
                            <option value="<?= $kljuc ?>" <?= $unos['uloga'] === $kljuc ? 'selected' : '' ?>><?= e($uloga['naziv']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($greske['uloga'] ?? 'Izaberite ulogu.') ?></div>
                </div>

                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i> Sačuvaj korisnika</button>
            </form>
        </div>
    </div>

    <!-- Lista korisnika -->
    <div class="col-xl-8">
        <div class="kartica">
            <div class="kartica-zaglavlje">
                <h2>Svi korisnici</h2>
                <span class="tekst-sitan"><?= count($korisnici) ?> naloga</span>
            </div>
            <div class="table-responsive">
                <table class="table tabela table-hover">
                    <thead>
                        <tr><th>Korisnik</th><th>Uloga</th><th>Kreiran</th><th class="kolona-akcije">Akcije</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($korisnici as $k): ?>
                            <?php $ja = (int) $k['id'] === (int) $korisnik['id']; ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar"><?= e(mb_strtoupper(mb_substr($k['korisnicko_ime'], 0, 1))) ?></span>
                                        <div>
                                            <div class="fw-semibold">
                                                <?= e($k['korisnicko_ime']) ?>
                                                <?php if ($ja): ?><span class="tekst-sitan">(vi)</span><?php endif; ?>
                                            </div>
                                            <?php if ($k['uloga'] === 'kurir'): ?>
                                                <div class="tekst-sitan"><?= (int) $k['broj_dodeljenih'] ?> dodeljenih pošiljaka</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($ja): ?>
                                        <?= uloga_bedz($k['uloga']) ?>
                                    <?php else: ?>
                                        <!-- Promena uloge: forma se šalje odmah po izboru -->
                                        <form method="POST">
                                            <?= csrf_polje() ?>
                                            <input type="hidden" name="akcija" value="promeni_ulogu">
                                            <input type="hidden" name="korisnik_id" value="<?= (int) $k['id'] ?>">
                                            <select name="uloga" class="form-select form-select-sm w-auto" data-auto-submit
                                                    aria-label="Uloga korisnika <?= e($k['korisnicko_ime']) ?>">
                                                <?php foreach (ULOGE as $kljuc => $uloga): ?>
                                                    <option value="<?= $kljuc ?>" <?= $k['uloga'] === $kljuc ? 'selected' : '' ?>><?= e($uloga['naziv']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <noscript><button type="submit" class="btn btn-light btn-sm mt-1">Sačuvaj</button></noscript>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td class="tekst-sitan text-nowrap"><?= e(formatiraj_datum($k['datum_kreiranja'], false)) ?></td>
                                <td class="kolona-akcije">
                                    <?php if (!$ja): ?>
                                        <button type="button" class="btn btn-sm btn-brisanje" title="Obriši korisnika"
                                                data-bs-toggle="modal" data-bs-target="#modalBrisanje"
                                                data-id="<?= (int) $k['id'] ?>" data-naziv="korisnika <?= e($k['korisnicko_ime']) ?>">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
