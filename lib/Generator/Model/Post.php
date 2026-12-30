<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

use DateTimeImmutable;

/** Beitrag aus einem oder mehreren Netzwerken. Mit $videoId ist es ein YouTube-Video. */
final readonly class Post {
	/**
	 * @param non-empty-list<string> $networks instagram, facebook oder youtube, das wichtigste zuerst
	 */
	public function __construct(
		public array $networks,
		public string $title,
		public Image $image,
		public string $url = '',
		public string $videoId = '',
		public ?DateTimeImmutable $time = null,
		public string $excerpt = '',
	) {
	}
}
