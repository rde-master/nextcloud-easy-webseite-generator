<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

final readonly class TimelineEntry {
	public function __construct(
		public string $year,
		public string $text,
	) {
	}
}
