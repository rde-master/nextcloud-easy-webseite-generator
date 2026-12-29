<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Access;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\IAppConfig;
use OCP\IGroupManager;

/** Die Gruppe, deren Mitglieder die Webseite bearbeiten dürfen. */
class AccessGroup {
	private const KEY = 'group';
	private const DEFAULT_GROUP = 'Webseite';

	public function __construct(
		private readonly IAppConfig $config,
		private readonly IGroupManager $groups,
	) {
	}

	public function id(): string {
		return $this->config->getValueString(Application::APP_ID, self::KEY, self::DEFAULT_GROUP);
	}

	public function exists(string $group): bool {
		return $group !== '' && $this->groups->groupExists($group);
	}

	public function set(string $group): void {
		$this->config->setValueString(Application::APP_ID, self::KEY, $group);
	}

	/** Gilt auch für Administratoren: Ohne Mitgliedschaft kein Zugriff auf die Inhalte. */
	public function includes(?string $userId): bool {
		return $userId !== null && $userId !== '' && $this->exists($this->id()) && $this->groups->isInGroup($userId, $this->id());
	}
}
