<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

final readonly class TrialCourse {
	/**
	 * @param list<Link> $buttons
	 */
	public function __construct(
		public string $title,
		public string $text = '',
		public ?Image $image = null,
		public array $buttons = [],
	) {
	}
}
