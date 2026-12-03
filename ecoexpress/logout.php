<?php
require __DIR__ . '/includes/init.php';

// Brišemo sve podatke iz sesije i dodeljujemo novi ID sesije (stari postaje neupotrebljiv)
$_SESSION = [];
session_regenerate_id(true);

postavi_poruku('info', 'Uspešno ste se odjavili.');
preusmeri('login.php');
