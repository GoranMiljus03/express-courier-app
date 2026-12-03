// EcoExpress – mali dodaci interfejsu (bez biblioteka osim Bootstrap-a)

// 1. Modal za potvrdu brisanja: pre otvaranja upisujemo ID, naziv i adresu forme
//    na osnovu data-* atributa dugmeta koje je otvorilo modal.
const modalBrisanje = document.getElementById('modalBrisanje');
if (modalBrisanje) {
    modalBrisanje.addEventListener('show.bs.modal', function (dogadjaj) {
        const dugme = dogadjaj.relatedTarget;
        const forma = document.getElementById('formaBrisanje');

        forma.action = dugme.dataset.akcija || '';
        forma.querySelector('[name="obrisi_id"]').value = dugme.dataset.id;
        forma.querySelector('[data-naziv-brisanja]').textContent = dugme.dataset.naziv;
    });
}

// 2. Padajuće liste sa atributom data-auto-submit šalju formu odmah po izboru
//    (npr. dodela kurira ili promena uloge – jedan klik manje).
document.querySelectorAll('select[data-auto-submit]').forEach(function (lista) {
    lista.addEventListener('change', function () {
        lista.form.requestSubmit();
    });
});

// 3. Bootstrap validacija formi: prikaz grešaka tek kada korisnik pokuša slanje
document.querySelectorAll('form.needs-validation').forEach(function (forma) {
    forma.addEventListener('submit', function (dogadjaj) {
        if (!forma.checkValidity()) {
            dogadjaj.preventDefault();
            dogadjaj.stopPropagation();
        }
        forma.classList.add('was-validated');
    });
});
