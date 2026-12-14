<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Bildergalerie (3.91.0): 3 bis 12 Bilder im Raster (schmal eine, ab 30 rem zwei, ab 48 rem drei, ab 64 rem vier Spalten), je Bild ein Knopf
 * (Name = Alt-Text) und auf Wunsch eine Unterschrift. Der Knopf öffnet die Großansicht: ein <dialog> je Galerie, den lp.js mit showModal() zeigt
 * (Escape schließt, Pfeiltasten blättern, Fokus kehrt zum Knopf des zuletzt gezeigten Bildes zurück). Ohne JavaScript bleibt das Raster mit allen
 * Bildern und Unterschriften; der Dialog bleibt zu. Die Großansicht steht mit dem ersten Bild im HTML (Maße für den Prüfer); lp.js setzt Quelle, Fassungen und Maße des gewählten Bildes ein.
 * @var array $b @var Endo\Lp\Kontext $k @var int $nr
 */
$titel = trim((string) ($b['titel'] ?? ''));
$dialog = $k->id($nr, 'grossansicht');
?>
<?= $k->oeffnen($b, $nr, $titel === '' ? 'Bildergalerie' : null) ?>

<div class="lp-block-innen container">
<?php if ($titel !== ''): ?>
<?= $k->titel($nr, $b['titel']) ?>

<?php endif ?>
<ul class="lp-galerie-liste" role="list">
<?php foreach ($b['bilder'] as $i => $e): ?>
<li class="lp-galerie-eintrag">
<figure>
<button type="button" class="lp-galerie-knopf" aria-haspopup="dialog" aria-controls="<?= $dialog ?>">
<?= $k->bild($e['bild'], 'lp-galerie-bild', false, false, 'galerie') ?>

</button>
<?php if (trim((string) ($e['unterschrift'] ?? '')) !== ''): ?>
<figcaption class="lp-galerie-unterschrift"<?= $k->feld($nr, "bilder.$i.unterschrift") ?>><?= $k->e($e['unterschrift']) ?></figcaption>
<?php endif ?>
</figure>
</li>
<?php endforeach ?>
</ul>
<dialog class="lp-galerie-dialog" id="<?= $dialog ?>" role="dialog" aria-modal="true" aria-label="Großansicht" aria-describedby="<?= $dialog ?>-beschriftung">
<button type="button" class="lp-galerie-schliessen" data-lp-g="schliessen" aria-label="Großansicht schließen">×</button>
<?= $k->bild($b['bilder'][0]['bild'], 'lp-galerie-gross', false, false, 'voll') ?>

<p class="lp-galerie-beschriftung" id="<?= $dialog ?>-beschriftung"><span class="lp-galerie-text"></span> <span class="lp-galerie-zaehler"></span></p>
<button type="button" class="lp-galerie-blaettern" data-lp-g="zurueck" aria-label="Vorheriges Bild">‹</button>
<button type="button" class="lp-galerie-blaettern" data-lp-g="weiter" aria-label="Nächstes Bild">›</button>
</dialog>
</div>
</section>
