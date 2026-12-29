<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Stufe auf dem Weg ins Orchester. */
final readonly class Stage {
	public function __construct(
		public string $title,
		public string $text = '',
	) {
	}
}
