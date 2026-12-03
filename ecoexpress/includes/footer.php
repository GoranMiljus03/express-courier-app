<?php // Kraj sadržaja panela, centrirano podnožje i zajednički modal za potvrdu brisanja ?>
</main>

<footer class="panel-footer">
    <div class="container-xl">
        &copy; <?= date('Y') ?> EcoExpress ·
        <a href="<?= OSNOVA ?>index.php" target="_blank"><i class="bi bi-search me-1"></i>Javno praćenje pošiljke</a>
    </div>
</footer>

<!--
    Modal za potvrdu brisanja. Dugme koje ga otvara nosi podatke:
    data-akcija (stranica koja briše), data-id (ID zapisa) i data-naziv (tekst u poruci).
    Popunjavanje modala radi assets/js/app.js.
-->
<div class="modal fade" id="modalBrisanje" tabindex="-1" aria-labelledby="modalBrisanjeNaslov" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formaBrisanje">
            <?= csrf_polje() ?>
            <input type="hidden" name="obrisi_id" value="">
            <div class="modal-body text-center p-4">
                <div class="modal-ikonica-opasnost"><i class="bi bi-trash3"></i></div>
                <h2 class="h5 mb-2" id="modalBrisanjeNaslov">Potvrda brisanja</h2>
                <p class="text-secondary mb-0">
                    Da li sigurno želite da obrišete <strong data-naziv-brisanja></strong>?<br>
                    Ova akcija se ne može poništiti.
                </p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center gap-2">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Odustani</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-trash3 me-1"></i> Obriši</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= OSNOVA ?>assets/js/app.js"></script>
</body>
</html>
