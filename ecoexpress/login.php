<?php
require __DIR__ . '/includes/init.php';

// Već prijavljen korisnik ide pravo na svoju kontrolnu tablu
if (!empty($_SESSION['korisnik_id'])) {
    preusmeri(pocetna_stranica($_SESSION['uloga'] ?? ''));
}

$korisnicko_ime = '';
$greska = null;

// Obrada forme za prijavu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    proveri_csrf();

    $korisnicko_ime = ulaz($_POST, 'korisnicko_ime');
    $lozinka = ulaz($_POST, 'lozinka', false);

    $stmt = $pdo->prepare('SELECT id, korisnicko_ime, lozinka, uloga FROM korisnici WHERE korisnicko_ime = ?');
    $stmt->execute([$korisnicko_ime]);
    $korisnik = $stmt->fetch();

    // Lozinka se proverava u odnosu na heš iz baze
    if ($korisnik && password_verify($lozinka, $korisnik['lozinka'])) {
        session_regenerate_id(true); // sprečava "session fixation" napad
        $_SESSION['korisnik_id'] = $korisnik['id'];
        $_SESSION['uloga'] = $korisnik['uloga'];
        $_SESSION['korisnicko_ime'] = $korisnik['korisnicko_ime'];

        postavi_poruku('uspeh', 'Dobro došli, ' . $korisnik['korisnicko_ime'] . '!');
        preusmeri(pocetna_stranica($korisnik['uloga']));
    }

    // Ista poruka za pogrešno ime i pogrešnu lozinku (ne otkrivamo koji nalozi postoje)
    $greska = 'Pogrešno korisničko ime ili lozinka.';
}

$naslov = 'Prijava za zaposlene';
require __DIR__ . '/includes/javni_header.php';
?>

<main class="login-strana dezen">
    <div class="login-kartica">
        <div class="text-center mb-4">
            <img src="<?= OSNOVA ?>assets/img/logo.svg" alt="" class="login-logo" width="56" height="56">
            <h1 class="h3 mb-1">Prijava za zaposlene</h1>
            <p class="text-secondary mb-0">Operateri, kuriri i administratori</p>
        </div>

        <?php prikazi_poruke(); ?>

        <?php if ($greska): ?>
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-x-circle-fill me-2"></i><?= e($greska) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="needs-validation" novalidate>
            <?= csrf_polje() ?>

            <div class="mb-3">
                <label for="korisnicko_ime" class="form-label">Korisničko ime</label>
                <input type="text" id="korisnicko_ime" name="korisnicko_ime" class="form-control form-control-lg"
                       value="<?= e($korisnicko_ime) ?>" autocomplete="username" required autofocus>
                <div class="invalid-feedback">Unesite korisničko ime.</div>
            </div>

            <div class="mb-4">
                <label for="lozinka" class="form-label">Lozinka</label>
                <input type="password" id="lozinka" name="lozinka" class="form-control form-control-lg"
                       autocomplete="current-password" required>
                <div class="invalid-feedback">Unesite lozinku.</div>
            </div>

            <button type="submit" class="btn btn-primary btn-lg w-100">
                Prijavi se <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="index.php" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Nazad na praćenje pošiljke</a>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/javni_footer.php'; ?>
