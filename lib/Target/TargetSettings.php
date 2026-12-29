<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Target;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\App\IAppManager;
use OCP\IAppConfig;
use OCP\ICertificateManager;
use OCP\IConfig;
use OCP\Security\ISecureRandom;

/** Einstellungen des Ablageziels. Das Passwort verlässt diese Klasse nur Richtung Webspace. */
class TargetSettings {
	private const APP = Application::APP_ID;

	public function __construct(
		private readonly IAppConfig $config,
		private readonly IConfig $system,
		private readonly IAppManager $apps,
		private readonly ICertificateManager $certificates,
		private readonly ISecureRandom $random,
	) {
	}

	/** @return array{type: string, path: string, host: string, port: int, user: string, folder: string, address: string, hasPassword: bool} */
	public function describe(): array {
		return [
			'type' => $this->get('type'),
			'path' => $this->get('path'),
			'host' => $this->get('host'),
			'port' => (int)($this->get('port') ?: 21),
			'user' => $this->get('user'),
			'folder' => $this->get('folder'),
			'address' => $this->get('address'),
			'hasPassword' => $this->password() !== '',
		];
	}

	/** Ein leeres Passwort lässt das hinterlegte stehen, außer Server oder Benutzer ändern sich. */
	public function save(string $type, string $path, string $host, int $port, string $user, #[\SensitiveParameter] string $password, string $folder, string $address): void {
		$sameAccount = $host === $this->get('host') && $user === $this->get('user') && $port === (int)($this->get('port') ?: 21);
		foreach (['type' => $type, 'path' => $path, 'host' => $host, 'port' => (string)$port, 'user' => $user, 'folder' => $folder, 'address' => $address] as $key => $value) {
			$this->config->setValueString(self::APP, "target_$key", $value);
		}
		if ($password !== '' || !$sameAccount) {
			$this->config->setValueString(self::APP, 'target_password', $password, sensitive: true);
		}
	}

	/** @throws TargetException */
	public function open(): Target {
		return match ($this->get('type')) {
			'local' => new LocalTarget($this->get('path'), [
				dirname($this->apps->getAppPath('files'), 2),
				$this->apps->getAppPath(self::APP),
				$this->system->getSystemValueString('datadirectory'),
			]),
			'ftps' => new FtpsTarget(
				$this->get('host'),
				(int)$this->get('port'),
				$this->get('user'),
				$this->password(),
				$this->get('folder'),
				$this->certificates->getAbsoluteBundlePath(),
			),
			default => throw new TargetException('Es ist noch kein Ablageziel eingerichtet. Das erledigt ein Administrator in den Einstellungen.'),
		};
	}

	/** Kennung dieser Installation, damit sich zwei Nextclouds nicht gegenseitig überschreiben. */
	public function siteId(): string {
		$id = $this->config->getValueString(self::APP, 'site_id');
		if ($id === '') {
			$id = $this->random->generate(32, ISecureRandom::CHAR_ALPHANUMERIC);
			$this->config->setValueString(self::APP, 'site_id', $id);
		}
		return $id;
	}

	/** @return list<string> Werte, die nie auf der Webseite stehen dürfen */
	public function secrets(): array {
		return array_values(array_filter([$this->password()], static fn (string $secret): bool => $secret !== ''));
	}

	private function password(): string {
		return $this->config->getValueString(self::APP, 'target_password');
	}

	private function get(string $key): string {
		return $this->config->getValueString(self::APP, "target_$key");
	}
}
