<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Formatierte Texte aus dem Editor. Das HTML wird nie durchgereicht, sondern aus
 * wenigen erlaubten Elementen neu zusammengesetzt. Attribute gibt es nur bei Links.
 */
final class RichText {
	private const BLOCKS = ['p' => 'p', 'div' => 'p', 'h1' => 'h3', 'h2' => 'h3', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h4', 'h6' => 'h4', 'ul' => 'ul', 'ol' => 'ol'];
	private const INLINE = ['strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u'];
	private const DROPPED = ['script', 'style', 'head', 'title', 'template', 'iframe', 'object', 'noscript', 'textarea', 'select', 'svg', 'math'];
	private const MAX_DEPTH = 30;

	private function __construct(
		private readonly string $paragraphClass,
		private readonly string $listClass,
	) {
	}

	/** Fassung zum Speichern, ohne Klassen. Ältere Texte in Markdown werden dabei umgewandelt. */
	public static function clean(string $text): string {
		return self::rebuild($text, '', '');
	}

	/** Fassung für die Webseite */
	public static function toHtml(string $text, string $paragraphClass = ''): string {
		return self::rebuild($text, $paragraphClass, 'liste');
	}

	/** Länge des sichtbaren Textes */
	public static function length(string $html): int {
		return mb_strlen(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));
	}

	private static function rebuild(string $text, string $paragraphClass, string $listClass): string {
		$text = trim($text);
		if ($text === '') {
			return '';
		}
		// Der Editor liefert immer ganze Absätze. Alles andere stammt aus der Zeit vor Version 0.10.0
		if (preg_match('/^<(?:p|div|h[1-6]|ul|ol)[\s>]/i', $text) !== 1) {
			$text = Markdown::toHtml($text);
		}
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$loaded = $document->loadHTML('<?xml encoding="utf-8"?><body>' . $text . '</body>', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$body = $loaded ? $document->getElementsByTagName('body')->item(0) : null;
		return $body === null ? '' : (new self($paragraphClass, $listClass))->blocks($body, 0);
	}

	/** Loser Text zwischen den Blöcken wird zu eigenen Absätzen. */
	private function blocks(DOMNode $parent, int $depth): string {
		$html = [];
		$loose = '';
		foreach ($parent->childNodes as $node) {
			$tag = $node instanceof DOMElement ? self::BLOCKS[strtolower($node->tagName)] ?? null : null;
			if ($tag === null) {
				$loose .= $this->inline($node, $depth);
				continue;
			}
			$html[] = $this->paragraph('p', $loose);
			$loose = '';
			$html[] = $tag === 'ul' || $tag === 'ol' ? $this->list($node, $tag, $depth) : $this->paragraph($tag, $this->children($node, $depth));
		}
		$html[] = $this->paragraph('p', $loose);
		return implode("\n", array_filter($html, static fn (string $block): bool => $block !== ''));
	}

	private function paragraph(string $tag, string $content): string {
		$content = (string)preg_replace('~^(?:\s|<br>)+|(?:\s|<br>)+$~u', '', $content);
		return self::isEmpty($content) ? '' : "<$tag" . self::classOf($tag === 'p' ? $this->paragraphClass : '') . ">$content</$tag>";
	}

	private function list(DOMNode $list, string $tag, int $depth): string {
		if ($depth > self::MAX_DEPTH) {
			return '';
		}
		$items = '';
		foreach ($list->childNodes as $item) {
			if (!$item instanceof DOMElement) {
				continue;
			}
			$lines = [];
			$nested = '';
			foreach ($item->childNodes as $node) {
				$type = $node instanceof DOMElement ? self::BLOCKS[strtolower($node->tagName)] ?? null : null;
				if ($type === 'ul' || $type === 'ol') {
					$nested .= $this->list($node, $type, $depth + 1);
				} elseif ($type !== null) {
					// Der Editor legt um jeden Punkt einen Absatz
					$lines[] = $this->children($node, $depth + 1);
					$lines[] = '';
				} else {
					$lines[max(0, count($lines) - 1)] = (end($lines) ?: '') . $this->inline($node, $depth + 1);
				}
			}
			$content = implode('<br>', array_filter(array_map(trim(...), $lines), static fn (string $line): bool => !self::isEmpty($line)));
			$items .= $content . $nested === '' ? '' : "<li>$content$nested</li>";
		}
		return $items === '' ? '' : "<$tag" . self::classOf($this->listClass) . ">$items</$tag>";
	}

	private function children(DOMNode $parent, int $depth): string {
		$html = '';
		foreach ($parent->childNodes as $node) {
			$html .= $this->inline($node, $depth + 1);
		}
		return $html;
	}

	private function inline(DOMNode $node, int $depth): string {
		if ($node instanceof DOMText) {
			return Html::escape((string)preg_replace('/[ \t\r\n]+/', ' ', $node->data));
		}
		if (!$node instanceof DOMElement || $depth > self::MAX_DEPTH) {
			return '';
		}
		$name = strtolower($node->tagName);
		if ($name === 'br') {
			return '<br>';
		}
		if (in_array($name, self::DROPPED, true)) {
			return '';
		}
		$content = $this->children($node, $depth);
		if (self::isEmpty($content)) {
			return $content;
		}
		$url = $name === 'a' ? Html::safeUrl($node->getAttribute('href')) : null;
		if ($url !== null) {
			return '<a href="' . Html::escape($url) . "\">$content</a>";
		}
		$tag = self::INLINE[$name] ?? null;
		return $tag === null ? $content : "<$tag>$content</$tag>";
	}

	private static function isEmpty(string $html): bool {
		return preg_match('/^[\s\x{A0}]*$/u', str_replace('<br>', '', $html)) === 1;
	}

	private static function classOf(string $class): string {
		return $class === '' ? '' : ' class="' . Html::escape($class) . '"';
	}
}
