<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\Markdown;

$club = $site->club;
if ($club === null) {
	return;
}
$hasContact = $club->email !== '' || $club->address !== '';
$hasColumns = $club->downloads !== [] || $hasContact || $club->partnerImage !== null;
if (!$hasColumns && $club->timeline === [] && trim($club->history) === '') {
	return;
}
?>
    <section class="karte karte__innen verein rein" id="verein">
      <h2>Verein</h2>
<?php if ($club->timeline !== []) { ?>
      <ol class="zeitleiste">
<?php foreach ($club->timeline as $entry) { ?>
        <li><strong><?= $e($entry->year) ?></strong><?= $e($entry->text) ?></li>
<?php } ?>
      </ol>
<?php } ?>
<?php if (trim($club->history) !== '') { ?>
      <details class="klappe klappe--schlicht"><summary>Unsere ganze Geschichte</summary><div class="klappe__innen"><?= Markdown::toHtml($club->history) ?></div></details>
<?php } ?>
<?php if ($hasColumns) { ?>
      <div class="dreispaltig">
<?php if ($club->downloads !== []) { ?>
        <div>
          <h3>Downloads</h3>
          <div class="downloads">
<?php foreach ($club->downloads as $download) { ?>
            <a href="<?= $assets->addPdf($download->label, $download->pdf) ?>"><?= $e($download->label) ?> <span class="leise">PDF</span></a>
<?php } ?>
          </div>
        </div>
<?php } ?>
<?php if ($hasContact) { ?>
        <div class="kontakt" id="kontakt">
          <h3>Kontakt</h3>
<?php if (($mail = Html::safeUrl($club->email)) !== null) { ?>
          <p><a href="<?= $e($mail) ?>"><?= $e($club->email) ?></a></p>
<?php } ?>
<?php if ($club->address !== '') { ?>
          <p><?= implode('<br>', array_map($e, preg_split('/\R/u', trim($club->address)) ?: [])) ?></p>
<?php } ?>
        </div>
<?php } ?>
<?php if ($club->partnerImage !== null) {
	$partner = $assets->image($club->partnerImage, '360px', ['loading' => 'lazy']);
	$url = Html::safeUrl($club->partnerUrl); ?>
        <?= $url === null ? "<div class=\"partner\">$partner</div>" : '<a class="partner" href="' . $e($url) . "\">$partner</a>" ?>

<?php } ?>
      </div>
<?php } ?>
    </section>
