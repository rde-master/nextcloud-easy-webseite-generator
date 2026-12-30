<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\Graphics;
use OCA\EasyWebseiteGenerator\Generator\RichText;

$orchestra = $site->orchestra;
if ($orchestra === null) {
	return;
}
$lineup = $orchestra->lineup;
if ($lineup !== null && $lineup->frontCount < 1 && $lineup->groups === []) {
	$lineup = null;
}
$hasFolds = $orchestra->rehearsals !== [] || $orchestra->repertoire !== [];
$hasText = trim($orchestra->text) !== '' || $hasFolds;
if (!$hasText && $lineup === null && $orchestra->image === null && $orchestra->gallery === []) {
	return;
}
?>
    <section class="karte rein" id="orchester">
<?php if ($orchestra->image !== null) { // Bild neben Text und Besetzung?>
      <div class="orchester">
        <div class="karte__innen stapel">
<?php } else { ?>
      <div class="karte__innen zweispaltig">
        <div class="stapel">
<?php } ?>
          <h2>Orchester</h2>
          <?= RichText::toHtml($orchestra->text) ?>

<?php if ($hasFolds) { ?>
          <div class="klappen">
<?php
	$rehearsals = $orchestra->rehearsals;
	$note = $orchestra->rehearsalNote;
	require __DIR__ . '/proben.php';
	if ($orchestra->repertoire !== []) { ?>
            <details class="klappe"><summary>Repertoire</summary><div class="klappe__innen"><ul class="schilder"><li><?= implode('</li><li>', array_map($e, $orchestra->repertoire)) ?></li></ul></div></details>
<?php } ?>
          </div>
<?php } ?>
<?php if ($orchestra->image === null) { ?>
        </div>
<?php } ?>
<?php if ($lineup !== null) { ?>
        <figure class="sitz">
          <?= Graphics::lineup($lineup) ?>

          <figcaption class="besetzung__text"><?php
	$caption = Graphics::lineupText($lineup);
	echo $e(mb_strtoupper(mb_substr($caption, 0, 1)) . mb_substr($caption, 1));
	?></figcaption>
        </figure>
<?php } ?>
<?php if ($orchestra->image !== null) { // Das Bild füllt die ganze Höhe und ist deshalb breiter als seine Spalte?>
        </div>
        <div><?= $assets->image($orchestra->image, '(min-width: 700px) 1112px, 100vw', ['loading' => 'lazy']) ?></div>
<?php } ?>
      </div>
<?php if ($orchestra->gallery !== []) { ?>
      <div class="galerie">
<?php foreach ($orchestra->gallery as $image) { ?>
      <?= $assets->image($image, '(min-width: 1160px) 260px, 50vw', ['loading' => 'lazy']) ?>

<?php } ?>
      </div>
<?php } ?>
    </section>
