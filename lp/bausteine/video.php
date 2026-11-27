<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Video: YouTube mit zwei Klicks — bis zum Klick nur ein lokales Vorschaubild, keine Anfrage an den Anbieter (Kontext::videoStart);
 * lp.js setzt das iframe erst nach dem Klick ein, ohne JavaScript bleibt der Link. Mit anbieter „datei“ (3.62.0) ein eigenes Video aus dem
 * Seitenordner (Kontext::videoDatei), das Vorschaubild ist sein Startbild; mit ende_knopf (3.81.0) liegt nach dem Ende dieser Knopf mit
 * „Nochmal ansehen“ über dem Startbild. @var array $b @var Endo\Lp\Kontext $k @var int $nr
 */
$titel = (string) $b['titel'];
?>
<?= $k->oeffnen($b, $nr) ?>

<div class="lp-block-innen container">
<?= $k->titel($nr, $titel) ?>

<?php if ($b['variante'] === 'mit-text'): ?>
<div class="lp-video-text">
<?= $k->absaetze($b['text'] ?? '', feld: $k->feld($nr, 'text')) ?>

</div>
<?php endif ?>
<?= ($b['anbieter'] ?? 'youtube') === 'datei' ? $k->videoDatei($b['datei'], $titel, $b['vorschau'], $b['ende_knopf'] ?? null) : $k->videoStart($b['kennung'], $titel, $b['vorschau'], false, $b['variante'] === 'mit-text' ? 'neben-text' : 'spalte') ?>

</div>
</section>
