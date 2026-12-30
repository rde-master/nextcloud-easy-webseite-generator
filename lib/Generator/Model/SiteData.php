<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator\Model;

/** Alles, was der Generator für die Seite braucht. */
final readonly class SiteData {
	/**
	 * @param ?string $heroPosition Bildausschnitt, zum Beispiel "66% 12%"
	 * @param list<Highlight> $highlights Reihenfolge wie auf der Seite
	 * @param list<Event> $events
	 * @param list<Post> $posts Reihenfolge wie auf der Seite
	 */
	public function __construct(
		public string $name,
		public string $accentColor = '#5B59DD',
		public string $description = '',
		public ?Image $logo = null,
		public ?Image $heroImage = null,
		public ?string $heroPosition = null,
		public string $welcomeTitle = '',
		public string $welcomeText = '',
		public array $highlights = [],
		public array $events = [],
		public array $posts = [],
		public ?Orchestra $orchestra = null,
		public ?TrialCourse $trialCourse = null,
		public ?Students $students = null,
		public ?Club $club = null,
		public string $imprint = '',
		public string $privacy = '',
		public bool $countVisits = false,
		public ?Image $favicon = null,
		public bool $highlightCarousel = false,
	) {
	}
}
