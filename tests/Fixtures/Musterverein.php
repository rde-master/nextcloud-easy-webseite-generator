<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\Fixtures;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Generator\Model\Club;
use OCA\EasyWebseiteGenerator\Generator\Model\Download;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Generator\Model\Highlight;
use OCA\EasyWebseiteGenerator\Generator\Model\Image;
use OCA\EasyWebseiteGenerator\Generator\Model\Lineup;
use OCA\EasyWebseiteGenerator\Generator\Model\Link;
use OCA\EasyWebseiteGenerator\Generator\Model\Orchestra;
use OCA\EasyWebseiteGenerator\Generator\Model\Post;
use OCA\EasyWebseiteGenerator\Generator\Model\Rehearsal;
use OCA\EasyWebseiteGenerator\Generator\Model\SiteData;
use OCA\EasyWebseiteGenerator\Generator\Model\Stage;
use OCA\EasyWebseiteGenerator\Generator\Model\Students;
use OCA\EasyWebseiteGenerator\Generator\Model\TimelineEntry;
use OCA\EasyWebseiteGenerator\Generator\Model\TrialCourse;

/** Erfundener Verein mit absichtlich anderen Mengen als im Design. */
final class Musterverein {
	/** @param callable(string, int, int): string $picture liefert WebP zu Name, Breite, Höhe */
	public static function data(callable $picture): SiteData {
		$image = static fn (string $name, int $width, int $height, string $alt): Image => new Image($alt, [
			intdiv($width, 2) => $picture($name, intdiv($width, 2), intdiv($height, 2)),
			$width => $picture($name, $width, $height),
		]);
		$photos = static fn (string $name, int $count): array => array_map(
			static fn (int $nr): Image => $image("$name-$nr", 900, 600, "Beispielfoto $nr"),
			range(1, $count),
		);
		$time = static fn (int $nr): DateTimeImmutable => new DateTimeImmutable('2027-03-20 12:00 -' . $nr * 5 . ' days');
		$post = static fn (int $nr, string ...$networks): Post => $networks === ['youtube']
			? new Post(['youtube'], "Beispielvideo $nr", $image("beitrag-$nr", 1280, 720, ''), videoId: sprintf('Beispiel%03d', $nr), time: $time($nr), excerpt: 'Ein Mitschnitt aus unserem letzten Konzert.')
			: new Post(array_values($networks) ?: ['instagram'], "Beispielbeitrag $nr", $image("beitrag-$nr", 800, 1000, ''), "https://example.org/beitrag-$nr", time: $time($nr), excerpt: $nr % 4 === 0 ? '' : str_repeat('Danke an alle, die dabei waren und mitgefeiert haben. ', $nr % 3 + 1));

		return new SiteData(
			name: 'Musikverein Musterstadt e.V.',
			accentColor: '#0B6E5F',
			description: 'Orchester, Unterricht und Konzerte des Musikvereins Musterstadt',
			logo: $image('logo', 600, 240, 'Musikverein Musterstadt e.V.'),
			heroImage: $image('startbild', 2000, 1000, 'Das Orchester auf der Bühne'),
			heroPosition: '50% 40%',
			welcomeTitle: 'Musik verbindet Musterstadt.',
			welcomeText: 'Seit 1962 machen wir **gemeinsam Musik**, vom ersten Ton bis zum großen Konzert.',
			highlights: [new Highlight(
				'Großes Frühlingskonzert',
				new DateTimeImmutable('2027-04-17 19:30 Europe/Berlin'),
				"Das Orchester spielt Filmmusik und Klassik.\n\n- Einlass ab 18:30 Uhr\n- Kinder haben freien Eintritt",
				'Stadthalle Musterstadt',
				$image('veranstaltung', 1000, 800, 'Plakat zum Frühlingskonzert'),
				new Link('Karten bestellen', 'https://example.org/karten'),
				'https://example.org/plakat',
			), new Highlight(
				'Sommerfest am Probenraum',
				new DateTimeImmutable('2027-07-10 15:00 Europe/Berlin'),
				'Kaffee, Kuchen und Musik für die ganze Familie.',
				'Marktplatz Musterstadt',
				$image('sommerfest', 1000, 800, 'Plakat zum Sommerfest'),
			), new Highlight('Weihnachtskonzert', new DateTimeImmutable('2027-12-11 17:00 Europe/Berlin'))],
			highlightCarousel: true,
			events: [
				new Event('Tag der offenen Tür', new DateTimeImmutable('2027-05-08 Europe/Berlin'), new DateTimeImmutable('2027-05-09 Europe/Berlin'), true, 'Probenraum'),
				new Event('Probenwochenende', new DateTimeImmutable('2027-06-11 17:00 Europe/Berlin'), new DateTimeImmutable('2027-06-13 15:00 Europe/Berlin'), location: 'Jugendherberge'),
				new Event('Sommerserenade', new DateTimeImmutable('2027-07-03 20:00 Europe/Berlin'), new DateTimeImmutable('2027-07-03 22:00 Europe/Berlin'), location: 'Marktplatz'),
			],
			posts: [
				$post(1, 'instagram', 'facebook'), $post(2, 'youtube'), $post(3, 'facebook'),
				$post(4, 'instagram'), $post(5, 'instagram', 'facebook'), $post(6, 'instagram'),
				$post(7, 'facebook'), $post(8, 'instagram'), $post(9, 'youtube'), $post(10, 'instagram'),
			],
			orchestra: new Orchestra(
				'Rund 40 Musikerinnen und Musiker proben jede Woche für drei Konzerte im Jahr.',
				$image('orchester', 2000, 800, 'Orchester bei der Probe'),
				[new Rehearsal(3, '19:30', '21:30')],
				'Im Probenraum am Marktplatz',
				['Filmmusik', 'Klassik', 'Märsche und Polka'],
				new Lineup('Klarinettenstimmen', 3, ['Hörner', 'Trompeten', 'Posaunen', 'Tuba', 'Schlagzeug']),
				$photos('orchester', 5),
			),
			trialCourse: new TrialCourse(
				'Einfach mal ausprobieren',
				'Vier Wochen lang ein Instrument kennenlernen. Mehr dazu [auf dieser Seite](https://example.org/schnuppern).',
				$image('schnupperkurs', 1000, 800, 'Instrumente auf einem Tisch'),
				[new Link('Jetzt anfragen', 'schnuppern@example.org'), new Link('Anrufen', 'tel:+4900000000')],
			),
			students: new Students(
				'Unterricht gibt es einzeln und in kleinen Gruppen.',
				[new Rehearsal(2, '16:00', '18:30'), new Rehearsal(5, '15:30', '17:00')],
				'Nicht in den Schulferien',
				[new Stage('Schnuppern', 'Vier Wochen'), new Stage('Unterricht', 'Einzeln oder in der Gruppe'), new Stage('Orchester', 'Mit auf die Bühne')],
				$photos('schueler', 4),
			),
			club: new Club(
				[new TimelineEntry('1962', 'Gründung mit zwölf Mitgliedern'), new TimelineEntry('1998', 'Einzug in den eigenen Probenraum'), new TimelineEntry('2022', '60 Jahre Musikverein')],
				"Alles begann in einem Gasthaus.\n\nHeute hat der Verein **über 200 Mitglieder**.",
				[new Download('Mitglied werden', "%PDF-1.4\n%Beispiel Antrag"), new Download('Satzung', "%PDF-1.4\n%Beispiel Satzung")],
				'info@example.org',
				"Marktplatz 1\n12345 Musterstadt",
				$image('partner', 800, 400, 'Vereinsring Musterstadt, zur Webseite'),
				'https://example.org/vereinsring',
			),
			imprint: "Musikverein Musterstadt e.V.\nMarktplatz 1, 12345 Musterstadt\n\nE-Mail: [info@example.org](mailto:info@example.org)",
			privacy: 'Diese Seite setzt keine Cookies. Erst beim Abspielen eines Videos werden Daten an YouTube übertragen.',
		);
	}
}
