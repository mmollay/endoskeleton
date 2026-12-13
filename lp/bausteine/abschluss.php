<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/** Abschluss: letzter Aufruf mit Knopf, auf Akzentfläche oder schlicht. @var array $b @var Endo\Lp\Kontext $k @var int $nr */
$knopf = $k->knopf($b['knopf'], $k->feld($nr, 'knopf.text'));
if ($knopf === '' && trim($b['text'] ?? '') === '') {
    return;   // 3.86.0: Ohne Text und mit einem Knopf ins Leere (Ziel abgeschaltet) bliebe nur ein leeres Band mit einer Überschrift.
}
?>
<?= $k->oeffnen($b, $nr) ?>

<div class="lp-block-innen container">
<?= $k->titel($nr, $b['titel']) ?>

<?php if (($b['text'] ?? '') !== ''): ?>
<div class="lp-abschluss-text">
<?= $k->absaetze($b['text'], feld: $k->feld($nr, 'text')) ?>

</div>
<?php endif ?>
<?= $knopf ?>

</div>
</section>
