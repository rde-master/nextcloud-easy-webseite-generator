<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DOMDocument;
use DOMXPath;

/** Neueste Videos aus dem öffentlichen Feed des Kanals, ohne Schlüssel. */
class YoutubeSource extends SocialSource {
	private const FEED = 'https://www.youtube.com/feeds/videos.xml';

	#[\Override]
	public function name(): string {
		return 'youtube';
	}

	#[\Override]
	protected function entries(): array {
		return $this->read($this->settings->youtubeChannel())['entries'];
	}

	/** @throws SourceException wenn es den Kanal nicht gibt */
	public function channelName(string $channel): string {
		return $this->read($channel)['name'];
	}

	/** @return array{name: string, entries: list<PostEntry>} */
	private function read(string $channel): array {
		[$status, $xml] = $this->web->get(self::FEED, 2_000_000, ['channel_id' => $channel]);
		if ($status === 404) {
			throw new SourceException('YouTube findet diesen Kanal nicht oder der Feed ist gerade gestört.');
		}
		if ($status !== 200) {
			throw new SourceException('YouTube liefert gerade keine Videos.');
		}
		$document = new DOMDocument();
		$before = libxml_use_internal_errors(true);
		// Ohne LIBXML_NOENT und mit NONET: keine externen Entitäten. Ein DOCTYPE hat hier nichts zu suchen.
		$valid = $xml !== '' && $document->loadXML($xml, LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($before);
		if (!$valid || $document->doctype !== null) {
			throw new SourceException('Die Antwort von YouTube ist nicht lesbar.');
		}
		$path = new DOMXPath($document);
		$path->registerNamespace('a', 'http://www.w3.org/2005/Atom');
		$path->registerNamespace('yt', 'http://www.youtube.com/xml/schemas/2015');
		$path->registerNamespace('media', 'http://search.yahoo.com/mrss/');
		$text = static fn (string $query, \DOMNode|\DOMNameSpaceNode|null $node = null): string => $node instanceof \DOMNameSpaceNode ? '' : trim((string)$path->evaluate("string($query)", $node));
		$entries = [];
		foreach ($path->query('/a:feed/a:entry') ?: [] as $entry) {
			$id = $text('yt:videoId', $entry);
			$time = strtotime($text('a:published', $entry));
			if (preg_match('/^[\w-]{11}\z/', $id) !== 1 || $time === false) {
				continue;
			}
			$entries[] = new PostEntry($id, trim($text('a:title', $entry) . "\n" . $text('media:group/media:description', $entry)), $time, "https://www.youtube.com/watch?v=$id", array_map(
				static fn (string $size): string => "https://i.ytimg.com/vi/$id/$size.jpg",
				['maxresdefault', 'hq720', 'hqdefault'],
			), $id);
		}
		return ['name' => $text('/a:feed/a:title'), 'entries' => $entries];
	}
}
