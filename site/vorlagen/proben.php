<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\GermanDate;

/**
 * @var list<\OCA\EasyWebseiteGenerator\Generator\Model\Rehearsal> $rehearsals
 * @var string $note
 */
if ($rehearsals === []) {
	return;
}
?>
            <details class="klappe"><summary>Proben</summary><div class="klappe__innen"><?php
foreach ($rehearsals as $rehearsal) {
	echo '<div class="probe"><div><strong>' . GermanDate::WEEKDAYS[$rehearsal->weekday] . '</strong> '
		. GermanDate::clock($rehearsal->start) . ' bis ' . GermanDate::clock($rehearsal->end)
		. ' Uhr</div><div class="probe__spur"><div class="probe__balken" style="' . $scale->barStyle($rehearsal) . '"></div></div></div>';
}
?><div class="probe__stunden" aria-hidden="true"><span><?= implode('</span><span>', $scale->hours) ?></span></div><?= $note === '' ? '' : '<p class="leise">' . $e($note) . '</p>' ?></div></details>
