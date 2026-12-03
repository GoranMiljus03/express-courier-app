# EcoExpress – napomene za pisanje završnog rada

Fajl sadrži materijal za poglavlja 3.2/3.3 (slučajevi korišćenja), 4.1/4.2 (delovi koda) i spisak slika za priloge.
Brojevi linija važe za trenutnu verziju koda. Ako menjaš fajlove, proveri ih pre nego što ih navedeš u radu.

---

## 1. Slučajevi korišćenja (poglavlja 3.2 i 3.3)

### Akteri

| Akter | Opis |
|---|---|
| Posetilac | Korisnik bez naloga koji prati pošiljku pomoću koda |
| Operater | Zaposleni na šalteru koji unosi pošiljke i dodeljuje ih kuririma |
| Kurir | Zaposleni koji preuzima i isporučuje dodeljene pošiljke |
| Administrator | Upravlja korisničkim nalozima i prati statistiku sistema |

Zajednički preduslov za sve zaposlene (operater, kurir, administrator): korisnik je prijavljen
(SK „Prijava na sistem“) i ima odgovarajuću ulogu. U suprotnom ga sistem preusmerava na stranicu za prijavu.

### Posetilac

**SK1 – Praćenje pošiljke**
- Akter: posetilac
- Preduslov: posetilac ima kod za praćenje (npr. EE-501457)
- Osnovni tok:
  1. Posetilac otvara početnu stranicu i unosi kod u polje „Pratite svoju pošiljku“.
  2. Sistem pronalazi pošiljku po kodu.
  3. Sistem prikazuje trenutni status, korake napretka (Primljeno → U transportu → Isporučeno) i vremensku liniju promena.
- Alternativni tok: 2a. Pošiljka ne postoji → sistem prikazuje poruku „Pošiljka nije pronađena“.

### Svi zaposleni

**SK2 – Prijava na sistem**
- Akter: operater, kurir ili administrator
- Preduslov: korisnik ima nalog
- Osnovni tok:
  1. Korisnik klikne „Prijava za zaposlene“ i unese korisničko ime i lozinku.
  2. Sistem proverava lozinku u odnosu na heš iz baze.
  3. Sistem otvara kontrolnu tablu koja odgovara ulozi korisnika.
- Alternativni tok: 2a. Podaci nisu ispravni → poruka „Pogrešno korisničko ime ili lozinka“.

**SK3 – Odjava sa sistema**
- Akter: svi prijavljeni korisnici
- Osnovni tok: korisnik klikne „Odjava“. Sistem briše sesiju i prikazuje stranicu za prijavu.

### Operater

**SK4 – Kreiranje nove pošiljke**
- Akter: operater
- Preduslov: operater je prijavljen
- Osnovni tok:
  1. Operater otvara „Nova pošiljka“.
  2. Unosi pošiljaoca, adresu primaoca i težinu, a opciono bira kurira.
  3. Sistem proverava podatke, generiše jedinstven kod (EE-xxxxxx), čuva pošiljku sa statusom „Primljeno“ i upisuje prvi zapis u istoriju.
  4. Sistem prikazuje poruku sa kodom za praćenje.
- Alternativni tok: 3a. Podaci nisu ispravni → sistem prikazuje greške pored polja.

**SK5 – Pregled i pretraga pošiljaka**
- Akter: operater
- Osnovni tok: operater otvara „Pošiljke“ i po potrebi pretražuje po kodu, pošiljaocu ili adresi i filtrira po statusu ili kuriru. Sistem prikazuje tabelu rezultata.

**SK6 – Promena statusa pošiljke**
- Akter: operater
- Osnovni tok: operater u tabeli otvara meni „Status“ i bira novi status. Sistem menja status, upisuje promenu u istoriju i prikazuje poruku o uspehu.

**SK7 – Dodela pošiljke kuriru**
- Akter: operater
- Preduslov: u sistemu postoji bar jedan kurir
- Osnovni tok: operater u tabeli ili na kontrolnoj tabli (lista „Čekaju dodelu kuriru“) bira kurira. Sistem proverava da izabrani korisnik ima ulogu kurir i čuva dodelu.

**SK8 – Brisanje pošiljke**
- Akter: operater
- Osnovni tok: operater klikne ikonicu za brisanje. Sistem prikazuje modal za potvrdu. Posle potvrde briše pošiljku i njenu istoriju.

### Kurir

**SK9 – Pregled dodeljenih pošiljaka**
- Akter: kurir
- Osnovni tok: kurir posle prijave vidi „Moje pošiljke danas“: broj pošiljaka za preuzimanje, u transportu i isporučenih danas, kao i kartice svojih aktivnih pošiljaka. Klikom na statistiku filtrira prikaz.
- Ograničenje: kurir vidi samo pošiljke kod kojih je `kurir_id` jednak njegovom ID-ju.

**SK10 – Ažuriranje statusa tokom isporuke**
- Akter: kurir
- Preduslov: pošiljka je dodeljena tom kuriru
- Osnovni tok:
  1. Kurir na kartici pošiljke klikne „Preuzeo sam – krećem“ (Primljeno → U transportu) ili „Označi kao isporučeno“ (U transportu → Isporučeno).
  2. Sistem na serveru proverava da je pošiljka njegova i da je u pitanju sledeći korak, menja status i upisuje istoriju.
- Alternativni tok: 2a. Pošiljka nije njegova ili je promena nedozvoljena → poruka o grešci, status ostaje isti.

### Administrator

**SK11 – Pregled statistike (kontrolna tabla)**
- Akter: administrator
- Osnovni tok: sistem prikazuje ukupan broj korisnika, ukupan broj pošiljaka, broj isporučenih pošiljaka, ukupnu težinu, raspodelu po statusu, broj pošiljaka po kuriru i poslednjih 5 pošiljaka.

**SK12 – Pregled svih pošiljaka**
- Akter: administrator
- Osnovni tok: administrator otvara „Sve pošiljke“, posebnu admin stranicu na kojoj su podaci samo za čitanje, sa pretragom i filterima po statusu i kuriru.

**SK13 – Dodavanje korisnika**
- Akter: administrator
- Osnovni tok: administrator unosi korisničko ime, lozinku i ulogu (administrator, operater ili kurir). Sistem proverava jedinstvenost imena i dužinu lozinke i čuva nalog sa heširanom lozinkom.

**SK14 – Promena uloge korisnika**
- Akter: administrator
- Osnovni tok: administrator u listi korisnika bira novu ulogu. Ako korisnik više nije kurir, njegove pošiljke se vraćaju na dodelu.
- Ograničenje: administrator ne može promeniti sopstvenu ulogu.

**SK15 – Brisanje korisnika**
- Akter: administrator
- Osnovni tok: administrator klikne brisanje i potvrdi u modalu. Sistem briše nalog, a pošiljke tog korisnika ostaju u bazi (veza se postavlja na NULL).
- Ograničenje: administrator ne može obrisati samog sebe (provera na serveru).

---

## 2. Delovi koda vredni prikaza (poglavlja 4.1 i 4.2)

### 4.1 Korisnički interfejs (posetilac, operater, kurir)

1. **Praćenje pošiljke i koraci napretka**: `index.php`, linije 7–23 (upit) i 63–102 (prikaz).
   Pronalazi pošiljku po kodu pomoću prepared statement-a i prikazuje korake napretka i vremensku liniju iz tabele `istorija_statusa`.

2. **Generisanje jedinstvenog koda za praćenje**: `includes/funkcije.php`, funkcija `generisi_kod()` (linija 202).
   Generiše kod EE-xxxxxx funkcijom `random_int` i ponavlja pokušaj dok ne dobije kod koji ne postoji u bazi.

3. **Kreiranje pošiljke sa validacijom i transakcijom**: `operater/nova_posiljka.php`, linije 9–51.
   Proverava svako polje na serveru, a zatim u jednoj transakciji upisuje pošiljku i prvi zapis u istoriju statusa.

4. **Promena statusa kod kurira (provera vlasništva na serveru)**: `kurir/dashboard.php`, linije 9–36.
   Pošiljka se traži uslovom `WHERE id = ? AND kurir_id = ?`, pa kurir ne može promeniti tuđu pošiljku ni ručno sastavljenim zahtevom. Funkcija `sledeci_status()` dozvoljava samo sledeći korak.

5. **Dinamička pretraga i filtriranje**: `includes/funkcije.php`, funkcija `ucitaj_posiljke()` (linija 249).
   Sastavlja WHERE uslove samo za filtere koji su zadati, a sve vrednosti prosleđuje kao parametre prepared statement-a (zaštita od SQL injekcije).

### 4.2 Administratorski panel i bezbednost

6. **Provera uloge na vrhu svake stranice**: `includes/funkcije.php`, funkcija `proveri_ulogu()` (linija 108).
   Čita korisnika iz baze pri svakom zahtevu, pa brisanje naloga ili promena uloge važe odmah. Korisnika bez prava preusmerava na stranicu za prijavu ili na njegovu kontrolnu tablu.

7. **CSRF zaštita**: `includes/funkcije.php`, funkcije `csrf_token()`, `csrf_polje()` i `proveri_csrf()` (linije 144–166).
   Svaka POST forma nosi nasumičan token iz sesije, a server ga poredi funkcijom `hash_equals` pre obrade zahteva.

8. **Statistika na admin kontrolnoj tabli**: `admin/dashboard.php`, linije 7–33.
   Agregatni upiti (`COUNT`, `SUM`, `GROUP BY`, `LEFT JOIN`) računaju ukupne brojeve, raspodelu po statusu i broj pošiljaka po kuriru.

9. **Upravljanje korisnicima**: `admin/korisnici.php`, linije 13–94.
   Brisanje sa zabranom brisanja sopstvenog naloga, promena uloge u transakciji (uz oslobađanje pošiljaka bivšeg kurira) i dodavanje korisnika sa `password_hash`.

10. **Flash poruke**: `includes/funkcije.php`, funkcije `postavi_poruku()` i `prikazi_poruke()` (linije 173–195).
    Poruka se čuva u sesiji, prikazuje se jednom posle preusmeravanja (obrazac Post/Redirect/Get) i zatim se briše.

Ako ti treba kratak primer za šemu baze: `ecoexpress_bp.sql`, tabele `posiljke` i `istorija_statusa`
sa stranim ključevima `ON DELETE SET NULL` i `ON DELETE CASCADE`.

---

## 3. Stranice za screenshot (prilozi)

Preporuka: pregledač u punoj širini (npr. 1366×768 ili 1920×1080) i prethodno importovani test podaci.

| # | Stranica | Adresa | Nalog | Šta treba da se vidi |
|---|---|---|---|---|
| 1 | Početna – hero | `/ecoexpress/` | – | Polje „Pratite svoju pošiljku“ i prednosti usluge |
| 2 | Rezultat praćenja | `/ecoexpress/?kod=EE-678039` | – | Kartica sa koracima (U transportu) i vremenska linija |
| 3 | Pošiljka nije pronađena | `/ecoexpress/?kod=EE-000000` | – | Poruka o grešci |
| 4 | Prijava | `/ecoexpress/login.php` | – | Forma za prijavu |
| 5 | Operater – kontrolna tabla | `operater/dashboard.php` | marko | Brze akcije, statistika, „Čekaju dodelu kuriru“ |
| 6 | Operater – nova pošiljka | `operater/nova_posiljka.php` | marko | Forma (po želji i sa prikazanim greškama validacije) |
| 7 | Operater – lista pošiljaka | `operater/pregled_posiljki.php` | marko | Tabela, bedževi statusa, izbor kurira |
| 8 | Operater – promena statusa | isto | marko | Otvoren meni „Status“ |
| 9 | Operater – potvrda brisanja | isto | marko | Modal „Potvrda brisanja“ |
| 10 | Kurir – moje pošiljke | `kurir/dashboard.php` | petar ili jelena | Statistika i kartice sa dugmetom za sledeći korak |
| 11 | Admin – kontrolna tabla | `admin/dashboard.php` | admin | Statistika, raspodela po statusu i po kuriru |
| 12 | Admin – sve pošiljke | `admin/posiljke.php` | admin | Tabela sa filterima (npr. filter „Bez kurira“) |
| 13 | Admin – korisnici | `admin/korisnici.php` | admin | Forma za novog korisnika i lista sa ulogama |
| 14 | Zabranjen pristup | kao kurir otvoriti `admin/dashboard.php` | petar | Poruka „Nemate pravo pristupa toj stranici.“ |
| 15 | Baza u phpMyAdmin-u | Designer prikaz baze `ecoexpress_bp` | – | Tri tabele i veze između njih (ER dijagram) |
