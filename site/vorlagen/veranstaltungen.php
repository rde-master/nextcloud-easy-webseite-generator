<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\GermanDate;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\RichText;

// Ein Karussell lohnt sich erst ab zwei Veranstaltungen, sonst steht jede in einem eigenen Block
$isCarousel = $site->highlightCarousel && count($highlights) > 1;
$tag = $isCarousel ? 'li' : 'section';
?>
<?php if ($isCarousel) { ?>
    <section class="veranstaltungen rein" aria-label="Große Veranstaltungen">
      <ul class="veranstaltungen__reihe" tabindex="0" aria-label="Große Veranstaltungen, seitlich verschiebbar">
<?php } ?>
<?php foreach ($highlights as $highlight) { ?>
    <<?= $tag ?> class="karte highlight<?= $isCarousel ? '' : ' rein' ?>">
<?php if ($highlight->image !== null) {
	$image = $assets->image($highlight->image, '(min-width: 720px) 370px, 100vw');
	$url = Html::safeUrl($highlight->imageTarget);
	if ($url !== null) {
		// Ohne Bildbeschreibung hätte der Link für Vorleseprogramme keinen Namen
		$name = $highlight->image->alt === '' ? ' aria-label="' . $e($highlight->title) . '"' : '';
		$image = '<a href="' . $e($url) . "\"$name>$image</a>";
	} ?>
      <div class="highlight__bild"><?= $image ?></div>
<?php } ?>
      <div class="highlight__text">
        <p class="highlight__zeit"><?= $e(GermanDate::long($highlight->start)) ?></p>
        <h2><?= $e($highlight->title) ?></h2>
        <?= RichText::toHtml($highlight->text) ?>

<?php if ($highlight->location !== '') { ?>
        <p class="leise"><?= $e($highlight->location) ?></p>
<?php } ?>
<?php if ($highlight->button !== null && ($url = Html::safeUrl($highlight->button->target)) !== null) { ?>
        <a class="knopf" href="<?= $e($url) ?>"><?= $e($highlight->button->label) ?></a>
<?php } ?>
      </div>
    </<?= $tag ?>>
<?php } ?>
<?php if ($isCarousel) { ?>
      </ul>
      <div class="veranstaltungen__leiste">
        <button type="button" class="pfeil" data-schritt="-1" aria-label="Vorherige Veranstaltung"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
        <span class="veranstaltungen__stand" aria-live="polite">1 von <?= count($highlights) ?></span>
        <button type="button" class="pfeil" data-schritt="1" aria-label="Nächste Veranstaltung"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
      </div>
    </section>
<?php } ?>
