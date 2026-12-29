<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Probenzeit: Wochentag 1 (Montag) bis 7, Zeiten als HH:MM am selben Tag. */
final readonly class Rehearsal {
	public function __construct(
		public int $weekday,
		public string $start,
		public string $end,
	) {
	}
}
