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
		return new SourceData($this->events(), $this->store->load('folder')->data, $this->assets->get(...), $small, $this->posts());
	}

	/** @return array<string, array<array-key, mixed>> Netzwerk => Beiträge */
	public function posts(): array {
		$posts = [];
		foreach (['instagram', 'facebook', 'youtube'] as $network) {
			$posts[$network] = $this->store->load($network)->data;
		}
		return $posts;
	}

	/** @param string $id Netzwerk und Kennung, zum Beispiel "youtube-abc" */
	public function postThumbnail(string $id): ?string {
		foreach (PostList::all($this->posts()) as $post) {
			if ($post['id'] === $id) {
				return $this->smallest($post['item']['files']);
			}
		}
		return null;
	}

	/** Kleinste Größe eines Fotos für die Auswahl in der Oberfläche. */
	public function thumbnail(int $id): ?string {
		foreach ($this->store->load('folder')->data as $item) {
			if ($item['id'] === $id && $item['kind'] === 'photo') {
				return $this->smallest($item['files']);
			}
		}
		return null;
	}

	/** @param non-empty-array<int, string> $files */
	private function smallest(array $files): ?string {
		return $this->assets->get($files[min(array_keys($files))]);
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
