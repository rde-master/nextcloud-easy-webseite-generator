<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;

/** Verhindert, dass sich Veröffentlichen und Aktualisieren überschneiden. */
class RunLock {
	private const PATH = 'easywebseitegenerator/lauf';

	public function __construct(
		private readonly ILockingProvider $locks,
	) {
	}

	/**
	 * @template T
	 * @param callable(): T $work
	 * @return T
	 * @throws PublishException wenn schon ein Lauf aktiv ist
	 */
	public function run(callable $work): mixed {
		try {
			$this->locks->acquireLock(self::PATH, ILockingProvider::LOCK_EXCLUSIVE);
		} catch (LockedException) {
			throw new PublishException('Es läuft gerade schon eine Aktualisierung. Bitte versuche es gleich noch einmal.');
		}
		try {
			return $work();
		} finally {
			$this->locks->releaseLock(self::PATH, ILockingProvider::LOCK_EXCLUSIVE);
		}
	}
}
