<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Fertig berechnetes WebP-Bild. */
final readonly class Image {
	/**
	 * @param non-empty-array<int, string> $variants Breite in Pixeln => Dateiinhalt
	 */
	public function __construct(
		public string $alt,
		public array $variants,
	) {
	}
}
