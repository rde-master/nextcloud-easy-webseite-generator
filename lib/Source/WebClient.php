<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCP\Http\Client\IClientService;

/** Ruft fremde Server ab: nur https, ohne Weiterleitung, mit Zeit- und Größengrenze. */
class WebClient {
	private const SECONDS = 15;

	public function __construct(
		private readonly IClientService $clients,
	) {
	}

	/**
	 * @param array<string, string> $query
	 * @return array{int, string} Statuscode und Inhalt
	 * @throws SourceException
	 */
	public function get(string $url, int $maxBytes, array $query = [], #[\SensitiveParameter] string $token = ''): array {
		// Auch eine leere Angabe würde die Parameter in der Adresse löschen, bei Bildern von Meta also die Signatur
		return $this->request('GET', $url, $maxBytes, ($query === [] ? [] : ['query' => $query]) + ($token === '' ? [] : ['headers' => ['Authorization' => "Bearer $token"]]));
	}

	/**
	 * Zugangsdaten gehören in den Inhalt der Anfrage, nie in die Adresse.
	 *
	 * @param array<string, string> $form
	 * @return array{int, string}
	 * @throws SourceException
	 */
	public function post(string $url, int $maxBytes, #[\SensitiveParameter] array $form): array {
		return $this->request('POST', $url, $maxBytes, ['body' => $form]);
	}

	/**
	 * @param array<string, mixed> $options
	 * @return array{int, string}
	 */
	private function request(string $method, string $url, int $maxBytes, #[\SensitiveParameter] array $options): array {
		$host = (string)parse_url($url, PHP_URL_HOST);
		if (!str_starts_with($url, 'https://') || $host === '') {
			throw new SourceException('Unerlaubte Adresse.');
		}
		$options += ['timeout' => self::SECONDS, 'connect_timeout' => 5, 'allow_redirects' => false, 'http_errors' => false, 'stream' => true];
		$end = microtime(true) + self::SECONDS;
		try {
			$response = $method === 'GET' ? $this->clients->newClient()->get($url, $options) : $this->clients->newClient()->post($url, $options);
			$body = $response->getBody();
			$content = '';
			if (is_resource($body)) {
				while (!feof($body) && strlen($content) <= $maxBytes && microtime(true) < $end) {
					$content .= (string)fread($body, 65536);
				}
				$complete = feof($body);
				fclose($body);
			} else {
				$content = (string)$body;
				$complete = true;
			}
		} catch (\Exception) {
			// Ohne die ursprüngliche Meldung, sie könnte Zugangsdaten enthalten
			throw new SourceException("$host ist gerade nicht erreichbar.");
		}
		if (!$complete || strlen($content) > $maxBytes) {
			throw new SourceException("Die Antwort von $host ist zu groß oder zu langsam.");
		}
		return [$response->getStatusCode(), $content];
	}
}
