<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

use DateTimeImmutable;

/** Termin. Wie im Kalenderformat liegt $end direkt nach dem Termin, bei ganztägigen also am Folgetag. */
final readonly class Event {
	public function __construct(
		public string $title,
		public DateTimeImmutable $start,
		public DateTimeImmutable $end,
		public bool $allDay = false,
		public string $location = '',
	) {
	}
}
