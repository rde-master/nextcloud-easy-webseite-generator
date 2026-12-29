<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCA\EasyWebseiteGenerator\Content\Draft;
use OCA\EasyWebseiteGenerator\Content\SiteDataMapper;
use OCA\EasyWebseiteGenerator\Generator\SiteGenerator;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use OCP\Log\Audit\CriticalActionPerformedEvent;

/** Veröffentlicht einen Stand in kleinen Schritten, damit auch langsame Webspaces mitkommen. */
class PublishService {
	private const LOCK = 'easywebseitegenerator/veroeffentlichen';
	private const SECONDS_PER_STEP = 8;

	public function __construct(
		private readonly ReleaseStore $releases,
		private readonly TargetSettings $settings,
		private readonly SiteGenerator $generator,
		private readonly ITimeFactory $time,
		private readonly ILockingProvider $locks,
		private readonly IEventDispatcher $events,
	) {
	}

	/**
	 * Hält den Entwurf als neuen Stand fest. Online geht er erst mit step().
	 *
	 * @throws PublishException
	 */
	public function start(Draft $draft, string $userId): int {
		if (($draft->content['general']['name'] ?? '') === '') {
			throw new PublishException('Bitte trage zuerst unter „Allgemein“ den Vereinsnamen ein.');
		}
		return $this->releases->create($draft->content, $userId);
	}

	/**
	 * Überträgt den nächsten Teil.
	 *
	 * @return int Zahl der noch fehlenden Dateien, 0 heißt online
	 * @throws PublishException|SiteCheckException|TargetException
	 */
	public function step(int $releaseId, string $userId): int {
		try {
			$this->locks->acquireLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
		} catch (LockedException) {
			throw new PublishException('Es wird gerade schon veröffentlicht. Bitte versuche es gleich noch einmal.');
		}
		try {
			$release = $this->releases->find($releaseId);
			if ($release === null || $release->finishedAt !== null || $this->releases->isOutdated($releaseId)) {
				throw new PublishException('Inzwischen wurde ein anderer Stand veröffentlicht. Bitte lade die Seite neu.');
			}
			$files = $this->generator->generate(SiteDataMapper::map($release->content), $this->time->now());
			(new SiteChecker())->check($files, $this->settings->secrets());

			$end = microtime(true) + self::SECONDS_PER_STEP;
			$left = (new Publisher())->run(
				$files,
				$this->settings->open(),
				$this->settings->siteId(),
				$this->time->getTime(),
				static fn (): bool => microtime(true) >= $end,
			);
			if ($left === 0) {
				$this->releases->finish($releaseId);
				$this->events->dispatchTyped(new CriticalActionPerformedEvent('Webseite veröffentlicht: Stand %s von "%s"', [$releaseId, $userId]));
			}
			return $left;
		} finally {
			$this->locks->releaseLock(self::LOCK, ILockingProvider::LOCK_EXCLUSIVE);
		}
	}
}
