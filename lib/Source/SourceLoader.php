<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;

/** Stellt die zwischengespeicherten Daten für Vorschau und Veröffentlichung bereit. */
class SourceLoader {
	public function __construct(
		private readonly SourceStore $store,
		private readonly AssetStore $assets,
	) {
	}

	public function load(bool $small = false): SourceData {
		return new SourceData($this->events(), $this->store->load('folder')->data, $this->assets->get(...), $small);
	}

	/** Kleinste Größe eines Fotos für die Auswahl in der Oberfläche. */
	public function thumbnail(int $id): ?string {
		foreach ($this->store->load('folder')->data as $item) {
			if ($item['id'] === $id && $item['kind'] === 'photo') {
				ksort($item['files']);
				return $this->assets->get(array_values($item['files'])[0]);
			}
		}
		return null;
	}

	/** @return list<Event> */
	private function events(): array {
		$berlin = new DateTimeZone('Europe/Berlin');
		return array_values(array_map(static fn (array $event): Event => new Event(
			$event['title'],
			(new DateTimeImmutable($event['start']))->setTimezone($berlin),
			(new DateTimeImmutable($event['end']))->setTimezone($berlin),
			$event['allDay'],
			$event['location'],
		), $this->store->load('calendar')->data));
	}
}
