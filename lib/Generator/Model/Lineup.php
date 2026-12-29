<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Besetzung: vorne nummerierte Stimmen, dahinter Gruppen von links nach rechts. */
final readonly class Lineup {
	/**
	 * @param list<string> $groups
	 */
	public function __construct(
		public string $frontName = '',
		public int $frontCount = 0,
		public array $groups = [],
	) {
	}
}
