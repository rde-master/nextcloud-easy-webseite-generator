<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

final readonly class SourceState {
	/** @param array<array-key, mixed> $data */
	public function __construct(
		public array $data = [],
		public ?int $succeededAt = null,
		public ?int $checkedAt = null,
		public string $error = '',
		/** Fehler in Folge bei automatischen Läufen */
		public int $failures = 0,
		public bool $notified = false,
	) {
	}
}
