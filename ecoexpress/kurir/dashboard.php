<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['kurir']);
$kurir_id = (int) $korisnik['id'];

// ---------------------------------------------------------------------
//  Promena statusa – kurir sme da menja SAMO svoje pošiljke i samo unapred
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();

    $posiljka_id = ceo_broj($_POST['posiljka_id'] ?? '');
    $novi_status = ulaz($_POST, 'novi_status');

    // Pošiljku tražimo po ID-ju I po kuriru – tuđa pošiljka se neće ni pronaći
    $stmt = $pdo->prepare('SELECT id, kod_za_pracenje, status FROM posiljke WHERE id = ? AND kurir_id = ?');
    $stmt->execute([$posiljka_id, $kurir_id]);
    $posiljka = $stmt->fetch();

    if (!$posiljka) {
        postavi_poruku('greska', 'Ta pošiljka nije dodeljena vama.');
    } elseif (sledeci_status($posiljka['status']) !== $novi_status) {
        // Dozvoljen je samo sledeći korak: primljeno → u transportu → isporučeno
        postavi_poruku('greska', 'Ova promena statusa nije dozvoljena.');
    } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE posiljke SET status = ? WHERE id = ? AND kurir_id = ?');
        $stmt->execute([$novi_status, $posiljka['id'], $kurir_id]);
        zapisi_istoriju($pdo, $posiljka['id'], $novi_status, $kurir_id);
        $pdo->commit();

        postavi_poruku('uspeh', "Pošiljka {$posiljka['kod_za_pracenje']}: " . STATUSI[$novi_status]['naziv'] . '.');
    }
    $prikaz = ulaz($_GET, 'prikaz');
    preusmeri('dashboard.php' . ($prikaz !== '' ? '?prikaz=' . urlencode($prikaz) : ''));
}

// ---------------------------------------------------------------------
//  Statistika: za preuzimanje, u transportu, isporučeno danas
// ---------------------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(status = 'primljeno'), 0)    AS za_preuzimanje,
        COALESCE(SUM(status = 'u_transportu'), 0) AS u_transportu
    FROM posiljke WHERE kurir_id = ?
");
$stmt->execute([$kurir_id]);
$broj = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT p.id)
    FROM posiljke p
    JOIN istorija_statusa i ON i.posiljka_id = p.id AND i.status = 'isporuceno'
    WHERE p.kurir_id = ? AND p.status = 'isporuceno' AND DATE(i.vreme) = CURDATE()
");
$stmt->execute([$kurir_id]);
$broj['isporuceno_danas'] = $stmt->fetchColumn();

// ---------------------------------------------------------------------
//  Lista pošiljaka za izabrani prikaz
// ---------------------------------------------------------------------
$prikazi = [
    'aktivne'      => ['naslov' => 'Aktivne pošiljke',    'uslov' => "p.status <> 'isporuceno'"],
    'primljeno'    => ['naslov' => 'Za preuzimanje',      'uslov' => "p.status = 'primljeno'"],
    'u_transportu' => ['naslov' => 'U transportu',        'uslov' => "p.status = 'u_transportu'"],
    'isporuceno'   => ['naslov' => 'Isporučene pošiljke', 'uslov' => "p.status = 'isporuceno'"],
];
$prikaz = ulaz($_GET, 'prikaz');
if (!isset($prikazi[$prikaz])) {
    $prikaz = 'aktivne';
}

// Uslov dolazi iz našeg niza (ne od korisnika), a ID kurira ide kao parametar
$stmt = $pdo->prepare("
    SELECT p.id, p.kod_za_pracenje, p.posiljalac, p.adresa_primaoca, p.tezina_kg, p.status,
           (SELECT MAX(i.vreme) FROM istorija_statusa i WHERE i.posiljka_id = p.id) AS poslednja_promena
    FROM posiljke p
    WHERE p.kurir_id = ? AND {$prikazi[$prikaz]['uslov']}
    ORDER BY FIELD(p.status, 'u_transportu', 'primljeno', 'isporuceno'), poslednja_promena DESC
");
$stmt->execute([$kurir_id]);
$posiljke = $stmt->fetchAll();

// Tekst dugmeta za sledeći korak
$dugme_za_status = [
    'u_transportu' => ['tekst' => 'Preuzeo sam – krećem', 'ikonica' => 'truck'],
    'isporuceno'   => ['tekst' => 'Označi kao isporučeno', 'ikonica' => 'check2-circle'],
];

$naslov = 'Moje pošiljke danas';
$podnaslov = date('d.m.Y.') . ' · srećna vožnja, ' . $korisnik['korisnicko_ime'] . '!';
$aktivna = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<!-- Statistika – kartice služe i kao filter -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <a href="?prikaz=primljeno" class="stat-kartica <?= $prikaz === 'primljeno' ? 'aktivna' : '' ?>">
            <span class="stat-ikonica ikonica-siva"><i class="bi bi-box-seam"></i></span>
            <div>
                <div class="stat-broj"><?= (int) $broj['za_preuzimanje'] ?></div>
                <div class="stat-naziv">Za preuzimanje</div>
            </div>
        </a>
    </div>
    <div class="col-4">
        <a href="?prikaz=u_transportu" class="stat-kartica <?= $prikaz === 'u_transportu' ? 'aktivna' : '' ?>">
            <span class="stat-ikonica ikonica-narandzasta"><i class="bi bi-truck"></i></span>
            <div>
                <div class="stat-broj"><?= (int) $broj['u_transportu'] ?></div>
                <div class="stat-naziv">U transportu</div>
            </div>
        </a>
    </div>
    <div class="col-4">
        <a href="?prikaz=isporuceno" class="stat-kartica <?= $prikaz === 'isporuceno' ? 'aktivna' : '' ?>">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-check2-circle"></i></span>
            <div>
                <div class="stat-broj"><?= (int) $broj['isporuceno_danas'] ?></div>
                <div class="stat-naziv">Isporučeno danas</div>
            </div>
        </a>
    </div>
</div>

<div class="sekcija-zaglavlje">
    <h2><?= e($prikazi[$prikaz]['naslov']) ?> <span class="tekst-sitan fw-normal">(<?= count($posiljke) ?>)</span></h2>
    <?php if ($prikaz !== 'aktivne'): ?>
        <a href="dashboard.php" class="btn btn-light btn-sm"><i class="bi bi-x-lg me-1"></i> Prikaži aktivne</a>
    <?php endif; ?>
</div>

<?php if ($posiljke): ?>
    <div class="row g-3">
        <?php foreach ($posiljke as $p): ?>
            <?php $sledeci = sledeci_status($p['status']); ?>
            <div class="col-md-6 col-xxl-4">
                <div class="posiljka-kartica">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <span class="kod fs-5"><?= e($p['kod_za_pracenje']) ?></span>
                        <?= status_bedz($p['status']) ?>
                    </div>

                    <div>
                        <div class="podatak"><i class="bi bi-geo-alt"></i><strong><?= e($p['adresa_primaoca']) ?></strong></div>
                        <div class="podatak"><i class="bi bi-person"></i><span>Pošiljalac: <?= e($p['posiljalac']) ?></span></div>
                        <div class="podatak"><i class="bi bi-box2"></i><span><?= e(number_format((float) $p['tezina_kg'], 2, ',', '.')) ?> kg</span></div>
                        <div class="podatak tekst-sitan"><i class="bi bi-clock"></i><span>Poslednja promena: <?= e(formatiraj_datum($p['poslednja_promena'])) ?></span></div>
                    </div>

                    <?php if ($sledeci): ?>
                        <!-- Jedno dugme = sledeći korak u isporuci -->
                        <form method="POST" action="?prikaz=<?= e($prikaz) ?>">
                            <?= csrf_polje() ?>
                            <input type="hidden" name="posiljka_id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="novi_status" value="<?= $sledeci ?>">
                            <button type="submit" class="btn <?= $sledeci === 'isporuceno' ? 'btn-primary' : 'btn-outline-primary' ?> w-100">
                                <i class="bi bi-<?= $dugme_za_status[$sledeci]['ikonica'] ?> me-1"></i> <?= e($dugme_za_status[$sledeci]['tekst']) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="kartica">
        <?= $prikaz === 'aktivne'
            ? prazno_stanje('cup-hot', 'Nemate aktivnih pošiljaka', 'Kada vam operater dodeli novu pošiljku, pojaviće se ovde.')
            : prazno_stanje('inbox', 'Nema pošiljaka u ovom prikazu', 'Izaberite drugi status iznad.') ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
