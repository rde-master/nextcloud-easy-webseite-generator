<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

final readonly class Club {
	/**
	 * @param list<TimelineEntry> $timeline
	 * @param list<Download> $downloads
	 */
	public function __construct(
		public array $timeline = [],
		public string $history = '',
		public array $downloads = [],
		public string $email = '',
		public string $address = '',
		public ?Image $partnerImage = null,
		public string $partnerUrl = '',
	) {
	}
}
