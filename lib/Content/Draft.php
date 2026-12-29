<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Content;

final readonly class Draft {
	/** @param array<string, array<string, mixed>> $content */
	public function __construct(
		public array $content,
		public int $revision = 0,
		public string $userId = '',
	) {
	}
}
