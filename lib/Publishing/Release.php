<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

/** Ein veröffentlichter Stand. $finishedAt ist null, solange die Übertragung nicht abgeschlossen ist. */
final readonly class Release {
	/** @param array<array-key, mixed> $content */
	public function __construct(
		public int $id,
		public array $content,
		public string $userId,
		public ?int $finishedAt,
	) {
	}
}
