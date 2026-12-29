<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\Node;
use Sabre\VObject\Property;
use Sabre\VObject\Property\ICalendar\DateTime as DateTimeProperty;
use Sabre\VObject\Property\ICalendar\Duration;

/**
 * Macht aus Kalendereinträgen Termine für die Webseite. Übernommen werden nur
 * Titel, Zeit und Ort. Privates, Vertrauliches und Abgesagtes entfällt.
 */
final class EventReader {
	/**
	 * @param iterable<VCalendar&iterable<Node>> $objects
	 * @return list<Event>
	 */
	public static function read(iterable $objects, DateTimeImmutable $from, DateTimeImmutable $until, int $limit): array {
		$berlin = new DateTimeZone('Europe/Berlin');
		$events = [];
		foreach ($objects as $object) {
			try {
				// Löst Serien samt Ausnahmen auf. Zeiten ohne Zeitzone gelten als Berliner Zeit.
				$expanded = $object->expand($from, $until, $berlin);
			} catch (\Exception) {
				continue; // Ein kaputter Eintrag darf die übrigen nicht verhindern
			}
			foreach ($expanded->select('VEVENT') as $entry) {
				$event = $entry instanceof VEvent ? self::event($entry, $berlin) : null;
				if ($event !== null && ($event->end > $from || $event->start >= $from) && $event->start < $until) {
					$events[] = $event;
				}
			}
		}
		usort($events, static fn (Event $a, Event $b): int => [$a->start, $a->title] <=> [$b->start, $b->title]);
		return array_slice($events, 0, $limit);
	}

	/** @param VEvent&iterable<Node> $entry */
	private static function event(VEvent $entry, DateTimeZone $berlin): ?Event {
		$text = static function (string $name) use ($entry): string {
			$property = $entry->__get($name);
			return $property instanceof Property ? trim((string)preg_replace('/\s+/u', ' ', (string)$property)) : '';
		};
		$start = $entry->__get('DTSTART');
		$end = $entry->__get('DTEND');
		$duration = $entry->__get('DURATION');
		$class = strtoupper($text('CLASS'));
		if (!$start instanceof DateTimeProperty || $text('SUMMARY') === '' || ($class !== '' && $class !== 'PUBLIC') || strtoupper($text('STATUS')) === 'CANCELLED') {
			return null;
		}
		$allDay = !$start->hasTime();
		$startDate = $start->getDateTime($berlin);
		if ($startDate === null) {
			return null;
		}
		$startsAt = self::local($startDate, $berlin, $allDay);
		$endDate = $end instanceof DateTimeProperty ? $end->getDateTime($berlin) : null;
		if ($endDate !== null) {
			$endsAt = self::local($endDate, $berlin, $allDay);
		} elseif ($duration instanceof Duration) {
			$endsAt = $startsAt->add($duration->getDateInterval());
		} else {
			$endsAt = $allDay ? $startsAt->modify('+1 day') : $startsAt;
		}
		if ($allDay && $endsAt <= $startsAt) {
			$endsAt = $startsAt->modify('+1 day');
		}
		return new Event(mb_substr($text('SUMMARY'), 0, 200), $startsAt, max($startsAt, $endsAt), $allDay, mb_substr($text('LOCATION'), 0, 200));
	}

	/** Ganztägige Termine behalten ihr Datum, alle anderen werden in Berliner Zeit umgerechnet. */
	private static function local(DateTimeInterface $date, DateTimeZone $berlin, bool $allDay): DateTimeImmutable {
		return $allDay
			? new DateTimeImmutable($date->format('Y-m-d'), $berlin)
			: DateTimeImmutable::createFromInterface($date)->setTimezone($berlin);
	}
}
