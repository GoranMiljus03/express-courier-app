<?php
// Obrada svih operaterskih akcija nad postojećim pošiljkama:
// promena statusa, dodela kurira i brisanje. Stranica nema izgled –
// posle akcije vraća korisnika tamo odakle je došao, uz flash poruku.
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['operater']);

// Povratak na stranicu sa koje je forma poslata (dozvoljene su samo naše stranice).
// Modal za brisanje šalje ovu vrednost u adresi forme (?nazad=...), ostale forme kao skriveno polje.
$nazad = ulaz($_POST, 'nazad') ?: ulaz($_GET, 'nazad');
if (!preg_match('/^(dashboard|pregled_posiljki)\.php(\?[A-Za-z0-9_=&%+.\-]*)?$/', $nazad)) {
    $nazad = 'pregled_posiljki.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    preusmeri($nazad);
}
proveri_csrf();

// Pošiljka nad kojom se radi (brisanje stiže iz modala kao obrisi_id)
$posiljka_id = ceo_broj($_POST['posiljka_id'] ?? $_POST['obrisi_id'] ?? '');
$stmt = $pdo->prepare('SELECT id, kod_za_pracenje, status FROM posiljke WHERE id = ?');
$stmt->execute([$posiljka_id]);
$posiljka = $stmt->fetch();

if (!$posiljka) {
    postavi_poruku('greska', 'Pošiljka ne postoji.');
    preusmeri($nazad);
}
$kod = $posiljka['kod_za_pracenje'];

// ---------------------------------------------------------------------
//  1. Brisanje pošiljke (istorija statusa se briše automatski – CASCADE)
// ---------------------------------------------------------------------
if (isset($_POST['obrisi_id'])) {
    $pdo->prepare('DELETE FROM posiljke WHERE id = ?')->execute([$posiljka['id']]);
    postavi_poruku('uspeh', "Pošiljka {$kod} je obrisana.");
    preusmeri($nazad);
}

// ---------------------------------------------------------------------
//  2. Promena statusa (operater može da postavi bilo koji status)
// ---------------------------------------------------------------------
if (isset($_POST['novi_status'])) {
    $novi_status = ulaz($_POST, 'novi_status');

    if (!isset(STATUSI[$novi_status])) {
        postavi_poruku('greska', 'Izabrani status ne postoji.');
    } elseif ($novi_status === $posiljka['status']) {
        postavi_poruku('info', "Pošiljka {$kod} već ima taj status.");
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE posiljke SET status = ? WHERE id = ?')->execute([$novi_status, $posiljka['id']]);
        zapisi_istoriju($pdo, $posiljka['id'], $novi_status, $korisnik['id']);
        $pdo->commit();

        postavi_poruku('uspeh', "Status pošiljke {$kod} je promenjen u „" . STATUSI[$novi_status]['naziv'] . '“.');
    }
    preusmeri($nazad);
}

// ---------------------------------------------------------------------
//  3. Dodela kurira (prazna vrednost = uklanjanje dodele)
// ---------------------------------------------------------------------
if (isset($_POST['kurir_id'])) {
    $kurir_id = ceo_broj($_POST['kurir_id']);

    if ($kurir_id === null) {
        $pdo->prepare('UPDATE posiljke SET kurir_id = NULL WHERE id = ?')->execute([$posiljka['id']]);
        postavi_poruku('info', "Pošiljka {$kod} više nema dodeljenog kurira.");
    } else {
        // Proveravamo da izabrani korisnik zaista postoji i da ima ulogu kurir
        $provera = $pdo->prepare("SELECT korisnicko_ime FROM korisnici WHERE id = ? AND uloga = 'kurir'");
        $provera->execute([$kurir_id]);
        $ime_kurira = $provera->fetchColumn();

        if ($ime_kurira === false) {
            postavi_poruku('greska', 'Izabrani kurir ne postoji.');
        } else {
            $pdo->prepare('UPDATE posiljke SET kurir_id = ? WHERE id = ?')->execute([$kurir_id, $posiljka['id']]);
            postavi_poruku('uspeh', "Pošiljka {$kod} je dodeljena kuriru {$ime_kurira}.");
        }
    }
    preusmeri($nazad);
}

postavi_poruku('greska', 'Nepoznata akcija.');
preusmeri($nazad);
