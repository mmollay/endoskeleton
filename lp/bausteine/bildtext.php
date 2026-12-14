<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Text mit Bild (3.90.0): Überschrift, Text und auf Wunsch ein Knopf neben einem Bild — rechts (Vorgabe) oder links, auf dem Handy über dem
 * Text. Im HTML steht die Textspalte vor dem Bild (Lesereihenfolge: Überschrift zuerst); die Lage des Bildes setzt lp.css.
 * @var array $b @var Endo\Lp\Kontext $k @var int $nr
 */
?>
<?= $k->oeffnen($b, $nr) ?>

<div class="lp-block-innen container">
<div class="lp-bildtext-inhalt">
<div class="lp-bildtext-text">
<?= $k->titel($nr, $b['titel']) ?>

<?= $k->absaetze($b['text'], feld: $k->feld($nr, 'text')) ?>

<?php if (isset($b['knopf'])): ?>
<?= $k->knopf($b['knopf'], $k->feld($nr, 'knopf.text')) ?>

<?php endif ?>
</div>
<?= $k->bild($b['bild'], 'lp-bildtext-bild', false, false, 'halb') ?>

</div>
</div>
</section>
