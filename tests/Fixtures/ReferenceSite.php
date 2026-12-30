<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\Fixtures;

use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use DOMXPath;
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

/**
 * Liest die Inhalte aus dem freigegebenen design/index.html. Daraus muss der
 * Generator wieder dieselbe Seite erzeugen.
 */
final class ReferenceSite {
	private DOMXPath $xpath;

	/** Vorlage, in der die Terminplatzhalter durch echte Angaben ersetzt sind */
	public readonly string $html;

	/** @param callable(string): string $file Inhalt zu einem Pfad wie bilder/logo.webp */
	public function __construct(
		private $file,
	) {
		$this->html = strtr((string)file_get_contents(__DIR__ . '/../../design/index.html'), [
			'[Tag]' => '12.', '[Monat Jahr]' => 'Juni 2027', '[Uhrzeit, Ort]' => '19:30 Uhr, Musterhalle',
		]);
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$document->loadHTML('<?xml encoding="utf-8"?>' . $this->html);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$this->xpath = new DOMXPath($document);
	}

	public static function now(): DateTimeImmutable {
		return new DateTimeImmutable('2027-01-01 12:00', new DateTimeZone('Europe/Berlin'));
	}

	public function data(): SiteData {
		$start = new DateTimeImmutable('2027-05-09 14:00', new DateTimeZone('Europe/Berlin'));
		$orchestra = '//*[@id="orchester"]';
		$students = '//*[@id="schueler"]//*[contains(@class,"zweispaltig")]';

		return new SiteData(
			name: $this->text('//title'),
			description: $this->text('//meta[@name="description"]/@content'),
			logo: $this->image('//*[@class="willkommen__logo"]/img'),
			heroImage: $this->image('//*[@id="start"]/img'),
			welcomeTitle: $this->text('//h1'),
			welcomeText: $this->text('//*[@class="willkommen__text"]/p'),
			highlights: [new Highlight(
				$this->text('//*[@class="highlight__text"]/h2'),
				$start,
				$this->text('//*[@class="highlight__text"]/p[2]'),
				$this->text('//*[@class="highlight__text"]/p[3]'),
				$this->image('//*[@class="highlight__bild"]/img'),
				$this->links('//*[@class="highlight__text"]/a')[0],
			)],
			events: $this->events($start),
			posts: $this->posts(),
			orchestra: new Orchestra(
				$this->text("$orchestra//*[@class='karte__innen stapel']/p"),
				$this->image("$orchestra/*[@class='orchester']/div/img"),
				$this->rehearsals($orchestra),
				$this->text("$orchestra//details//p"),
				$this->texts("$orchestra//*[@class='schilder']/li"),
				new Lineup(
					(string)preg_replace('/^\S+ ([^,]+),.*$/u', '$1', $this->text('//figcaption')),
					count($this->texts('//*[@class="stimme-nr"]')),
					array_reverse($this->texts("$orchestra//*[local-name()='text'][not(@class)]")),
				),
				$this->images('//*[@class="galerie"]/img'),
			),
			trialCourse: new TrialCourse(
				$this->text('//*[@class="schnupper__text"]/h2'),
				$this->text('//*[@class="schnupper__text"]/p'),
				$this->image('//*[@class="schnupper"]//img'),
				$this->links('//*[@class="schnupper__knoepfe"]/a'),
			),
			students: new Students(
				$this->text("$students//*[@class='stapel']/p"),
				$this->rehearsals($students),
				$this->text("$students//details//p"),
				array_map(
					fn (DOMElement $li): Stage => new Stage(
						(string)preg_replace('/^\d\. /', '', $this->text('.//strong', $li)),
						$this->text('.//span', $li),
					),
					$this->elements('//*[@class="weg"]/li'),
				),
				$this->images('//*[@class="fotos"]/img'),
			),
			club: new Club(
				array_map(function (DOMElement $li): TimelineEntry {
					$year = $this->text('strong', $li);
					return new TimelineEntry($year, substr($li->textContent, strlen($year)));
				}, $this->elements('//*[@class="zeitleiste"]/li')),
				$this->text('//*[@id="verein"]//details//p'),
				array_map(
					fn (DOMElement $a): Download => new Download(trim((string)$a->firstChild?->textContent), ($this->file)($a->getAttribute('href'))),
					$this->elements('//*[@class="downloads"]/a'),
				),
				$this->text('//*[@id="kontakt"]/p[1]'),
				implode("\n", array_map(static fn ($node): string => (string)$node->nodeValue, iterator_to_array($this->query('//*[@id="kontakt"]/p[2]/text()'), false))),
				$this->image('//*[@class="partner"]/img'),
				$this->text('//*[@class="partner"]/@href'),
			),
			imprint: $this->text('//*[@id="impressum"]//p'),
			privacy: $this->text('//*[@id="datenschutz"]//p'),
		);
	}

	/** @return list<Event> */
	private function events(DateTimeImmutable $start): array {
		return array_map(function (DOMElement $li) use ($start): Event {
			$date = str_contains($this->text('*[@class="termin__monat"]', $li), 'Juni')
				? new DateTimeImmutable('2027-06-12 19:30', $start->getTimezone())
				: $start;
			$location = explode(', ', $this->text('*[@class="leise"]', $li), 2)[1];
			return new Event($this->text('h3', $li), $date, $date->modify('+2 hours'), false, $location);
		}, $this->elements('//*[@class="termin"]'));
	}

	/** @return list<Post> */
	private function posts(): array {
		return array_map(function (DOMElement $post): Post {
			$networks = explode(' ', $post->getAttribute('data-netze'));
			$image = $this->images('.//img', $post)[0];
			$excerpt = '';
			foreach ($post->getElementsByTagName('span') as $span) {
				$excerpt .= $span->getAttribute('class') === 'beitrag__auszug' ? $span->textContent : '';
			}
			$time = new DateTimeImmutable($this->elements('.//time', $post)[0]->getAttribute('datetime') . ' 12:00');
			return new Post(
				$networks,
				$this->text('.//*[@class="beitrag__titel"]', $post),
				$image,
				$post->getAttribute('href'),
				$post->getAttribute('data-video'),
				$time,
				$excerpt,
			);
		}, $this->elements('//*[@class="wand"]/*'));
	}

	/** @return list<Rehearsal> */
	private function rehearsals(string $section): array {
		return array_map(static function (string $text): Rehearsal {
			preg_match('/^(\w+) (\d+) bis (\d+) Uhr$/u', $text, $match);
			$weekday = ['Montag' => 1, 'Donnerstag' => 4][$match[1] ?? ''] ?? 0;
			return new Rehearsal($weekday, ($match[2] ?? '') . ':00', ($match[3] ?? '') . ':00');
		}, $this->texts("$section//*[@class='probe']/div[1]"));
	}

	/** @return \DOMNodeList<\DOMNode|\DOMNameSpaceNode> */
	private function query(string $path, ?DOMElement $context = null): \DOMNodeList {
		$nodes = $this->xpath->query($path, $context);
		if ($nodes === false || $nodes->length === 0) {
			throw new \LogicException("Im Design nicht gefunden: $path");
		}
		return $nodes;
	}

	/** @return list<DOMElement> */
	private function elements(string $path, ?DOMElement $context = null): array {
		return array_values(array_filter(iterator_to_array($this->query($path, $context), false), static fn ($node): bool => $node instanceof DOMElement));
	}

	/** @return list<string> */
	private function texts(string $path): array {
		return array_map(static fn (DOMElement $element): string => $element->textContent, $this->elements($path));
	}

	private function text(string $path, ?DOMElement $context = null): string {
		$node = $this->query($path, $context)->item(0);
		return $node instanceof \DOMNode ? trim($node->textContent) : '';
	}

	private function image(string $path): Image {
		return $this->images($path)[0];
	}

	/** @return non-empty-list<Image> */
	private function images(string $path, ?DOMElement $context = null): array {
		$images = array_map(
			fn (DOMElement $img): Image => new Image($img->getAttribute('alt'), [1000 => ($this->file)($img->getAttribute('src'))]),
			$this->elements($path, $context),
		);
		return $images === [] ? throw new \LogicException("Kein Bild: $path") : $images;
	}

	/** @return non-empty-list<Link> */
	private function links(string $path): array {
		$links = array_map(static fn (DOMElement $a): Link => new Link($a->textContent, $a->getAttribute('href')), $this->elements($path));
		return $links === [] ? throw new \LogicException("Kein Verweis: $path") : $links;
	}
}
