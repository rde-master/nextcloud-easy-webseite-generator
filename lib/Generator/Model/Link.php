<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Beschrifteter Verweis. Das Ziel ist eine Adresse oder E-Mail-Adresse. */
final readonly class Link {
	public function __construct(
		public string $label,
		public string $target,
	) {
	}
}
