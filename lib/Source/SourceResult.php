<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

final readonly class SourceResult {
	/** @param array<array-key, mixed> $data */
	public function __construct(
		public array $data,
		public int $left = 0,
	) {
	}
}
