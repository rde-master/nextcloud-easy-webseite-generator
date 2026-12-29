<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

/** Lesender Zugriff auf die Schnittstelle von Meta für Facebook und Instagram. */
class MetaClient {
	/** Meta unterstützt eine Fassung mindestens zwei Jahre, diese erschien am 4. November 2026 */
	private const API = 'https://graph.facebook.com/v27.0/';
	private const MAX_BYTES = 5_000_000;

	public function __construct(
		private readonly WebClient $web,
	) {
	}

	/**
	 * @param array<string, string> $query
	 * @return array<array-key, mixed>
	 * @throws SourceException
	 */
	public function get(string $path, array $query, #[\SensitiveParameter] string $token): array {
		return $this->decode($this->web->get(self::API . $path, self::MAX_BYTES, $query, $token));
	}

	/**
	 * Tauscht den kurz gültigen Schlüssel aus dem Graph API Explorer gegen dauerhafte
	 * Schlüssel der Seiten, die diese Person verwaltet.
	 *
	 * @return list<array{id: string, name: string, token: string, instagramId: string, instagramName: string}>
	 * @throws SourceException
	 */
	public function pages(string $appId, #[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $token): array {
		$answer = $this->decode($this->web->post(self::API . 'oauth/access_token', self::MAX_BYTES, [
			'grant_type' => 'fb_exchange_token',
			'client_id' => $appId,
			'client_secret' => $secret,
			'fb_exchange_token' => $token,
		]));
		$long = is_string($answer['access_token'] ?? null) ? $answer['access_token'] : throw new SourceException('Meta hat keinen dauerhaften Schlüssel geliefert.');
		$pages = [];
		foreach (self::rows($this->get('me/accounts', ['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => '100'], $long)) as $row) {
			$instagram = is_array($row['instagram_business_account'] ?? null) ? $row['instagram_business_account'] : [];
			$page = [
				'id' => self::text($row, 'id'),
				'name' => self::text($row, 'name'),
				'token' => self::text($row, 'access_token'),
				'instagramId' => self::text($instagram, 'id'),
				'instagramName' => self::text($instagram, 'username'),
			];
			if (ctype_digit($page['id']) && $page['token'] !== '' && ($page['instagramId'] === '' || ctype_digit($page['instagramId']))) {
				$pages[] = $page;
			}
		}
		return $pages;
	}

	/**
	 * @param array<array-key, mixed> $answer
	 * @return list<array<array-key, mixed>>
	 */
	public static function rows(array $answer): array {
		return array_values(array_filter(is_array($answer['data'] ?? null) ? $answer['data'] : [], is_array(...)));
	}

	/** @param array<array-key, mixed> $row */
	public static function text(array $row, string $key): string {
		return is_string($row[$key] ?? null) ? $row[$key] : '';
	}

	/**
	 * @param array{int, string} $response
	 * @return array<array-key, mixed>
	 */
	private function decode(array $response): array {
		[$status, $body] = $response;
		$answer = json_decode($body, true);
		if ($status === 200 && is_array($answer) && !isset($answer['error'])) {
			return $answer;
		}
		$code = is_array($answer) && is_array($answer['error'] ?? null) ? (int)($answer['error']['code'] ?? 0) : 0;
		// Die Meldung von Meta wird nicht übernommen, sie kann Teile der Anfrage enthalten
		throw new SourceException(match (true) {
			$code === 101 => 'Meta kennt diese App-ID nicht oder der App-Geheimcode passt nicht dazu.',
			$code === 190, $code === 102, $code === 2500 => 'Der Schlüssel von Meta gilt nicht mehr. Bitte erneuere die Verbindung in den Einstellungen unter „Netzwerke“.',
			$code === 3, $code === 10, $code >= 200 && $code <= 299 => 'Meta verweigert den Zugriff. Wahrscheinlich fehlt eine der Berechtigungen aus der Anleitung.',
			in_array($code, [4, 17, 32, 341, 613, 80001, 80002], true) => 'Meta nimmt gerade keine weiteren Abfragen an. Das löst sich meist nach einigen Stunden von selbst.',
			$code === 1, $code === 2, $status >= 500 => 'Meta hat gerade eine Störung.',
			default => "Meta hat die Abfrage abgelehnt (Fehler $code).",
		});
	}
}
