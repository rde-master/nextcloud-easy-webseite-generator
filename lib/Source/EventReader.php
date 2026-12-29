<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Component\VEvent;
use Sabre\VObject\InvalidDataException;
use Sabre\VObject\Property\ICalendar\DateTime as DateTimeProperty;
use Sabre\VObject\Property\ICalendar\Duration;
use Sabre\VObject\Recur\MaxInstancesExceededException;
use Sabre\VObject\Recur\NoInstancesException;

/**
 * Macht aus Kalendereinträgen Termine für die Webseite. Übernommen werden nur
 * Titel, Zeit und Ort. Privates, Vertrauliches und Abgesagtes entfällt.
 */
final class EventReader {
	/**
	 * @param iterable<VCalendar> $objects
	 * @return list<Event>
	 */
	public static function read(iterable $objects, DateTimeImmutable $from, DateTimeImmutable $until, int $limit): array {
		$berlin = new DateTimeZone('Europe/Berlin');
		$events = [];
		foreach ($objects as $object) {
			try {
				// Löst Serien samt Ausnahmen auf. Zeiten ohne Zeitzone gelten als Berliner Zeit.
				$expanded = $object->expand($from, $until, $berlin);
			} catch (NoInstancesException|MaxInstancesExceededException|InvalidDataException|\InvalidArgumentException) {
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

	private static function event(VEvent $entry, DateTimeZone $berlin): ?Event {
		$text = static fn (string $name): string => trim((string)preg_replace('/\s+/u', ' ', (string)$entry->__get($name)));
		$start = $entry->__get('DTSTART');
		$end = $entry->__get('DTEND');
		$duration = $entry->__get('DURATION');
		$class = strtoupper($text('CLASS'));
		if (!$start instanceof DateTimeProperty || $text('SUMMARY') === '' || ($class !== '' && $class !== 'PUBLIC') || strtoupper($text('STATUS')) === 'CANCELLED') {
			return null;
		}
		$allDay = !$start->hasTime();
		$startsAt = self::local($start->getDateTime($berlin), $berlin, $allDay);
		if ($end instanceof DateTimeProperty) {
			$endsAt = self::local($end->getDateTime($berlin), $berlin, $allDay);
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
