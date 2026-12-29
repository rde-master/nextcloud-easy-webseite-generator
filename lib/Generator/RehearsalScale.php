<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use OCA\EasyWebseiteGenerator\Generator\Model\Rehearsal;

/** Gemeinsame Stundenachse für alle Probenzeiten der Seite. */
final readonly class RehearsalScale {
	private const MAX_STEPS = 6;

	/** @param non-empty-list<int> $hours Beschriftung der Achse */
	private function __construct(
		public array $hours,
	) {
	}

	/** @param list<Rehearsal> $rehearsals */
	public static function for(array $rehearsals): self {
		$first = 24;
		$last = 0;
		foreach ($rehearsals as $rehearsal) {
			$first = min($first, (int)floor(self::toHours($rehearsal->start)));
			$last = max($last, (int)ceil(self::toHours($rehearsal->end)));
		}
		$span = max(1, $last - $first);
		$step = (int)ceil($span / self::MAX_STEPS);
		$span = (int)ceil($span / $step) * $step;
		return new self(range($first, $first + $span, $step));
	}

	public function barStyle(Rehearsal $rehearsal): string {
		$first = $this->hours[0];
		$span = max($this->hours) - $first;
		$start = self::toHours($rehearsal->start);
		$left = ($start - $first) / $span * 100;
		$width = (self::toHours($rehearsal->end) - $start) / $span * 100;
		return 'left:' . round($left, 2) . '%;width:' . round($width, 2) . '%';
	}

	private static function toHours(string $time): float {
		[$hours, $minutes] = array_map(intval(...), explode(':', $time));
		return $hours + $minutes / 60;
	}
}
