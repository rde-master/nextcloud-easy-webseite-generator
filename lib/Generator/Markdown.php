<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

/** Texte aus der Zeit vor dem Editor: Absätze, fett, Listen, Links. HTML wird als Text ausgegeben. */
final class Markdown {
	public static function toHtml(string $text, string $paragraphClass = ''): string {
		$html = [];
		$lines = [];
		$tag = 'p';

		foreach (preg_split('/\R/u', trim($text)) ?: [] as $line) {
			$line = trim($line);
			$isItem = preg_match('/^(?:([-*])|\d{1,3}[.)])\s+(.+)$/u', $line, $match) === 1;
			$nextTag = !$isItem ? 'p' : ($match[1] === '' ? 'ol' : 'ul');
			if ($line === '' || $nextTag !== $tag) {
				$html[] = self::block($tag, $lines, $paragraphClass);
				$lines = [];
				$tag = $nextTag;
			}
			if ($line !== '') {
				$lines[] = self::inline($isItem ? $match[2] : $line);
			}
		}
		$html[] = self::block($tag, $lines, $paragraphClass);

		return implode("\n", array_filter($html, static fn (string $block): bool => $block !== ''));
	}

	/** @param list<string> $lines fertig maskierte Zeilen */
	private static function block(string $tag, array $lines, string $paragraphClass): string {
		if ($lines === []) {
			return '';
		}
		if ($tag !== 'p') {
			return "<$tag class=\"liste\"><li>" . implode('</li><li>', $lines) . "</li></$tag>";
		}
		$class = $paragraphClass === '' ? '' : ' class="' . Html::escape($paragraphClass) . '"';
		return "<p$class>" . implode('<br>', $lines) . '</p>';
	}

	private static function inline(string $text): string {
		$html = '';
		$parts = preg_split('/(\[[^\[\]]+\]\([^()\s]+\))/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
		foreach ($parts as $part) {
			if (preg_match('/^\[([^\[\]]+)\]\(([^()\s]+)\)$/u', $part, $match)) {
				$url = Html::safeUrl($match[2]);
				$label = Html::escape($match[1]);
				$html .= $url === null ? $label : '<a href="' . Html::escape($url) . "\">$label</a>";
			} else {
				$html .= Html::escape($part);
			}
		}
		return preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $html) ?? $html;
	}
}
