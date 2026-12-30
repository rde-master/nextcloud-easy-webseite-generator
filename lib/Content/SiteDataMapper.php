<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Content;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\Model\Club;
use OCA\EasyWebseiteGenerator\Generator\Model\Highlight;
use OCA\EasyWebseiteGenerator\Generator\Model\Lineup;
use OCA\EasyWebseiteGenerator\Generator\Model\Link;
use OCA\EasyWebseiteGenerator\Generator\Model\Orchestra;
use OCA\EasyWebseiteGenerator\Generator\Model\Rehearsal;
use OCA\EasyWebseiteGenerator\Generator\Model\SiteData;
use OCA\EasyWebseiteGenerator\Generator\Model\Stage;
use OCA\EasyWebseiteGenerator\Generator\Model\Students;
use OCA\EasyWebseiteGenerator\Generator\Model\TimelineEntry;
use OCA\EasyWebseiteGenerator\Generator\Model\TrialCourse;
use OCA\EasyWebseiteGenerator\Source\SourceData;

/** Macht aus den gespeicherten Feldern die Daten für den Generator. */
final class SiteDataMapper {
	/** @param array<array-key, mixed> $content */
	public static function map(array $content, SourceData $sources = new SourceData()): SiteData {
		// Die Prüfung legt Aufbau und Typen fest, darauf verlassen sich die folgenden Zeilen
		$c = json_decode(json_encode(ContentSchema::normalize($content), JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);

		$alts = [];
		foreach ($c->photos->alts as $row) {
			$alts[$row->id] = $row->text;
		}
		$name = $c->general->name !== '' ? $c->general->name : 'Vereinsname';

		$highlights = [];
		foreach ($c->highlight->items as $item) {
			if ($item->enabled && $item->title !== '' && $item->date !== '') {
				$highlights[] = new Highlight(
					$item->title,
					new DateTimeImmutable("$item->date $item->time", new DateTimeZone('Europe/Berlin')),
					$item->text,
					$item->location,
					$sources->photo($item->photo, $alts),
					self::link($item->buttonLabel, $item->buttonTarget),
					$item->photoTarget,
				);
			}
		}
		$course = $c->trialCourse;
		$buttons = [];
		foreach ($course->buttons as $button) {
			$buttons[] = self::link($button->label, $button->target);
		}

		return new SiteData(
			name: $name,
			accentColor: $c->general->accentColor,
			description: $c->general->description,
			logo: $sources->photo($c->general->logo, $alts, $name),
			heroImage: $sources->photo($c->hero->photo, $alts),
			heroPosition: "{$c->hero->focusX}% {$c->hero->focusY}%",
			welcomeTitle: $c->welcome->title,
			welcomeText: $c->welcome->text,
			highlights: $highlights,
			highlightCarousel: $c->highlight->carousel,
			events: $sources->events,
			posts: $sources->posts(
				array_values(array_filter(['instagram', 'facebook', 'youtube'], static fn (string $network): bool => $c->news->$network)),
				$c->news->hidden,
				$c->news->pinned,
				$c->news->order,
			),
			orchestra: new Orchestra(
				$c->orchestra->text,
				$sources->photo($c->orchestra->photo, $alts),
				self::rehearsals($c->orchestra->rehearsals),
				rehearsalNote: $c->orchestra->rehearsalNote,
				repertoire: self::filled($c->orchestra->repertoire),
				lineup: new Lineup($c->orchestra->frontName, $c->orchestra->frontCount, self::filled($c->orchestra->groups)),
				gallery: $sources->gallery('Orchester', $alts),
			),
			trialCourse: $course->title === '' ? null : new TrialCourse($course->title, $course->text, $sources->photo($course->photo, $alts), array_values(array_filter($buttons))),
			students: new Students(
				$c->students->text,
				self::rehearsals($c->students->rehearsals),
				$c->students->rehearsalNote,
				array_map(
					static fn (\stdClass $row): Stage => new Stage($row->title, $row->text),
					array_values(array_filter($c->students->stages, static fn (\stdClass $row): bool => $row->title !== '')),
				),
				$sources->gallery('Schüler', $alts),
			),
			club: new Club(
				array_map(
					static fn (\stdClass $row): TimelineEntry => new TimelineEntry($row->year, $row->text),
					array_values(array_filter($c->club->timeline, static fn (\stdClass $row): bool => $row->year . $row->text !== '')),
				),
				$c->club->history,
				$sources->documents(),
				$c->club->email,
				$c->club->address,
				$sources->photo($c->club->partnerPhoto, $alts),
				$c->club->partnerUrl,
			),
			imprint: $c->legal->imprint,
			privacy: $c->legal->privacy,
			countVisits: $c->statistics->enabled,
			favicon: $sources->photo($c->general->favicon, []),
		);
	}

	private static function link(string $label, string $target): ?Link {
		return $label === '' || $target === '' ? null : new Link($label, $target);
	}

	/**
	 * @param array<\stdClass> $rows
	 * @return list<Rehearsal>
	 */
	private static function rehearsals(array $rows): array {
		usort($rows, static fn (\stdClass $a, object $b): int => [$a->weekday, $a->start] <=> [$b->weekday, $b->start]);
		return array_map(static fn (\stdClass $row): Rehearsal => new Rehearsal($row->weekday, $row->start, $row->end), $rows);
	}

	/**
	 * @param array<string> $items
	 * @return list<string>
	 */
	private static function filled(array $items): array {
		return array_values(array_filter($items, static fn (string $item): bool => $item !== ''));
	}
}
