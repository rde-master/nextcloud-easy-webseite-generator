<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

final readonly class Orchestra {
	/**
	 * @param list<Rehearsal> $rehearsals
	 * @param list<string> $repertoire
	 * @param list<Image> $gallery
	 */
	public function __construct(
		public string $text = '',
		public ?Image $image = null,
		public array $rehearsals = [],
		public string $rehearsalNote = '',
		public array $repertoire = [],
		public ?Lineup $lineup = null,
		public array $gallery = [],
	) {
	}
}
