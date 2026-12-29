<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

/** Maskierung für alles, was in die Seite geschrieben wird. */
final class Html {
	/** Für Text und Attribute in Anführungszeichen. */
	public static function escape(string $text): string {
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
	}

	/**
	 * Lässt nur https, mailto und tel zu. Eine reine E-Mail-Adresse wird zu mailto.
	 * Alles andere ergibt null, der Verweis entfällt dann.
	 */
	public static function safeUrl(string $url): ?string {
		$url = trim($url);
		if ($url === '' || preg_match('/[\x00-\x20\x7F\\\\]/', $url)) {
			return null;
		}
		if (filter_var($url, FILTER_VALIDATE_EMAIL) !== false) {
			return 'mailto:' . $url;
		}
		return preg_match('~^(https://[^/?#]|mailto:.|tel:\+?[0-9])~i', $url) ? $url : null;
	}
}
