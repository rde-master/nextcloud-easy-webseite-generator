<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCA\EasyWebseiteGenerator\Generator\GermanDate;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;

/** Was die Oberfläche über die Quellen wissen muss. */
class SourceOverview {
	public function __construct(
		private readonly SourceStore $store,
		private readonly SourceLoader $loader,
		private readonly SourceSettings $settings,
		private readonly SocialSettings $social,
	) {
	}

	/** @return array<string, mixed> */
	public function describe(): array {
		$photos = $documents = $problems = [];
		foreach ($this->store->load('folder')->data as $item) {
			$entry = ['id' => $item['id'], 'folder' => $item['folder'], 'name' => $item['name']];
			match ($item['kind']) {
				'photo' => $photos[] = $entry,
				'document' => $documents[] = $entry + ['label' => SourceData::label($item['name'])],
				default => $problems[] = $entry + ['message' => $item['problem']],
			};
		}
		return [
			'configured' => ['folder' => $this->settings->user() !== '', 'calendar' => $this->settings->calendar() !== ''],
			'folder' => $this->settings->folder(),
			'photos' => $photos,
			'documents' => $documents,
			'problems' => $problems,
			'networks' => $this->social->networks(),
			'posts' => array_map(static fn (array $post): array => [
				'id' => $post['id'], 'ids' => $post['ids'], 'networks' => $post['networks'], 'title' => $post['title'], 'isVideo' => $post['item']['videoId'] !== '',
			], PostList::all($this->loader->posts())),
			'events' => array_map(static fn (Event $event): array => [
				'title' => $event->title,
				'date' => $event->start->format('j. ') . GermanDate::month($event->start) . $event->start->format(' Y'),
				'details' => GermanDate::eventDetails($event),
			], $this->loader->load()->events),
			'status' => array_map(function (string $name): array {
				$state = $this->store->load($name);
				return ['name' => $name, 'succeededAt' => $state->succeededAt, 'checkedAt' => $state->checkedAt, 'error' => $state->error];
			}, ['folder', 'calendar', ...$this->social->networks(), 'website', ...($this->store->load('visits')->error !== '' ? ['visits'] : [])]),
		];
	}
}
