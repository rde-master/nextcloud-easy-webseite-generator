<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

final readonly class Students {
	/**
	 * @param list<Rehearsal> $rehearsals
	 * @param list<Stage> $stages
	 * @param list<Image> $photos
	 */
	public function __construct(
		public string $text = '',
		public array $rehearsals = [],
		public string $rehearsalNote = '',
		public array $stages = [],
		public array $photos = [],
	) {
	}
}
