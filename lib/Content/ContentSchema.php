<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Content;

use OCA\EasyWebseiteGenerator\Generator\Color;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Generator\RichText;

/**
 * Alle Felder, die in der Oberfläche bearbeitet werden. Unbekanntes wird verworfen,
 * Fehlendes ergänzt. So bleiben auch ältere Stände lesbar, wenn Felder dazukommen.
 *
 * @psalm-type Content = array<string, array<string, mixed>>
 */
final class ContentSchema {
	private const REHEARSALS = ['rows', 14, ['weekday' => ['int', 1, 7], 'start' => ['time', '19:00'], 'end' => ['time', '21:00']]];

	/** Kennung eines Fotos, 0 heißt keines */
	private const PHOTO = ['int', 0, PHP_INT_MAX];

	private const SECTIONS = [
		'general' => ['name' => ['line', 120], 'logo' => self::PHOTO, 'favicon' => self::PHOTO, 'accentColor' => ['color'], 'description' => ['line', 300]],
		'hero' => ['photo' => self::PHOTO, 'focusX' => ['int', 0, 100, 50], 'focusY' => ['int', 0, 100, 50]],
		'welcome' => ['title' => ['line', 120], 'text' => ['html', 5000]],
		'highlight' => [
			'carousel' => ['bool'],
			'items' => ['rows', 20, [
				'enabled' => ['bool'], 'photo' => self::PHOTO, 'photoTarget' => ['link'], 'title' => ['line', 160], 'date' => ['date'], 'time' => ['time', '19:00'],
				'text' => ['html', 5000], 'location' => ['line', 200], 'buttonLabel' => ['line', 60], 'buttonTarget' => ['link'],
			]],
		],
		'news' => [
			'instagram' => ['bool', true], 'facebook' => ['bool', true], 'youtube' => ['bool', true],
			'hidden' => ['list', 500, ['line', 100]], 'pinned' => ['line', 100], 'order' => ['list', 500, ['line', 100]],
		],
		'orchestra' => [
			'photo' => self::PHOTO,
			'text' => ['html', 5000], 'rehearsals' => self::REHEARSALS, 'rehearsalNote' => ['line', 200],
			'repertoire' => ['list', 40, ['line', 80]],
			'frontName' => ['line', 60], 'frontCount' => ['int', 0, 12], 'groups' => ['list', 12, ['line', 40]],
		],
		'trialCourse' => [
			'photo' => self::PHOTO, 'title' => ['line', 160], 'text' => ['html', 5000],
			'buttons' => ['rows', 2, ['label' => ['line', 60], 'target' => ['link']]],
		],
		'students' => [
			'text' => ['html', 5000], 'rehearsals' => self::REHEARSALS, 'rehearsalNote' => ['line', 200],
			'stages' => ['rows', 8, ['title' => ['line', 80], 'text' => ['line', 160]]],
		],
		'club' => [
			'timeline' => ['rows', 12, ['year' => ['line', 20], 'text' => ['line', 400]]],
			'history' => ['html', 50000], 'email' => ['email'], 'address' => ['text', 500],
			'partnerPhoto' => self::PHOTO, 'partnerUrl' => ['link'],
		],
		'photos' => ['alts' => ['rows', 2000, ['id' => self::PHOTO, 'text' => ['line', 300]]]],
		'statistics' => ['enabled' => ['bool']],
		'legal' => ['imprint' => ['html', 50000], 'privacy' => ['html', 50000]],
	];

	/** @var array<string, string> */
	private array $errors = [];

	private function __construct() {
	}

	/**
	 * @param array<array-key, mixed> $input
	 * @return array<string, array<string, mixed>>
	 * @throws InvalidContentException
	 */
	public static function normalize(array $input): array {
		$schema = new self();
		$highlight = $input['highlight'] ?? null;
		if (is_array($highlight) && !isset($highlight['items'])) {
			// Bis Version 0.9.0 gab es nur eine große Veranstaltung
			$isUsed = array_filter(array_intersect_key($highlight, ['title' => 1, 'text' => 1, 'photo' => 1, 'date' => 1])) !== [];
			$input['highlight'] = ['items' => $isUsed ? [$highlight] : []];
		}
		$content = [];
		foreach (self::SECTIONS as $name => $fields) {
			$content[$name] = $schema->fields($fields, $input[$name] ?? [], $name);
		}
		if ($schema->errors !== []) {
			throw new InvalidContentException($schema->errors);
		}
		return $content;
	}

	/**
	 * @param array<string, array<int, mixed>> $fields
	 * @return array<string, mixed>
	 */
	private function fields(array $fields, mixed $input, string $path): array {
		$input = is_array($input) ? $input : [];
		$result = [];
		foreach ($fields as $key => $rule) {
			$result[$key] = $this->value($rule, $input[$key] ?? null, "$path.$key");
		}
		if (isset($result['start'], $result['end']) && $result['start'] >= $result['end']) {
			$this->errors["$path.end"] = 'Das Ende muss nach dem Beginn liegen.';
		}
		return $result;
	}

	/** @param array<int, mixed> $rule */
	private function value(array $rule, mixed $value, string $path): mixed {
		switch ($rule[0]) {
			case 'bool':
				return is_bool($value) ? $value : $rule[1] ?? false;
			case 'int':
				$number = filter_var($value ?? $rule[3] ?? $rule[1], FILTER_VALIDATE_INT);
				return is_int($number) && $number >= $rule[1] && $number <= $rule[2]
					? $number : $this->fail($path, "Bitte eine Zahl von $rule[1] bis $rule[2] eingeben.", $rule[1]);
			case 'rows':
			case 'list':
				$items = is_array($value) ? array_values($value) : [];
				if (count($items) > $rule[1]) {
					return $this->fail($path, "Höchstens $rule[1] Einträge sind möglich.", []);
				}
				$result = [];
				foreach ($items as $index => $item) {
					$result[] = $rule[0] === 'rows' ? $this->fields($rule[2], $item, "$path.$index") : $this->value($rule[2], $item, "$path.$index");
				}
				return $result;
		}

		$text = is_string($value) ? str_replace(["\r\n", "\r"], "\n", $value) : '';
		$text = trim((string)preg_replace('/[^\P{C}\n\t\x{AD}\x{200D}]/u', '', $text));
		switch ($rule[0]) {
			case 'line':
				$text = (string)preg_replace('/\s+/u', ' ', $text);
				// Längenprüfung wie bei mehrzeiligem Text
				// no break
			case 'text':
				return mb_strlen($text) <= $rule[1] ? $text : $this->fail($path, "Höchstens $rule[1] Zeichen sind möglich.");
			case 'html':
				$text = strlen($text) > 20 * $rule[1] ? $text : RichText::clean($text);
				return RichText::length($text) <= $rule[1] ? $text : $this->fail($path, "Höchstens $rule[1] Zeichen sind möglich.");
			case 'color':
				$text = $text === '' ? '#5B59DD' : $text;
				return Color::isUsableAccent($text) ? strtoupper($text)
					: $this->fail($path, 'Diese Farbe ist zu hell. Weiße Schrift muss darauf gut lesbar sein.');
			case 'date':
				return $text === '' || (preg_match('/^(\d{4})-(\d\d)-(\d\d)\z/', $text, $part) && checkdate((int)$part[2], (int)$part[3], (int)$part[1]))
					? $text : $this->fail($path, 'Dieses Datum gibt es nicht.');
			case 'time':
				$text = $value === null ? $rule[1] : $text;
				return preg_match('/^([01]\d|2[0-3]):[0-5]\d\z/', $text) ? $text : $this->fail($path, 'Bitte eine Uhrzeit eingeben.');
			case 'link':
				return $text === '' || (mb_strlen($text) <= 500 && Html::safeUrl($text) !== null)
					? $text : $this->fail($path, 'Bitte eine E-Mail-Adresse oder eine Adresse mit https:// eingeben.');
			case 'email':
				return $text === '' || filter_var($text, FILTER_VALIDATE_EMAIL) !== false
					? $text : $this->fail($path, 'Bitte eine gültige E-Mail-Adresse eingeben.');
		}
		throw new \LogicException('Unbekannter Feldtyp');
	}

	private function fail(string $path, string $message, mixed $fallback = ''): mixed {
		$this->errors[$path] = $message;
		return $fallback;
	}
}
