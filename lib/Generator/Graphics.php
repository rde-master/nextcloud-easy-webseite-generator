<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use OCA\EasyWebseiteGenerator\Generator\Model\Lineup;

/** Berechnet die SVG-Grafiken des Designs aus den Daten. */
final class Graphics {
	private const NUMBERS = [2 => 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun', 'zehn', 'elf', 'zwölf'];
	private const CENTER_X = 200;
	private const CENTER_Y = 208;

	/** Zum Beispiel "vier Akkordeonstimmen, dahinter Bass und Schlagzeug" */
	public static function lineupText(Lineup $lineup): string {
		$front = $lineup->frontName;
		if ($front !== '' && $lineup->frontCount > 1) {
			$front = (self::NUMBERS[$lineup->frontCount] ?? $lineup->frontCount) . ' ' . $front;
		}
		$groups = $lineup->groups;
		$last = array_pop($groups);
		$back = $groups === [] ? (string)$last : implode(', ', $groups) . ' und ' . $last;
		return $front !== '' && $back !== '' ? "$front, dahinter $back" : $front . $back;
	}

	public static function lineup(Lineup $lineup): string {
		$label = ($lineup->frontName !== '' ? 'Besetzung: vorne ' : 'Besetzung: ') . self::lineupText($lineup);
		$svg = '<svg class="besetzung" viewBox="0 0 400 216" role="img" aria-label="' . Html::escape($label) . '">';
		$voices = [];
		for ($number = 1; $number <= $lineup->frontCount; $number++) {
			$voices[] = $number . '.';
		}
		$svg .= self::ring($voices, 52, 118, 6, 'stimme', ' class="stimme-nr"', 20, 0);
		$svg .= self::ring($lineup->groups, 124, 194, 5, 'gruppe', '', 13, count($voices));
		return $svg . '<circle class="akk-schwarz" cx="200" cy="198" r="15"/></svg>';
	}

	/**
	 * Halbkreis aus gleich großen Feldern. Gezeichnet wird von rechts nach links.
	 *
	 * @param list<string> $labels von links nach rechts
	 */
	private static function ring(array $labels, int $inner, int $outer, int $baseline, string $class, string $textClass, int $fontSize, int $firstIndex): string {
		$svg = '';
		$count = count($labels);
		$middle = ($inner + $outer) / 2;
		foreach (array_reverse($labels) as $index => $label) {
			$step = 180 / $count;
			$gap = min(1.2, $step / 8);
			$from = $index * $step + $gap;
			$to = ($index + 1) * $step - $gap;
			$path = 'M' . self::point($inner, $from) . 'L' . self::point($outer, $from)
				. "A$outer $outer 0 0 0 " . self::point($outer, $to)
				. 'L' . self::point($inner, $to) . "A$inner $inner 0 0 1 " . self::point($inner, $from) . 'Z';
			$angle = deg2rad(($index + 0.5) * $step);
			$x = self::number(self::CENTER_X + $middle * cos($angle));
			$y = self::number(self::CENTER_Y - $middle * sin($angle) + $baseline);
			// Lange Namen oder viele Gruppen: Schrift verkleinern, damit sie ins Feld passt
			$fit = floor(self::room($inner, $outer, ($index + 0.5) * $step, $step / 2 - $gap) / max(1, mb_strlen($label)) / 0.57);
			$size = $fit < $fontSize ? ' style="font-size:' . max(6, $fit) . 'px"' : '';
			$svg .= '<g style="--nr:' . ($firstIndex + $index) . "\"><path class=\"$class\" d=\"$path\"/>"
				. "<text$textClass x=\"$x\" y=\"$y\"$size>" . Html::escape($label) . '</text></g>';
		}
		return $svg;
	}

	/** Akkordeon, das mit jeder Stufe weiter aufgezogen ist. */
	public static function accordion(int $stage, int $stages): string {
		$folds = $stages > 1 ? 1 + intdiv(5 * $stage, $stages - 1) : 1;
		$x = 59 - (60 + 9 * $folds) / 2;
		$svg = '<svg viewBox="0 0 118 76" aria-hidden="true"><rect class="akk-gehaeuse" x="' . $x . '" y="8" width="34" height="60" rx="5"/>';
		for ($key = 0; $key < 6; $key++) {
			$svg .= '<rect class="akk-weiss" x="' . ($x + 3) . '" y="' . (12 + 9 * $key) . '" width="16" height="7.4" rx="1"/>';
		}
		foreach ([18.4, 27.4, 45.4, 54.4] as $y) {
			$svg .= '<rect class="akk-schwarz" x="' . ($x + 3) . "\" y=\"$y\" width=\"9\" height=\"4\"/>";
		}
		for ($fold = 0; $fold < $folds; $fold++) {
			$svg .= '<path class="akk-balg" d="M' . ($x + 34 + 9 * $fold) . ' 10l4.5 4 4.5-4v56l-4.5-4-4.5 4z"/>';
		}
		$right = $x + 34 + 9 * $folds;
		$svg .= "<rect class=\"akk-gehaeuse\" x=\"$right\" y=\"8\" width=\"26\" height=\"60\" rx=\"5\"/>";
		foreach ([8, 17] as $column) {
			for ($button = 0; $button < 5; $button++) {
				$svg .= '<circle class="akk-weiss" cx="' . ($right + $column) . '" cy="' . (18 + 10 * $button) . '" r="2.3"/>';
			}
		}
		return $svg . '</svg>';
	}

	/** Breite für waagrechten Text, der mittig in einem Feld des Halbkreises steht. */
	private static function room(int $inner, int $outer, float $degrees, float $halfStep): float {
		$degrees = min($degrees, 180 - $degrees);
		$middle = ($inner + $outer) / 2;
		$x = $middle * cos(deg2rad($degrees));
		$y = $middle * sin(deg2rad($degrees));
		$right = min(sqrt($outer ** 2 - $y ** 2), $y / tan(deg2rad(max(0.1, $degrees - $halfStep))));
		$left = $y / tan(deg2rad($degrees + $halfStep));
		if ($y < $inner) {
			$left = max($left, sqrt($inner ** 2 - $y ** 2));
		}
		return 2 * min($right - $x, $x - $left);
	}

	private static function point(float $radius, float $degrees): string {
		$angle = deg2rad($degrees);
		return self::number(self::CENTER_X + $radius * cos($angle)) . ' ' . self::number(self::CENTER_Y - $radius * sin($angle));
	}

	private static function number(float $value): string {
		return number_format($value, 1, '.', '');
	}
}
