<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Kontakt (3.80.0): Überschrift, optional Kennzeichnung und Text, darunter Telefon und E-Mail als Links zum Anrufen und Schreiben. Ein Link entsteht nur aus
 * dem, was nach Nummer bzw. Adresse aussieht (strenges Muster) — alles andere bleibt maskierter Text. Der tel:-Link trägt nur Ziffern und ein führendes +,
 * zu sehen ist die Nummer, wie sie eingegeben wurde. Ohne Telefon und ohne E-Mail wird der Abschnitt nicht gebaut.
 * @var array $b @var Endo\Lp\Kontext $k @var int $nr
 */
$telefon = trim((string) ($b['telefon'] ?? ''));
$email = trim((string) ($b['email'] ?? ''));
if ($telefon === '' && $email === '') {
    return;
}
$nummer = preg_match('~^\+?[0-9][0-9 ()/-]{4,38}\z~', $telefon) === 1 ? (string) preg_replace('/(?!^\+)[^0-9]/', '', str_starts_with($telefon, '+') ? str_replace('(0)', '', $telefon) : $telefon) : '';
$nummer = preg_match('/^\+?[0-9]{5,20}\z/', $nummer) === 1 ? $nummer : '';   // dieselbe Regel wie der Prüfer; „+43 (0) 664“ wählt ohne die (0)
$adresse = preg_match('/^[A-Za-z0-9._+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}\z/', $email) === 1 ? $email : '';
?>
<?= $k->oeffnen($b, $nr) ?>

<div class="lp-block-innen container">
<?php if (($b['kennzeichnung'] ?? '') !== ''): ?>
<p class="lp-kontakt-kennzeichnung"<?= $k->feld($nr, 'kennzeichnung') ?>><?= $k->e($b['kennzeichnung']) ?></p>
<?php endif ?>
<?= $k->titel($nr, $b['titel']) ?>

<?php if (($b['text'] ?? '') !== ''): ?>
<div class="lp-kontakt-text">
<?= $k->absaetze($b['text'], feld: $k->feld($nr, 'text')) ?>

</div>
<?php endif ?>
<ul class="lp-kontakt-wege" role="list">
<?php if ($telefon !== ''): ?>
<li class="lp-kontakt-weg">Telefon: <?= $nummer !== '' ? '<a href="tel:' . $k->e($nummer) . '"' . $k->feld($nr, 'telefon') . '>' . $k->e($telefon) . '</a>' : '<span' . $k->feld($nr, 'telefon') . '>' . $k->e($telefon) . '</span>' ?></li>
<?php endif ?>
<?php if ($email !== ''): ?>
<li class="lp-kontakt-weg"><span class="lp-ohne-umbruch">E-Mail</span>: <?= $adresse !== '' ? '<a href="mailto:' . $k->e($adresse) . '"' . $k->feld($nr, 'email') . '>' . $k->e($email) . '</a>' : '<span' . $k->feld($nr, 'email') . '>' . $k->e($email) . '</span>' ?></li>
<?php endif ?>
</ul>
</div>
</section>
