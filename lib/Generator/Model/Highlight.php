<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

use DateTimeImmutable;

/** Große Veranstaltung. */
final readonly class Highlight {
	public function __construct(
		public string $title,
		public DateTimeImmutable $start,
		public string $text = '',
		public string $location = '',
		public ?Image $image = null,
		public ?Link $button = null,
		public string $imageTarget = '',
	) {
	}
}
