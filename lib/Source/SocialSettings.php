<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\IAppConfig;

/** Verbindungen zu den Netzwerken. Der Schlüssel verlässt diese Klasse nur Richtung Meta. */
class SocialSettings {
	private const APP = Application::APP_ID;

	public function __construct(
		private readonly IAppConfig $config,
	) {
	}

	public function youtubeChannel(): string {
		return $this->get('youtube_channel');
	}

	public function saveYoutube(string $channel, string $name): void {
		$this->set(['youtube_channel' => $channel, 'youtube_name' => $name]);
	}

	/** @param array{id: string, name: string, token: string, instagramId: string, instagramName: string} $page */
	public function saveMeta(#[\SensitiveParameter] array $page): void {
		$this->set([
			'meta_page' => $page['id'], 'meta_page_name' => $page['name'],
			'meta_instagram' => $page['instagramId'], 'meta_instagram_name' => $page['instagramName'],
		]);
		$this->config->setValueString(self::APP, 'meta_token', $page['token'], sensitive: true);
	}

	public function forgetMeta(): void {
		foreach (['meta_page', 'meta_page_name', 'meta_instagram', 'meta_instagram_name', 'meta_token'] as $key) {
			$this->config->deleteKey(self::APP, $key);
		}
	}

	public function facebookPage(): string {
		return $this->get('meta_page');
	}

	public function instagramAccount(): string {
		return $this->get('meta_instagram');
	}

	public function metaToken(): string {
		return $this->get('meta_token');
	}

	/** Empfänger der Störungsmail */
	public function alertEmail(): string {
		return $this->get('alert_email');
	}

	public function saveAlertEmail(string $email): void {
		$this->set(['alert_email' => $email]);
	}

	/** @return list<string> eingerichtete Netzwerke */
	public function networks(): array {
		return array_keys(array_filter([
			'instagram' => $this->instagramAccount() !== '',
			'facebook' => $this->facebookPage() !== '',
			'youtube' => $this->youtubeChannel() !== '',
		]));
	}

	/** @return array<string, string|bool> */
	public function describe(): array {
		return [
			'youtubeChannel' => $this->youtubeChannel(),
			'youtubeName' => $this->get('youtube_name'),
			'facebookName' => $this->get('meta_page_name'),
			'instagramName' => $this->get('meta_instagram_name'),
			'hasMetaToken' => $this->metaToken() !== '',
			'alertEmail' => $this->alertEmail(),
		];
	}

	/** @param array<string, string> $values */
	private function set(array $values): void {
		foreach ($values as $key => $value) {
			$this->config->setValueString(self::APP, $key, $value);
		}
	}

	private function get(string $key): string {
		return $this->config->getValueString(self::APP, $key);
	}
}
