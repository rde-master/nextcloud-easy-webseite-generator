<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;

/** Berechnete Bilder und Dokumente. Der Name ist die Prüfsumme des Inhalts. */
class AssetStore {
	public function __construct(
		private readonly IAppDataFactory $appData,
	) {
	}

	public function put(string $content): string {
		$name = hash('sha256', $content);
		$folder = $this->folder();
		if (!$folder->fileExists($name)) {
			$folder->newFile($name, $content);
		}
		return $name;
	}

	public function has(string $name): bool {
		return $this->folder()->fileExists($name);
	}

	public function get(string $name): ?string {
		try {
			$content = $this->folder()->getFile($name)->getContent();
			return $content === '' ? null : $content;
		} catch (NotFoundException) {
			return null;
		}
	}

	/** @param list<string> $names alles, was noch gebraucht wird */
	public function keepOnly(array $names): void {
		$names = array_flip($names);
		foreach ($this->folder()->getDirectoryListing() as $file) {
			if (!isset($names[$file->getName()])) {
				$file->delete();
			}
		}
	}

	private function folder(): ISimpleFolder {
		$root = $this->appData->get(Application::APP_ID);
		try {
			return $root->getFolder('medien');
		} catch (NotFoundException) {
			return $root->newFolder('medien');
		}
	}
}
