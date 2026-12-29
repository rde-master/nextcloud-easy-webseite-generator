<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\Graphics;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\RichText;

$course = $site->trialCourse;
$students = $site->students;
$hasFolds = $students !== null && ($students->rehearsals !== [] || $students->stages !== []);
$hasStudents = $students !== null && (trim($students->text) !== '' || $hasFolds || $students->photos !== []);
if ($course === null && !$hasStudents) {
	return;
}
?>
    <section class="karte rein" id="schueler">
<?php if ($course !== null) {
	$buttons = [];
	foreach ($course->buttons as $button) {
		$url = Html::safeUrl($button->target);
		if ($url !== null) {
			$buttons[] = '<a' . ($buttons === [] ? ' class="knopf knopf--hell"' : '') . ' href="' . $e($url) . '">' . $e($button->label) . '</a>';
		}
	} ?>
      <div class="schnupper">
        <div class="schnupper__text">
          <h2><?= $e($course->title) ?></h2>
          <?= RichText::toHtml($course->text) ?>

<?php if ($buttons !== []) { ?>
          <div class="schnupper__knoepfe">
            <?= implode("\n            ", $buttons) ?>

          </div>
<?php } ?>
        </div>
<?php if ($course->image !== null) { ?>
        <div><?= $assets->image($course->image, '(min-width: 700px) 556px, 100vw', ['loading' => 'lazy']) ?></div>
<?php } ?>
      </div>
<?php } ?>
<?php if ($hasStudents) { ?>
      <div class="karte__innen zweispaltig zweispaltig--oben">
        <div class="stapel">
          <h2>Schüler</h2>
          <?= RichText::toHtml($students->text) ?>

<?php if ($hasFolds) { ?>
          <div class="klappen">
<?php
	$rehearsals = $students->rehearsals;
	$note = $students->rehearsalNote;
	require __DIR__ . '/proben.php';
	if ($students->stages !== []) { ?>
            <details class="klappe"><summary>Der Weg ins Orchester</summary><div class="klappe__innen"><ol class="weg">
<?php foreach ($students->stages as $index => $stage) { ?>
            <li><?= Graphics::accordion($index, count($students->stages)) ?><div><strong><b><?= $index + 1 ?>.</b> <?= $e($stage->title) ?></strong><?= $stage->text === '' ? '' : '<br><span class="leise">' . $e($stage->text) . '</span>' ?></div></li>
<?php } ?>
            </ol></div></details>
<?php } ?>
          </div>
<?php } ?>
        </div>
<?php if ($students->photos !== []) { ?>
        <div class="fotos">
<?php foreach ($students->photos as $image) { ?>
          <?= $assets->image($image, '(min-width: 700px) 260px, 50vw', ['loading' => 'lazy']) ?>

<?php } ?>
        </div>
<?php } ?>
      </div>
<?php } ?>
    </section>
