<?php
// Traka za pretragu i filtriranje pošiljaka (koriste je admin i operater).
// Očekuje promenljive $filteri (iz filteri_iz_zahteva()) i $kuriri (iz ucitaj_kurire()).
$ima_filtera = $filteri['pretraga'] !== '' || $filteri['status'] !== '' || $filteri['kurir'] !== '';
?>
<form method="GET" class="filter-traka" role="search">
    <div class="input-group polje-pretrage">
        <span class="input-group-text border-end-0"><i class="bi bi-search"></i></span>
        <input type="search" name="pretraga" class="form-control border-start-0 ps-0" value="<?= e($filteri['pretraga']) ?>"
               placeholder="Pretraga po kodu, pošiljaocu ili adresi" aria-label="Pretraga">
    </div>

    <select name="status" class="form-select" aria-label="Filter po statusu" data-auto-submit>
        <option value="">Svi statusi</option>
        <?php foreach (STATUSI as $kljuc => $status): ?>
            <option value="<?= $kljuc ?>" <?= $filteri['status'] === $kljuc ? 'selected' : '' ?>><?= e($status['naziv']) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="kurir" class="form-select" aria-label="Filter po kuriru" data-auto-submit>
        <option value="">Svi kuriri</option>
        <option value="bez" <?= $filteri['kurir'] === 'bez' ? 'selected' : '' ?>>Bez kurira</option>
        <?php foreach ($kuriri as $kurir): ?>
            <option value="<?= (int) $kurir['id'] ?>" <?= $filteri['kurir'] === (string) $kurir['id'] ? 'selected' : '' ?>>
                <?= e($kurir['korisnicko_ime']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-light"><i class="bi bi-funnel me-1"></i> Filtriraj</button>
    <?php if ($ima_filtera): ?>
        <a href="?" class="btn btn-link text-secondary text-decoration-none">Poništi</a>
    <?php endif; ?>
</form>
