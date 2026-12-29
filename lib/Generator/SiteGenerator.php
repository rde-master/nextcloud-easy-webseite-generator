<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use DateTimeImmutable;
use InvalidArgumentException;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Generator\Model\Highlight;
use OCA\EasyWebseiteGenerator\Generator\Model\Post;
use OCA\EasyWebseiteGenerator\Generator\Model\SiteData;
use RuntimeException;

/** Macht aus den Daten die Dateien der Webseite. Ohne Netzwerk und ohne Uhr, daher gut testbar. */
final class SiteGenerator {
	private const SITE = __DIR__ . '/../../site';
	private const NETWORKS = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube'];

	/** @return array<string, string> Pfad => Inhalt, index.html steht am Schluss */
	public function generate(SiteData $site, DateTimeImmutable $now): array {
		if (!Color::isUsableAccent($site->accentColor)) {
			throw new InvalidArgumentException('Die Akzentfarbe ist ungültig oder zu hell für weiße Schrift.');
		}
		if ($site->heroPosition !== null && !preg_match('/^\d{1,3}% \d{1,3}%\z/', $site->heroPosition)) {
			throw new InvalidArgumentException('Der Bildausschnitt ist ungültig.');
		}

		$assets = new Assets();
		$font = $assets->add('schrift/manrope-', self::read('schrift/manrope-variable.woff2'), 'woff2');
		$css = strtr(self::read('style.css'), [
			'schrift/manrope-variable.woff2' => $font,
			'--akzent:#5B59DD;' => "--akzent:$site->accentColor;",
		]) . self::read('ergaenzung.css');

		$icon = $site->favicon === null ? null : Favicon::png($site->favicon, 192);
		$touchIcon = $site->favicon === null ? null : Favicon::png($site->favicon, 180, true);

		$highlight = $this->upcomingHighlight($site->highlight, $now);
		$html = $this->render('seite', [
			'site' => $site,
			'assets' => $assets,
			'css' => $assets->add('style-', $css, 'css'),
			'js' => $assets->add('seite-', self::read('seite.js'), 'js'),
			'counter' => $site->countVisits ? $assets->add('zaehler-', self::read('zaehler.js'), 'js') : null,
			'icon' => $icon === null ? null : $assets->add('bilder/symbol-', $icon, 'png'),
			'touchIcon' => $touchIcon === null ? null : $assets->add('bilder/symbol-', $touchIcon, 'png'),
			'highlight' => $highlight,
			'events' => $this->upcomingEvents($site->events, $highlight, $now),
			'posts' => array_values(array_filter($site->posts, $this->isUsablePost(...))),
			'networks' => self::NETWORKS,
			'scale' => RehearsalScale::for([...$site->orchestra->rehearsals ?? [], ...$site->students->rehearsals ?? []]),
		]);

		return $assets->files() + ($site->countVisits ? ['zaehler.php' => self::read('zaehler.php')] : []) + [
			'schrift/LICENSE.txt' => self::read('schrift/LICENSE'),
			'.htaccess' => self::read('htaccess.txt'),
			'index.html' => $html,
		];
	}

	/** Die große Veranstaltung bleibt bis zum Ende ihres Tages stehen. */
	private function upcomingHighlight(?Highlight $highlight, DateTimeImmutable $now): ?Highlight {
		if ($highlight === null || GermanDate::local($highlight->start)->modify('tomorrow') <= $now) {
			return null;
		}
		return $highlight;
	}

	/**
	 * Laufende und künftige Termine. Die große Veranstaltung kommt dazu, sofern der
	 * Kalender zur selben Zeit nicht schon einen Termin hat.
	 *
	 * @param list<Event> $events
	 * @return list<Event>
	 */
	private function upcomingEvents(array $events, ?Highlight $highlight, DateTimeImmutable $now): array {
		$events = array_filter($events, static fn (Event $event): bool => $event->end > $now || $event->start > $now);
		if ($highlight !== null && !array_filter($events, static fn (Event $event): bool => $event->start == $highlight->start)) {
			$events[] = new Event($highlight->title, $highlight->start, $highlight->start, location: $highlight->location);
		}
		usort($events, static fn (Event $a, Event $b): int => $a->start <=> $b->start);
		return $events;
	}

	private function isUsablePost(Post $post): bool {
		return array_diff($post->networks, array_keys(self::NETWORKS)) === []
			&& ($post->videoId === '' ? Html::safeUrl($post->url) !== null : preg_match('/^[\w-]{11}\z/', $post->videoId) === 1);
	}

	/** @param array<string, mixed> $variables */
	private function render(string $template, array $variables): string {
		$include = static function (string $file, array $variables): void {
			extract($variables, EXTR_SKIP);
			require $file;
		};
		ob_start();
		try {
			$include(self::SITE . "/vorlagen/$template.php", $variables);
			return (string)ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}

	private static function read(string $file): string {
		$content = file_get_contents(self::SITE . '/' . $file);
		if ($content === false) {
			throw new RuntimeException("Vorlage fehlt: $file");
		}
		return $content;
	}
}
