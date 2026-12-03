<?php
// Pomoćne funkcije koje koriste sve stranice aplikacije.

// ---------------------------------------------------------------------
//  Konstante: statusi pošiljke i uloge korisnika
// ---------------------------------------------------------------------

// Redosled statusa je bitan: pošiljka ide Primljeno → U transportu → Isporučeno
const STATUSI = [
    'primljeno'    => ['naziv' => 'Primljeno',    'ikonica' => 'box-seam'],
    'u_transportu' => ['naziv' => 'U transportu', 'ikonica' => 'truck'],
    'isporuceno'   => ['naziv' => 'Isporučeno',   'ikonica' => 'check2-circle'],
];

const ULOGE = [
    'admin'    => ['naziv' => 'Administrator', 'ikonica' => 'shield-lock'],
    'operater' => ['naziv' => 'Operater',      'ikonica' => 'headset'],
    'kurir'    => ['naziv' => 'Kurir',         'ikonica' => 'truck'],
];

// ---------------------------------------------------------------------
//  Ispis i navigacija
// ---------------------------------------------------------------------

// Bezbedan ispis teksta u HTML (zaštita od XSS napada)
function e($tekst): string
{
    return htmlspecialchars((string) $tekst, ENT_QUOTES, 'UTF-8');
}

// Preusmeravanje na drugu stranicu i prekid izvršavanja skripte
function preusmeri(string $adresa): void
{
    header('Location: ' . $adresa);
    exit;
}

// Početna stranica (kontrolna tabla) za svaku ulogu
function pocetna_stranica(string $uloga): string
{
    return match ($uloga) {
        'admin'    => 'admin/dashboard.php',
        'operater' => 'operater/dashboard.php',
        'kurir'    => 'kurir/dashboard.php',
        default    => 'index.php',
    };
}

// Čita jedno polje iz $_GET ili $_POST kao tekst (podrazumevano bez razmaka na krajevima).
// Ako polje ne postoji ili je poslat niz umesto teksta, vraća prazan string.
// Lozinke se čitaju sa $skrati = false (razmaci su deo lozinke).
function ulaz(array $izvor, string $kljuc, bool $skrati = true): string
{
    $vrednost = $izvor[$kljuc] ?? '';
    if (!is_scalar($vrednost)) {
        return '';
    }
    return $skrati ? trim((string) $vrednost) : (string) $vrednost;
}

// Pretvara vrednost iz forme u ceo broj; vraća null ako vrednost nije ispravan broj
function ceo_broj($vrednost): ?int
{
    $broj = filter_var($vrednost, FILTER_VALIDATE_INT);
    return $broj === false ? null : $broj;
}

function formatiraj_datum(?string $datum, bool $sa_vremenom = true): string
{
    if (!$datum) {
        return '—';
    }
    return date($sa_vremenom ? 'd.m.Y. H:i' : 'd.m.Y.', strtotime($datum));
}

// Obojen bedž sa ikonicom za status pošiljke
function status_bedz(string $status): string
{
    $info = STATUSI[$status] ?? ['naziv' => $status, 'ikonica' => 'question-circle'];
    return '<span class="status-bedz status-' . e($status) . '">'
         . '<i class="bi bi-' . $info['ikonica'] . '"></i>' . e($info['naziv']) . '</span>';
}

// Bedž sa nazivom uloge korisnika
function uloga_bedz(string $uloga): string
{
    $info = ULOGE[$uloga] ?? ['naziv' => $uloga, 'ikonica' => 'person'];
    return '<span class="uloga-bedz uloga-' . e($uloga) . '">'
         . '<i class="bi bi-' . $info['ikonica'] . '"></i>' . e($info['naziv']) . '</span>';
}

// Prazno stanje: ikonica i kratka poruka umesto prazne tabele.
// $dugme je opcioni HTML (npr. link "Nova pošiljka") i mora biti već bezbedan.
function prazno_stanje(string $ikonica, string $naslov, string $tekst, string $dugme = ''): string
{
    return '<div class="prazno-stanje">'
         . '<div class="prazno-stanje-ikonica"><i class="bi bi-' . e($ikonica) . '"></i></div>'
         . '<h3>' . e($naslov) . '</h3><p>' . e($tekst) . '</p>' . $dugme
         . '</div>';
}

// ---------------------------------------------------------------------
//  Autentifikacija i provera uloge
// ---------------------------------------------------------------------

// Poziva se na vrhu svake zaštićene stranice, npr. proveri_ulogu(['admin']).
// Vraća podatke o prijavljenom korisniku ili preusmerava ako pristup nije dozvoljen.
function proveri_ulogu(array $dozvoljene_uloge): array
{
    global $pdo;

    // 1. Korisnik nije prijavljen → stranica za prijavu
    if (empty($_SESSION['korisnik_id'])) {
        postavi_poruku('upozorenje', 'Prijavite se da biste nastavili.');
        preusmeri(OSNOVA . 'login.php');
    }

    // 2. Podatke uvek čitamo iz baze, pa brisanje naloga ili promena uloge važe odmah
    $stmt = $pdo->prepare('SELECT id, korisnicko_ime, uloga FROM korisnici WHERE id = ?');
    $stmt->execute([$_SESSION['korisnik_id']]);
    $korisnik = $stmt->fetch();

    if (!$korisnik) {
        $_SESSION = [];
        postavi_poruku('greska', 'Vaš nalog više ne postoji. Obratite se administratoru.');
        preusmeri(OSNOVA . 'login.php');
    }
    $_SESSION['uloga'] = $korisnik['uloga'];
    $_SESSION['korisnicko_ime'] = $korisnik['korisnicko_ime'];

    // 3. Korisnik je prijavljen, ali njegova uloga nema pristup → njegova kontrolna tabla
    if (!in_array($korisnik['uloga'], $dozvoljene_uloge, true)) {
        postavi_poruku('greska', 'Nemate pravo pristupa toj stranici.');
        preusmeri(OSNOVA . pocetna_stranica($korisnik['uloga']));
    }

    return $korisnik;
}

// ---------------------------------------------------------------------
//  CSRF zaštita (token u sesiji + skriveno polje u svakoj POST formi)
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Skriveno polje koje se ubacuje u svaku POST formu
function csrf_polje(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Poziva se pre obrade svakog POST zahteva
function proveri_csrf(): void
{
    $poslati_token = $_POST['csrf_token'] ?? '';
    if (!is_string($poslati_token) || !hash_equals(csrf_token(), $poslati_token)) {
        postavi_poruku('greska', 'Zahtev nije ispravan ili je sesija istekla. Pokušajte ponovo.');
        preusmeri($_SERVER['REQUEST_URI']);
    }
}

// ---------------------------------------------------------------------
//  Flash poruke (prikazuju se jednom, posle preusmeravanja)
// ---------------------------------------------------------------------

// $tip: 'uspeh', 'greska', 'upozorenje' ili 'info'
function postavi_poruku(string $tip, string $tekst): void
{
    $_SESSION['poruke'][] = ['tip' => $tip, 'tekst' => $tekst];
}

function prikazi_poruke(): void
{
    $izgled = [
        'uspeh'      => ['success', 'check-circle-fill'],
        'greska'     => ['danger', 'x-circle-fill'],
        'upozorenje' => ['warning', 'exclamation-triangle-fill'],
        'info'       => ['info', 'info-circle-fill'],
    ];

    foreach ($_SESSION['poruke'] ?? [] as $poruka) {
        [$klasa, $ikonica] = $izgled[$poruka['tip']] ?? $izgled['info'];
        echo '<div class="alert alert-' . $klasa . ' alert-dismissible fade show" role="alert">'
           . '<i class="bi bi-' . $ikonica . ' me-2"></i>' . e($poruka['tekst'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zatvori"></button>'
           . '</div>';
    }
    unset($_SESSION['poruke']);
}

// ---------------------------------------------------------------------
//  Pošiljke
// ---------------------------------------------------------------------

// Generiše jedinstven kod za praćenje u obliku EE-123456
function generisi_kod(PDO $pdo): string
{
    $provera = $pdo->prepare('SELECT 1 FROM posiljke WHERE kod_za_pracenje = ?');
    do {
        $kod = 'EE-' . random_int(100000, 999999);
        $provera->execute([$kod]);
    } while ($provera->fetchColumn()); // ako kod već postoji, generišemo novi

    return $kod;
}

// Upisuje promenu statusa u istoriju (za vremensku liniju na stranici za praćenje)
function zapisi_istoriju(PDO $pdo, int $posiljka_id, string $status, int $korisnik_id): void
{
    $stmt = $pdo->prepare('INSERT INTO istorija_statusa (posiljka_id, status, promenio_id) VALUES (?, ?, ?)');
    $stmt->execute([$posiljka_id, $status, $korisnik_id]);
}

// Sledeći dozvoljeni status za kurira (kurir pomera pošiljku samo unapred)
function sledeci_status(string $status): ?string
{
    return match ($status) {
        'primljeno'    => 'u_transportu',
        'u_transportu' => 'isporuceno',
        default        => null,
    };
}

// Spisak svih kurira (za padajuće liste i filtere)
function ucitaj_kurire(PDO $pdo): array
{
    return $pdo->query("SELECT id, korisnicko_ime FROM korisnici WHERE uloga = 'kurir' ORDER BY korisnicko_ime")
               ->fetchAll();
}

// Čita filtere iz adrese stranice (?pretraga=...&status=...&kurir=...)
function filteri_iz_zahteva(): array
{
    return [
        'pretraga' => ulaz($_GET, 'pretraga'),
        'status'   => ulaz($_GET, 'status'),
        'kurir'    => ulaz($_GET, 'kurir'),
    ];
}

// Učitava pošiljke sa imenima operatera i kurira, uz opcione filtere.
// Upit se sastavlja dinamički, ali sve vrednosti idu kroz prepared statement.
function ucitaj_posiljke(PDO $pdo, array $filteri = [], ?int $limit = null): array
{
    $uslovi = [];
    $parametri = [];

    // Pretraga po kodu, pošiljaocu ili adresi
    if (($filteri['pretraga'] ?? '') !== '') {
        $trazi = '%' . addcslashes($filteri['pretraga'], '%_\\') . '%';
        $uslovi[] = '(p.kod_za_pracenje LIKE ? OR p.posiljalac LIKE ? OR p.adresa_primaoca LIKE ?)';
        array_push($parametri, $trazi, $trazi, $trazi);
    }

    // Filter po statusu (samo dozvoljene vrednosti)
    if (isset(STATUSI[$filteri['status'] ?? ''])) {
        $uslovi[] = 'p.status = ?';
        $parametri[] = $filteri['status'];
    }

    // Filter po kuriru: 'bez' = nedodeljene, broj = ID kurira
    $kurir = $filteri['kurir'] ?? '';
    if ($kurir === 'bez') {
        $uslovi[] = 'p.kurir_id IS NULL';
    } elseif (ceo_broj($kurir) !== null) {
        $uslovi[] = 'p.kurir_id = ?';
        $parametri[] = (int) $kurir;
    }

    $sql = 'SELECT p.*, op.korisnicko_ime AS operater_ime, ku.korisnicko_ime AS kurir_ime
            FROM posiljke p
            LEFT JOIN korisnici op ON op.id = p.kreirao_id
            LEFT JOIN korisnici ku ON ku.id = p.kurir_id';
    if ($uslovi) {
        $sql .= ' WHERE ' . implode(' AND ', $uslovi);
    }
    $sql .= ' ORDER BY p.datum_kreiranja DESC, p.id DESC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int) $limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametri);
    return $stmt->fetchAll();
}
