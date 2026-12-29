<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use Psr\Log\LoggerInterface;

/** Gemeinsamer Ablauf der Netzwerke: Beiträge holen, Bilder einmal herunterladen und neu berechnen. */
abstract class SocialSource implements Source {
	private const MAX_IMAGE = 20_000_000;
	/** Nur von diesen Servern werden Bilder geladen */
	private const IMAGE_HOSTS = '/^(i\.ytimg\.com|([a-z0-9-]+\.)+(fbcdn\.net|cdninstagram\.com))\z/';

	public function __construct(
		protected readonly SocialSettings $settings,
		protected readonly WebClient $web,
		protected readonly MetaClient $meta,
		private readonly ImageProcessor $images,
		private readonly AssetStore $assets,
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * @return list<PostEntry>
	 * @throws SourceException
	 */
	abstract protected function entries(): array;

	#[\Override]
	public function fetch(array $previous, callable $shouldPause): SourceResult {
		if (!in_array($this->name(), $this->settings->networks(), true)) {
			return new SourceResult([]);
		}
		$known = array_column($previous, null, 'id');
		$items = [];
		$left = 0;
		$worked = false;
		foreach ($this->entries() as $entry) {
			$files = $known[$entry->id]['files'] ?? [];
			if ($files === [] || array_filter($files, fn (string $name): bool => !$this->assets->has($name)) !== []) {
				if ($worked && $shouldPause()) {
					$left++;
					continue;
				}
				$worked = true;
				$files = $this->download($entry);
			}
			// Ohne Bild gibt es keine Kachel
			if ($files !== []) {
				$items[] = [
					'id' => $entry->id, 'text' => mb_substr($entry->text, 0, 5000), 'time' => $entry->time,
					'url' => $entry->url, 'videoId' => $entry->videoId, 'files' => $files,
				];
			}
		}
		return new SourceResult($items, $left);
	}

	/** @return array<int, string> Breite => Name im AssetStore, leer, wenn kein Bild zu holen ist */
	private function download(PostEntry $entry): array {
		foreach ($entry->images as $url) {
			if (preg_match(self::IMAGE_HOSTS, (string)parse_url($url, PHP_URL_HOST)) !== 1) {
				continue;
			}
			try {
				[$status, $content] = $this->web->get($url, self::MAX_IMAGE);
				if ($status === 200) {
					return array_map($this->assets->put(...), $this->images->process($content));
				}
			} catch (SourceException $e) {
				$this->logger->info('Bild eines Beitrags nicht verwendbar: ' . $e->getMessage(), ['app' => 'easywebseitegenerator']);
			}
		}
		return [];
	}
}
