<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCA\EasyWebseiteGenerator\Source\AssetStore;
use OCA\EasyWebseiteGenerator\Source\CalendarSource;
use OCA\EasyWebseiteGenerator\Source\FolderSource;
use OCA\EasyWebseiteGenerator\Source\Source;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use Psr\Log\LoggerInterface;

/**
 * Holt neue Daten und bringt die Webseite auf den aktuellen Stand. Verwendet wird
 * immer der veröffentlichte Text, nie der Entwurf.
 */
class UpdateService {
	/** @var list<Source> */
	private readonly array $sources;

	public function __construct(
		FolderSource $folder,
		CalendarSource $calendar,
		private readonly SourceStore $states,
		private readonly AssetStore $assets,
		private readonly ReleaseStore $releases,
		private readonly PublishService $publisher,
		private readonly TargetSettings $target,
		private readonly RunLock $lock,
		private readonly LoggerInterface $logger,
	) {
		$this->sources = [$folder, $calendar];
	}

	/**
	 * @param callable(): bool $shouldPause
	 * @return int Zahl der noch offenen Dateien, 0 heißt fertig
	 * @throws PublishException wenn schon ein Lauf aktiv ist
	 */
	public function step(callable $shouldPause): int {
		return $this->lock->run(function () use ($shouldPause): int {
			$left = 0;
			foreach ($this->sources as $source) {
				$left += $this->refresh($source, $shouldPause);
			}
			return $left > 0 ? $left : $this->updateWebsite($shouldPause);
		});
	}

	/** @param callable(): bool $shouldPause */
	private function refresh(Source $source, callable $shouldPause): int {
		$name = $source->name();
		try {
			$result = $source->fetch($this->states->load($name)->data, $shouldPause);
			$this->states->succeed($name, $result->data, $result->left === 0);
			if ($source instanceof FolderSource && $result->left === 0) {
				$this->assets->keepOnly(FolderSource::assetNames($result->data));
			}
			return $result->left;
		} catch (SourceException $e) {
			$this->states->fail($name, $e->getMessage());
		} catch (\Exception $e) {
			$this->logger->error('Quelle der Webseite nicht lesbar: ' . $name, ['exception' => $e, 'app' => 'easywebseitegenerator']);
			$this->states->fail($name, 'Unerwarteter Fehler. Einzelheiten stehen im Protokoll der Nextcloud.');
		}
		return 0;
	}

	/** @param callable(): bool $shouldPause */
	private function updateWebsite(callable $shouldPause): int {
		$release = $this->releases->current();
		if ($release === null || $this->target->describe()['type'] === '') {
			return 0;
		}
		try {
			return $this->publisher->push($release, $shouldPause);
		} catch (TargetException|SiteCheckException $e) {
			$this->states->fail('website', $e->getMessage());
			return 0;
		}
	}
}
