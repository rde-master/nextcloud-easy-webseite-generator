<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCA\EasyWebseiteGenerator\Source\AssetStore;
use OCA\EasyWebseiteGenerator\Source\CalendarSource;
use OCA\EasyWebseiteGenerator\Source\FacebookSource;
use OCA\EasyWebseiteGenerator\Source\FolderSource;
use OCA\EasyWebseiteGenerator\Source\InstagramSource;
use OCA\EasyWebseiteGenerator\Source\SocialSource;
use OCA\EasyWebseiteGenerator\Source\Source;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Source\YoutubeSource;
use OCA\EasyWebseiteGenerator\Statistics\VisitSync;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use OCP\AppFramework\Utility\ITimeFactory;
use Psr\Log\LoggerInterface;

/**
 * Holt neue Daten und bringt die Webseite auf den aktuellen Stand. Verwendet wird
 * immer der veröffentlichte Text, nie der Entwurf.
 */
class UpdateService {
	/** Netzwerke alle vier Stunden, mit etwas Spielraum für den stündlichen Lauf */
	private const SOCIAL_INTERVAL = 4 * 3600 - 600;

	/** @var list<Source> */
	private readonly array $sources;

	public function __construct(
		FolderSource $folder,
		CalendarSource $calendar,
		InstagramSource $instagram,
		FacebookSource $facebook,
		YoutubeSource $youtube,
		private readonly ITimeFactory $time,
		private readonly SourceStore $states,
		private readonly AssetStore $assets,
		private readonly ReleaseStore $releases,
		private readonly PublishService $publisher,
		private readonly TargetSettings $target,
		private readonly VisitSync $visits,
		private readonly RunLock $lock,
		private readonly LoggerInterface $logger,
	) {
		$this->sources = [$folder, $calendar, $instagram, $facebook, $youtube];
	}

	/**
	 * @param callable(): bool $shouldPause
	 * @param bool $manual sofort alles holen, weil jemand auf „Jetzt aktualisieren“ geklickt hat
	 * @return int Zahl der noch offenen Dateien, 0 heißt fertig
	 * @throws PublishException wenn schon ein Lauf aktiv ist
	 */
	public function step(callable $shouldPause, bool $manual = false): int {
		return $this->lock->run(function () use ($shouldPause, $manual): int {
			$left = 0;
			foreach ($this->sources as $source) {
				if ($manual || $this->isDue($source)) {
					$left += $this->refresh($source, $shouldPause, $manual);
				}
			}
			if ($left > 0) {
				return $left;
			}
			$this->cleanUp();
			return $this->updateWebsite($shouldPause, $manual);
		});
	}

	private function isDue(Source $source): bool {
		if (!$source instanceof SocialSource) {
			return true;
		}
		$state = $this->states->load($source->name());
		// Nach einem Fehler oder Zwischenstand gleich beim nächsten Lauf weitermachen
		return $state->error !== '' || $state->succeededAt === null || $state->checkedAt !== $state->succeededAt
			|| $this->time->getTime() - $state->succeededAt >= self::SOCIAL_INTERVAL;
	}

	/** Entfernt Bilder, die keine Quelle mehr braucht. */
	private function cleanUp(): void {
		$names = [];
		foreach ($this->sources as $source) {
			foreach ($this->states->load($source->name())->data as $item) {
				$names = [...$names, ...array_values($item['files'] ?? [])];
			}
		}
		$this->assets->keepOnly($names);
	}

	/** @param callable(): bool $shouldPause */
	private function refresh(Source $source, callable $shouldPause, bool $manual): int {
		$name = $source->name();
		try {
			$result = $source->fetch($this->states->load($name)->data, $shouldPause);
			$this->states->succeed($name, $result->data, $result->left === 0);
			return $result->left;
		} catch (SourceException $e) {
			$this->states->fail($name, $e->getMessage(), !$manual);
		} catch (\Exception $e) {
			$this->logger->error('Quelle der Webseite nicht lesbar: ' . $name, ['exception' => $e, 'app' => 'easywebseitegenerator']);
			$this->states->fail($name, 'Unerwarteter Fehler. Einzelheiten stehen im Protokoll der Nextcloud.', !$manual);
		}
		return 0;
	}

	/** @param callable(): bool $shouldPause */
	private function updateWebsite(callable $shouldPause, bool $manual): int {
		$release = $this->releases->current();
		if ($release === null || $this->target->describe()['type'] === '') {
			return 0;
		}
		try {
			$left = $this->publisher->push($release, $shouldPause);
		} catch (TargetException|SiteCheckException $e) {
			$this->states->fail('website', $e->getMessage(), !$manual);
			return 0;
		}
		if ($left === 0) {
			$this->fetchVisits($manual);
		}
		return $left;
	}

	private function fetchVisits(bool $manual): void {
		try {
			$this->visits->run($this->target->open(), $this->time->now());
			$this->states->succeed('visits');
		} catch (TargetException $e) {
			$this->states->fail('visits', $e->getMessage(), !$manual);
		}
	}
}
