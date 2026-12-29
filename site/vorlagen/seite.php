<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\GermanDate;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\RichText;

/**
 * Ganze Seite. Leere Bereiche und Felder entfallen vollständig.
 *
 * @var \OCA\EasyWebseiteGenerator\Generator\Model\SiteData $site
 * @var \OCA\EasyWebseiteGenerator\Generator\Assets $assets
 * @var string $css
 * @var string $js
 * @var ?string $counter Skript des Besucherzählers
 * @var ?string $icon Symbol im Browser-Tab
 * @var ?string $touchIcon Symbol auf dem Startbildschirm eines Handys
 * @var list<\OCA\EasyWebseiteGenerator\Generator\Model\Highlight> $highlights
 * @var list<\OCA\EasyWebseiteGenerator\Generator\Model\Event> $events
 * @var list<\OCA\EasyWebseiteGenerator\Generator\Model\Post> $posts
 * @var array<string, string> $networks
 * @var \OCA\EasyWebseiteGenerator\Generator\RehearsalScale $scale
 */

$e = Html::escape(...);

// Eigener Gültigkeitsbereich, damit sich die Vorlagen keine Variablen überschreiben
$renderSection = static function (string $id) use ($site, $assets, $events, $posts, $networks, $scale, $e): string {
	ob_start();
	require __DIR__ . "/$id.php";
	return trim((string)ob_get_clean());
};

// Bereiche zuerst erzeugen, damit der Fuß nur auf vorhandene verweist
$sections = [];
foreach (['termine' => 'Termine', 'neues' => 'Neues', 'orchester' => 'Orchester', 'schueler' => 'Schüler', 'verein' => 'Verein'] as $id => $label) {
	$html = $renderSection($id);
	if ($html !== '') {
		$sections[$id] = ['label' => $label, 'html' => $html];
	}
}
$hasContact = $site->club !== null && ($site->club->email !== '' || $site->club->address !== '');
$legal = array_filter(['Impressum' => $site->imprint, 'Datenschutz' => $site->privacy], static fn (string $text): bool => trim($text) !== '');
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $e($site->name) ?></title>
<?php if ($site->description !== '') { ?>
<meta name="description" content="<?= $e($site->description) ?>">
<?php } ?>
<?php if ($icon !== null) { ?>
<link rel="icon" type="image/png" href="<?= $icon ?>">
<?php } ?>
<?php if ($touchIcon !== null) { ?>
<link rel="apple-touch-icon" href="<?= $touchIcon ?>">
<?php } ?>
<link rel="stylesheet" href="<?= $css ?>">
<script src="<?= $js ?>" defer></script>
<?php if ($counter !== null) { ?>
<script src="<?= $counter ?>" defer></script>
<?php } ?>
</head>
<body>
<main>
<?php if ($site->heroImage !== null) { ?>
  <section class="start" id="start">
    <?= $assets->image($site->heroImage, '100vw', ['fetchpriority' => 'high'] + ($site->heroPosition === null ? [] : ['style' => "object-position:$site->heroPosition"])) ?>

  </section>
<?php } ?>

  <div class="inhalt">
    <section class="karte willkommen<?= $site->heroImage === null ? ' willkommen--ohne-bild" id="start' : '' ?>">
<?php if ($site->logo !== null) { ?>
      <div class="willkommen__logo"><?= $assets->image($site->logo, '300px') ?></div>
<?php } ?>
      <div class="willkommen__text">
        <h1><?= $e($site->welcomeTitle !== '' ? $site->welcomeTitle : $site->name) ?></h1>
        <?= RichText::toHtml($site->welcomeText, 'leise') ?>

      </div>
    </section>

<?php foreach ($highlights as $highlight) { ?>
    <section class="karte highlight rein">
<?php if ($highlight->image !== null) { ?>
      <div class="highlight__bild"><?= $assets->image($highlight->image, '(min-width: 720px) 370px, 100vw') ?></div>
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
    </section>
<?php } ?>

<?= implode("\n\n", array_column($sections, 'html')) ?>

  </div>
</main>

<footer class="fuss">
  <div class="fuss__innen">
    <nav aria-label="Seitenbereiche"><a href="#start">Nach oben</a><?php
foreach ($sections as $id => $section) {
	echo "<a href=\"#$id\">{$section['label']}</a>";
}
if ($hasContact) {
	echo '<a href="#kontakt">Kontakt</a>';
}
?></nav>
    <div><?= $e($site->name) ?></div>
<?php foreach ($legal as $label => $text) { ?>
    <details class="klappe klappe--schlicht" id="<?= strtolower($label) ?>"><summary><?= $label ?></summary><div class="klappe__innen"><?= RichText::toHtml($text) ?></div></details>
<?php } ?>
  </div>
</footer>
</body>
</html>
