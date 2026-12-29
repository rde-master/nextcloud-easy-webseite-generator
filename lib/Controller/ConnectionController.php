<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Publishing\AlertService;
use OCA\EasyWebseiteGenerator\Source\MetaClient;
use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Source\YoutubeSource;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Verbindungen zu den Netzwerken. Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware. */
class ConnectionController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly SocialSettings $settings,
		private readonly SourceStore $states,
		private readonly YoutubeSource $youtube,
		private readonly MetaClient $meta,
		private readonly AlertService $alerts,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/** Ohne Kennung wird die Verbindung getrennt. */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen/youtube')]
	public function saveYoutube(string $channel): JSONResponse {
		$channel = (string)preg_replace('~^https://(www\.)?youtube\.com/channel/~', '', trim($channel));
		$name = '';
		if ($channel !== '') {
			if (preg_match('/^UC[\w-]{22}\z/', $channel) !== 1) {
				return $this->fail('Die Kanal-ID beginnt mit UC und hat 24 Zeichen. Der Name mit @ genügt nicht.');
			}
			try {
				$name = $this->youtube->channelName($channel);
			} catch (SourceException $e) {
				return $this->fail($e->getMessage());
			}
		}
		if ($channel !== $this->settings->youtubeChannel()) {
			$this->states->reset('youtube');
		}
		$this->settings->saveYoutube($channel, $name);
		return $this->done($channel === '' ? 'Getrennt. Die Videos verschwinden mit der nächsten Aktualisierung.' : "Verbunden mit „{$name}“.");
	}

	/** Die drei Angaben dienen nur dem Umtausch und werden nicht gespeichert. */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen/meta')]
	public function saveMeta(string $appId, #[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $token, string $page = ''): JSONResponse {
		[$appId, $secret, $token] = [trim($appId), trim($secret), trim($token)];
		if (!ctype_digit($appId) || $secret === '' || $token === '') {
			return $this->fail('Bitte fülle App-ID, App-Geheimcode und Zugriffsschlüssel aus.');
		}
		try {
			$pages = $this->meta->pages($appId, $secret, $token);
		} catch (SourceException $e) {
			return $this->fail($e->getMessage());
		}
		if ($pages === []) {
			return $this->fail('Dieser Schlüssel hat keinen Zugriff auf eine Facebook-Seite. Wähle beim Erzeugen die Seite des Vereins und alle Berechtigungen aus der Anleitung aus.');
		}
		$chosen = array_values(array_filter($pages, static fn (array $candidate): bool => count($pages) === 1 || $candidate['id'] === $page))[0] ?? null;
		if ($chosen === null) {
			return new JSONResponse(['pages' => array_map(static fn (array $candidate): array => ['id' => $candidate['id'], 'label' => $candidate['name']], $pages)]);
		}
		if ($chosen['id'] !== $this->settings->facebookPage()) {
			$this->states->reset('facebook');
		}
		if ($chosen['instagramId'] !== $this->settings->instagramAccount()) {
			$this->states->reset('instagram');
		}
		$this->settings->saveMeta($chosen);
		return $this->done("Verbunden mit der Facebook-Seite „{$chosen['name']}“" . ($chosen['instagramId'] === ''
			? '. Ein Instagram-Konto ist damit nicht verknüpft. Hole das nach und verbinde dann noch einmal.'
			: " und Instagram „{$chosen['instagramName']}“."));
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'DELETE', url: '/einstellungen/meta')]
	public function forgetMeta(): JSONResponse {
		$this->settings->forgetMeta();
		$this->states->reset('facebook');
		$this->states->reset('instagram');
		return $this->done('Getrennt. Der Schlüssel ist gelöscht, die Beiträge verschwinden mit der nächsten Aktualisierung.');
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen/stoerung')]
	public function saveAlert(string $email): JSONResponse {
		$email = trim($email);
		if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			return $this->fail('Bitte gib eine gültige E-Mail-Adresse ein.');
		}
		$this->settings->saveAlertEmail($email);
		if ($email === '') {
			return $this->done('Gespeichert. Es werden keine E-Mails verschickt.');
		}
		return $this->alerts->sendTest()
			? $this->done('Gespeichert. Eine Testnachricht ist unterwegs.')
			: $this->done('Gespeichert, aber die Testnachricht ging nicht raus. Prüfe in den Grundeinstellungen der Nextcloud den E-Mail-Server.', false);
	}

	private function done(string $message, bool $ok = true): JSONResponse {
		return new JSONResponse(['ok' => $ok, 'message' => $message, 'social' => $this->settings->describe()]);
	}

	private function fail(string $message): JSONResponse {
		return new JSONResponse(['message' => $message], Http::STATUS_UNPROCESSABLE_ENTITY);
	}
}
