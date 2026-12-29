<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

/** Kontrolliert die erzeugte Seite, bevor etwas auf den Webspace kommt. */
final class SiteChecker {
	private const MAX_HTML = 3_000_000;
	private const MAX_TOTAL = 500_000_000;

	/**
	 * @param array<string, string> $files
	 * @param list<string> $secrets
	 * @throws SiteCheckException
	 */
	public function check(array $files, array $secrets): void {
		$html = $files['index.html'] ?? '';
		if (!str_starts_with(ltrim($html), '<!doctype html>') || !str_ends_with(rtrim($html), '</html>')
			|| substr_count($html, '<main>') !== 1 || substr_count($html, '</main>') !== 1 || !str_contains($html, '</footer>')) {
			throw new SiteCheckException('Die erzeugte Seite ist unvollständig.');
		}
		if (strlen($html) > self::MAX_HTML || array_sum(array_map(strlen(...), $files)) > self::MAX_TOTAL) {
			throw new SiteCheckException('Die erzeugte Seite ist ungewöhnlich groß.');
		}
		foreach ($this->references($html, $files) as $path) {
			if (preg_match('~^(?:[a-z][a-z0-9+.-]*:|//)~i', $path)) {
				throw new SiteCheckException('Die Seite würde beim Öffnen etwas von einem fremden Server laden.');
			}
			if (($files[$path] ?? '') === '') {
				throw new SiteCheckException("Auf der Seite fehlt eine Datei: $path");
			}
		}
		foreach ($files as $content) {
			foreach ($secrets as $secret) {
				if (strlen($secret) >= 6 && (str_contains($content, $secret) || str_contains($content, htmlspecialchars($secret, ENT_QUOTES | ENT_HTML5)))) {
					throw new SiteCheckException('Auf der Seite steht ein Passwort dieser App. Bitte entferne es aus den Texten.');
				}
			}
		}
	}

	/**
	 * Alles, was der Browser selbst lädt, dazu Verweise auf eigene Dateien.
	 *
	 * @param array<string, string> $files
	 * @return list<string>
	 */
	private function references(string $html, array $files): array {
		$found = [];
		preg_match_all('~<(?:img|script|iframe|source|video|audio|embed)\b[^>]*?\ssrc="([^"]*)"~i', $html, $match);
		$found = [...$found, ...$match[1]];
		preg_match_all('~<link\b[^>]*?\shref="([^"]*)"~i', $html, $match);
		$found = [...$found, ...$match[1]];
		preg_match_all('~\ssrcset="([^"]*)"~i', $html, $match);
		foreach ($match[1] as $set) {
			foreach (explode(',', $set) as $source) {
				$found[] = explode(' ', trim($source))[0];
			}
		}
		// Verweise zum Anklicken dürfen nach außen zeigen, eigene Dateien müssen da sein
		preg_match_all('~<a\b[^>]*?\shref="([^"]*)"~i', $html, $match);
		$found = [...$found, ...array_filter($match[1], static fn (string $url): bool => !preg_match('~^(?:#|https://|mailto:|tel:)~i', $url))];
		foreach ($files as $path => $content) {
			if (str_ends_with($path, '.css')) {
				preg_match_all('~url\(\s*["\']?([^"\')]*)|@import\s+["\']([^"\']*)~i', $content, $match);
				$found = [...$found, ...array_filter([...$match[1], ...$match[2]], static fn (string $url): bool => $url !== '')];
			}
		}
		return array_values(array_map(static fn (string $url): string => html_entity_decode($url, ENT_QUOTES | ENT_HTML5), $found));
	}
}
