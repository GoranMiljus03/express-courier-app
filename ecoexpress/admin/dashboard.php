<?php
require __DIR__ . '/../includes/init.php';
$korisnik = proveri_ulogu(['admin']);

// ---------------------------------------------------------------------
//  Statistika celog sistema
// ---------------------------------------------------------------------
$broj_korisnika   = (int) $pdo->query('SELECT COUNT(*) FROM korisnici')->fetchColumn();
$broj_posiljaka   = (int) $pdo->query('SELECT COUNT(*) FROM posiljke')->fetchColumn();
$broj_isporucenih = (int) $pdo->query("SELECT COUNT(*) FROM posiljke WHERE status = 'isporuceno'")->fetchColumn();
$ukupna_tezina    = (float) $pdo->query('SELECT COALESCE(SUM(tezina_kg), 0) FROM posiljke')->fetchColumn();

// Broj pošiljaka po statusu, npr. ['primljeno' => 3, 'u_transportu' => 2, ...]
$po_statusu = array_fill_keys(array_keys(STATUSI), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS broj FROM posiljke GROUP BY status') as $red) {
    $po_statusu[$red['status']] = (int) $red['broj'];
}

// Broj pošiljaka po kuriru (LEFT JOIN da bi se videli i kuriri bez pošiljaka)
$po_kuriru = $pdo->query("
    SELECT k.korisnicko_ime,
           COUNT(p.id)                     AS ukupno,
           COALESCE(SUM(p.status = 'u_transportu'), 0) AS u_transportu,
           COALESCE(SUM(p.status = 'isporuceno'), 0)   AS isporuceno
    FROM korisnici k
    LEFT JOIN posiljke p ON p.kurir_id = k.id
    WHERE k.uloga = 'kurir'
    GROUP BY k.id, k.korisnicko_ime
    ORDER BY ukupno DESC, k.korisnicko_ime
")->fetchAll();
$bez_kurira = (int) $pdo->query('SELECT COUNT(*) FROM posiljke WHERE kurir_id IS NULL')->fetchColumn();

$poslednje = ucitaj_posiljke($pdo, [], 5);

$naslov = 'Kontrolna tabla';
$podnaslov = 'Statistika svih korisnika i pošiljaka u realnom vremenu.';
$aktivna = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<!-- Kartice sa statistikom -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-kartica">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-people"></i></span>
            <div>
                <div class="stat-broj"><?= $broj_korisnika ?></div>
                <div class="stat-naziv">Korisnika</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-kartica">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-boxes"></i></span>
            <div>
                <div class="stat-broj"><?= $broj_posiljaka ?></div>
                <div class="stat-naziv">Ukupno pošiljaka</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-kartica">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-check2-circle"></i></span>
            <div>
                <div class="stat-broj"><?= $broj_isporucenih ?></div>
                <div class="stat-naziv">Isporučeno</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-kartica">
            <span class="stat-ikonica ikonica-zelena"><i class="bi bi-box2"></i></span>
            <div>
                <div class="stat-broj"><?= e(number_format($ukupna_tezina, 1, ',', '.')) ?> <small class="fs-6">kg</small></div>
                <div class="stat-naziv">Ukupna težina</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Raspodela po statusu -->
    <div class="col-lg-5">
        <div class="kartica h-100">
            <div class="kartica-zaglavlje"><h2>Pošiljke po statusu</h2></div>
            <div class="kartica-telo">
                <?php foreach (STATUSI as $kljuc => $status): ?>
                    <?php $procenat = $broj_posiljaka ? round($po_statusu[$kljuc] / $broj_posiljaka * 100) : 0; ?>
                    <div class="raspodela-red">
                        <div class="d-flex justify-content-between">
                            <?= status_bedz($kljuc) ?>
                            <span class="fw-semibold"><?= $po_statusu[$kljuc] ?> <span class="tekst-sitan">(<?= $procenat ?>%)</span></span>
                        </div>
                        <div class="progress" role="progressbar" aria-label="<?= e($status['naziv']) ?>"
                             aria-valuenow="<?= $procenat ?>" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar traka-<?= $kljuc ?>" style="width: <?= $procenat ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Raspodela po kuriru -->
    <div class="col-lg-7">
        <div class="kartica h-100">
            <div class="kartica-zaglavlje">
                <h2>Pošiljke po kuriru</h2>
                <?php if ($bez_kurira): ?>
                    <a href="posiljke.php?kurir=bez" class="small text-decoration-none">
                        <i class="bi bi-exclamation-circle me-1"></i><?= $bez_kurira ?> bez kurira
                    </a>
                <?php endif; ?>
            </div>
            <?php if ($po_kuriru): ?>
                <div class="table-responsive">
                    <table class="table tabela">
                        <thead>
                            <tr><th>Kurir</th><th class="text-end">Ukupno</th><th class="text-end">U transportu</th><th class="text-end">Isporučeno</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($po_kuriru as $red): ?>
                                <tr>
                                    <td class="fw-semibold"><i class="bi bi-truck text-secondary me-2"></i><?= e($red['korisnicko_ime']) ?></td>
                                    <td class="text-end"><?= (int) $red['ukupno'] ?></td>
                                    <td class="text-end"><?= (int) $red['u_transportu'] ?></td>
                                    <td class="text-end"><?= (int) $red['isporuceno'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <?= prazno_stanje('truck', 'Nema kurira', 'Dodajte korisnika sa ulogom kurir.',
                    '<a href="korisnici.php" class="btn btn-primary btn-sm">Upravljanje korisnicima</a>') ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Poslednje pošiljke -->
<div class="kartica">
    <div class="kartica-zaglavlje">
        <h2>Poslednje pošiljke</h2>
        <a href="posiljke.php" class="btn btn-light btn-sm">Sve pošiljke <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <?php if ($poslednje): ?>
        <div class="table-responsive">
            <table class="table tabela table-hover">
                <thead>
                    <tr><th>Kod</th><th>Pošiljalac</th><th>Kurir</th><th>Status</th><th>Kreirano</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($poslednje as $p): ?>
                        <tr>
                            <td class="kod"><?= e($p['kod_za_pracenje']) ?></td>
                            <td><?= e($p['posiljalac']) ?></td>
                            <td><?= $p['kurir_ime'] ? e($p['kurir_ime']) : '<span class="tekst-sitan">Nije dodeljen</span>' ?></td>
                            <td><?= status_bedz($p['status']) ?></td>
                            <td class="tekst-sitan"><?= e(formatiraj_datum($p['datum_kreiranja'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?= prazno_stanje('inbox', 'Još nema pošiljaka', 'Pošiljke koje operateri kreiraju pojaviće se ovde.') ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
