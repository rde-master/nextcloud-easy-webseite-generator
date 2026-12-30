<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use Closure;
use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Generator\Model\Download;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Generator\Model\Image;
use OCA\EasyWebseiteGenerator\Generator\Model\Post;

/** Zwischengespeicherte Daten für den Generator. Bilder werden erst beim Verwenden gelesen. */
final readonly class SourceData {
	private const MAX_GALLERY = 24;
	private const MAX_DOCUMENTS = 20;

	/**
	 * @param list<Event> $events
	 * @param array<array-key, mixed> $items Fotos und Dokumente aus der FolderSource
	 * @param ?Closure(string): ?string $read liest aus dem AssetStore
	 * @param array<string, array<array-key, mixed>> $posts Netzwerk => Beiträge
	 * @param bool $small nur eine mittlere Bildgröße, für die Vorschau
	 */
	public function __construct(
		public array $events = [],
		private array $items = [],
		private ?Closure $read = null,
		private bool $small = false,
		private array $posts = [],
	) {
	}

	/** @param array<int, string> $descriptions Bildbeschreibungen je Foto */
	public function photo(int $id, array $descriptions, string $fallback = ''): ?Image {
		foreach ($this->items as $item) {
			if ($item['id'] === $id && $item['kind'] === 'photo') {
				return $this->image($item, ($descriptions[$id] ?? '') ?: $fallback);
			}
		}
		return null;
	}

	/**
	 * @param array<int, string> $descriptions
	 * @return list<Image>
	 */
	public function gallery(string $folder, array $descriptions): array {
		$images = [];
		foreach ($this->items as $item) {
			if ($item['kind'] === 'photo' && $item['folder'] === $folder && count($images) < self::MAX_GALLERY) {
				$images[] = $this->image($item, $descriptions[$item['id']] ?? '');
			}
		}
		return array_values(array_filter($images));
	}

	/**
	 * @param list<string> $networks
	 * @param list<string> $hidden
	 * @param list<string> $order
	 * @return list<Post>
	 */
	public function posts(array $networks, array $hidden, string $pinned, array $order): array {
		$posts = [];
		foreach (PostList::visible($this->posts, $networks, $hidden, $pinned, $order) as $post) {
			$image = $this->image($post['item'], '');
			if ($image !== null) {
				$posts[] = new Post($post['networks'], $post['title'], $image, $post['item']['url'], $post['item']['videoId'], new DateTimeImmutable("@{$post['time']}"), $post['excerpt']);
			}
		}
		return $posts;
	}

	/** @return list<Download> */
	public function documents(): array {
		$documents = [];
		foreach ($this->items as $item) {
			$pdf = $item['kind'] === 'document' && $item['folder'] === 'Dokumente' ? $this->read($item['files'][0]) : null;
			if ($pdf !== null) {
				$documents[] = new Download(self::label($item['name']), $pdf);
			}
		}
		return array_slice($documents, 0, self::MAX_DOCUMENTS);
	}

	/** "02_Mitglied_werden.pdf" wird zu "Mitglied werden" */
	public static function label(string $fileName): string {
		$label = (string)preg_replace(['/\.pdf$/i', '/_+/', '/^\d+[\s.-]+(?=\D)/'], ['', ' ', ''], $fileName);
		return trim($label) === '' ? 'Dokument' : trim($label);
	}

	/** @param array<array-key, mixed> $item */
	private function image(array $item, string $alt): ?Image {
		$files = $item['files'];
		ksort($files);
		if ($this->small) {
			$medium = array_filter($files, static fn (int $width): bool => $width <= 960, ARRAY_FILTER_USE_KEY);
			$files = $medium === [] ? $files : array_slice($medium, -1, null, true);
		}
		$variants = [];
		foreach ($files as $width => $name) {
			$content = $this->read($name);
			if ($content !== null) {
				$variants[(int)$width] = $content;
			}
		}
		return $variants === [] ? null : new Image($alt, $variants);
	}

	private function read(string $name): ?string {
		return $this->read === null ? null : ($this->read)($name);
	}
}
