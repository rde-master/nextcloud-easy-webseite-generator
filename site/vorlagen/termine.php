<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\GermanDate;

if ($events === []) {
	return;
}
?>
    <section class="karte termine rein" id="termine">
      <div class="termine__kopf">
        <h2>Alle Termine</h2>
        <div class="pfeile">
          <button type="button" class="pfeil" data-richtung="-1" aria-label="Vorherige Termine"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
          <button type="button" class="pfeil" data-richtung="1" aria-label="Weitere Termine"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
        </div>
      </div>
      <ul class="karussell" tabindex="0" aria-label="Kommende Termine, seitlich verschiebbar">
<?php foreach ($events as $event) {
	$start = $event->allDay ? $event->start : GermanDate::local($event->start);
	$details = GermanDate::eventDetails($event); ?>
      <li class="termin"><div class="termin__tag"><?= $start->format('j') ?>.</div><div class="termin__monat"><?= GermanDate::month($start) . $start->format(' Y') ?></div><h3><?= $e($event->title) ?></h3><?= $details === '' ? '' : '<div class="leise">' . $e($details) . '</div>' ?></li>
<?php } ?>
      </ul>
    </section>
