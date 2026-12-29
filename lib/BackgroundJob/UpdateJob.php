<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\BackgroundJob;

use OCA\EasyWebseiteGenerator\Publishing\AlertService;
use OCA\EasyWebseiteGenerator\Publishing\PublishException;
use OCA\EasyWebseiteGenerator\Publishing\UpdateService;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\TimedJob;

/** Aktualisiert die Webseite jede Stunde. */
class UpdateJob extends TimedJob {
	public function __construct(
		ITimeFactory $time,
		private readonly UpdateService $updates,
		private readonly AlertService $alerts,
	) {
		parent::__construct($time);
		$this->setInterval(3600);
		$this->setAllowParallelRuns(false);
	}

	/** @param mixed $argument */
	#[\Override]
	protected function run($argument): void {
		// Ohne echten Cronjob läuft dies während eines Seitenaufrufs, dann nur kurz
		$end = microtime(true) + (PHP_SAPI === 'cli' ? 600 : 10);
		$isOver = static fn (): bool => microtime(true) >= $end;
		try {
			while ($this->updates->step($isOver) > 0 && !$isOver()) {
				// weiter, bis alles übertragen ist
			}
		} catch (PublishException) {
			// Gerade veröffentlicht jemand. Der nächste Lauf holt alles nach.
			return;
		}
		$this->alerts->notify();
	}
}
