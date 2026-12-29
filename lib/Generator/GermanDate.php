<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Generator;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;

/** Deutsche Datumsangaben, unabhängig von Spracheinstellungen des Servers. */
final class GermanDate {
	public const WEEKDAYS = [1 => 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'];
	private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

	public static function local(DateTimeImmutable $date): DateTimeImmutable {
		return $date->setTimezone(new DateTimeZone('Europe/Berlin'));
	}

	public static function month(DateTimeImmutable $date): string {
		return self::MONTHS[(int)$date->format('n')];
	}

	/** "14" oder "14:30" */
	public static function clock(string $hoursMinutes): string {
		[$hours, $minutes] = array_map(intval(...), explode(':', $hoursMinutes));
		return $minutes === 0 ? (string)$hours : sprintf('%d:%02d', $hours, $minutes);
	}

	/** "Sonntag, 9. Mai 2027, 14 Uhr" */
	public static function long(DateTimeImmutable $date): string {
		$date = self::local($date);
		return self::WEEKDAYS[(int)$date->format('N')] . ', ' . $date->format('j') . '. ' . self::month($date)
			. $date->format(' Y') . ', ' . self::clock($date->format('H:i')) . ' Uhr';
	}

	/** "14 Uhr, Ort", bei mehrtägigen Terminen mit dem letzten Tag */
	public static function eventDetails(Event $event): string {
		$start = $event->allDay ? $event->start : self::local($event->start);
		$end = $event->allDay ? $event->end : self::local($event->end);
		$last = max($start, $end->modify('-1 second'));
		$details = $event->allDay ? [] : [self::clock($start->format('H:i')) . ' Uhr'];
		if ($last->format('Y-m-d') !== $start->format('Y-m-d')) {
			$details[] = 'bis ' . $last->format('j') . '. ' . self::month($last);
		}
		$details[] = $event->location;
		return implode(', ', array_filter($details, static fn (string $part): bool => $part !== ''));
	}
}
