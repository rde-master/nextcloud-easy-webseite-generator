<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use Normalizer;
use OCP\Files\File;
use OCP\Files\Folder;
use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;
use OCP\IUserManager;
use Psr\Log\LoggerInterface;

/**
 * Fotos und PDFs aus dem Ordner der Webseite. Gelesen wird nur dieser Ordner mit
 * einer Ebene Unterordner. Neu berechnet wird nur, was sich geändert hat.
 */
class FolderSource implements Source {
	public const FOLDERS = ['Startbild', 'Orchester', 'Schüler', 'Dokumente', 'Weitere Bilder'];
	private const MAX_PHOTO = 40_000_000;
	private const MAX_PDF = 10_000_000;
	private const MAX_FILES = 1000;

	public function __construct(
		private readonly SourceSettings $settings,
		private readonly IRootFolder $root,
		private readonly IUserManager $users,
		private readonly ImageProcessor $images,
		private readonly AssetStore $assets,
		private readonly LoggerInterface $logger,
	) {
	}

	#[\Override]
	public function name(): string {
		return 'folder';
	}

	/** Legt fehlende Ordner an, damit jeder sieht, was wohin gehört. */
	public function createFolders(): void {
		$home = $this->root->getUserFolder($this->settings->user());
		$path = $this->settings->folder();
		$main = $home->nodeExists($path) ? $home->get($path) : $home->newFolder($path);
		if (!$main instanceof Folder) {
			throw new SourceException('Unter diesem Namen liegt eine Datei, kein Ordner.');
		}
		foreach (self::FOLDERS as $name) {
			if (!$main->nodeExists($name)) {
				$main->newFolder($name);
			}
		}
	}

	#[\Override]
	public function fetch(array $previous, callable $shouldPause): SourceResult {
		if ($this->settings->user() === '') {
			return new SourceResult([]);
		}
		$known = [];
		foreach ($previous as $item) {
			$known[$item['id']] = $item;
		}

		$items = [];
		$left = 0;
		$worked = false;
		foreach ($this->files() as [$folder, $file]) {
			$place = ['id' => $file->getId(), 'folder' => $folder, 'name' => self::normalize($file->getName())];
			$version = ImageProcessor::VERSION . '-' . $file->getEtag();
			$old = $known[$file->getId()] ?? null;
			if ($old !== null && $old['version'] === $version && $this->isStored($old)) {
				$items[] = $place + $old;
				continue;
			}
			// Mindestens eine Datei je Lauf, sonst ginge es nie weiter
			if ($worked && $shouldPause()) {
				$left++;
				if ($old !== null) {
					$items[] = $place + $old;
				}
				continue;
			}
			$worked = true;
			$items[] = $place + ['version' => $version] + $this->process($file);
		}
		usort($items, static fn (array $a, array $b): int => [$a['folder'], 0] <=> [$b['folder'], 0] ?: strnatcasecmp($a['name'], $b['name']));
		return new SourceResult($items, $left);
	}

	/**
	 * @param array<array-key, mixed> $items
	 * @return list<string> Namen im AssetStore
	 */
	public static function assetNames(array $items): array {
		$names = [];
		foreach ($items as $item) {
			$names = [...$names, ...array_values($item['files'] ?? [])];
		}
		return $names;
	}

	/** @return list<array{string, File}> Unterordner und Datei */
	private function files(): array {
		if ($this->users->get($this->settings->user()) === null) {
			throw new SourceException('Das eingestellte Konto gibt es nicht mehr.');
		}
		try {
			$main = $this->root->getUserFolder($this->settings->user())->get($this->settings->folder());
		} catch (NotFoundException) {
			throw new SourceException('Den Ordner „' . $this->settings->folder() . '“ gibt es nicht mehr. Die Webseite zeigt weiter die bisherigen Fotos.');
		}
		if (!$main instanceof Folder) {
			throw new SourceException('Der eingestellte Ordner ist kein Ordner.');
		}
		$files = [];
		foreach ($main->getDirectoryListing() as $node) {
			foreach ($node instanceof Folder ? $node->getDirectoryListing() : [$node] as $file) {
				if ($file instanceof File && !str_starts_with($file->getName(), '.')) {
					$files[] = [$node instanceof Folder ? self::normalize($node->getName()) : '', $file];
				}
			}
		}
		if (count($files) > self::MAX_FILES) {
			throw new SourceException('Im Ordner liegen mehr als ' . self::MAX_FILES . ' Dateien. Bitte nur ablegen, was auf die Webseite soll.');
		}
		return $files;
	}

	/** @return array{kind: string, files?: array<int, string>, problem?: string} */
	private function process(File $file): array {
		try {
			$size = $file->getSize();
			if ($size > max(self::MAX_PHOTO, self::MAX_PDF)) {
				throw new SourceException('Die Datei ist zu groß.');
			}
			$content = $file->getContent();
			if (str_starts_with($content, '%PDF-')) {
				if ($size > self::MAX_PDF) {
					throw new SourceException('Das PDF ist zu groß. Möglich sind 10 MB.');
				}
				return ['kind' => 'document', 'files' => [0 => $this->assets->put($content)]];
			}
			return ['kind' => 'photo', 'files' => array_map($this->assets->put(...), $this->images->process($content))];
		} catch (SourceException $e) {
			return ['kind' => 'problem', 'problem' => $e->getMessage()];
		} catch (\Exception $e) {
			$this->logger->warning('Datei für die Webseite nicht lesbar', ['exception' => $e, 'app' => 'easywebseitegenerator']);
			// Ohne gültige Version wird sie beim nächsten Lauf noch einmal versucht
			return ['version' => '', 'kind' => 'problem', 'problem' => 'Die Datei ließ sich gerade nicht lesen.'];
		}
	}

	/** @param array<array-key, mixed> $item */
	private function isStored(array $item): bool {
		foreach ($item['files'] ?? [] as $name) {
			if (!$this->assets->has($name)) {
				return false;
			}
		}
		return true;
	}

	/** macOS speichert Umlaute zerlegt, dann wäre „Schüler“ nicht gleich „Schüler“. */
	private static function normalize(string $name): string {
		return Normalizer::normalize($name, Normalizer::FORM_C) ?: $name;
	}
}
