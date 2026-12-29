<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCP\AppFramework\Utility\ITimeFactory;

/** Künftige Termine aus dem gewählten Kalender. */
class CalendarSource implements Source {
	/** Serien ohne Ende brauchen eine Grenze */
	private const HORIZON = '+2 years';
	private const LIMIT = 200;

	public function __construct(
		private readonly SourceSettings $settings,
		private readonly ITimeFactory $time,
	) {
	}

	#[\Override]
	public function name(): string {
		return 'calendar';
	}

	#[\Override]
	public function fetch(array $previous, callable $shouldPause): SourceResult {
		if ($this->settings->calendar() === '') {
			return new SourceResult([]);
		}
		$calendar = $this->settings->calendars()[$this->settings->calendar()]
			?? throw new SourceException('Den eingestellten Kalender gibt es nicht mehr oder das Konto hat keinen Zugriff darauf.');
		$now = $this->time->now();
		$events = EventReader::read($calendar->export(null), $now, $now->modify(self::HORIZON), self::LIMIT);
		return new SourceResult(array_map(static fn (Event $event): array => [
			'title' => $event->title,
			'start' => $event->start->format(DATE_ATOM),
			'end' => $event->end->format(DATE_ATOM),
			'allDay' => $event->allDay,
			'location' => $event->location,
		], $events));
	}
}
