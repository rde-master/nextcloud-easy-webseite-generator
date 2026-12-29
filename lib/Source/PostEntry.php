<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/** Beitrag, wie ihn ein Netzwerk liefert, noch ohne eigene Bilder. */
final readonly class PostEntry {
	/** @param list<string> $images mögliche Bildadressen, die beste zuerst */
	public function __construct(
		public string $id,
		public string $text,
		public int $time,
		public string $url,
		public array $images,
		public string $videoId = '',
	) {
	}
}
