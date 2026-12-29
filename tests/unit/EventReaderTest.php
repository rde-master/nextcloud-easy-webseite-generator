<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use DateTimeImmutable;
use OCA\EasyWebseiteGenerator\Generator\Model\Event;
use OCA\EasyWebseiteGenerator\Source\EventReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\Reader;

final class EventReaderTest extends TestCase {
	/** @return list<string> je Termin "Titel|Beginn|Ende|ganztägig|Ort" */
	private static function read(string $entries, string $now = '2027-01-01 12:00', int $limit = 100): array {
		$calendar = Reader::read("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Test//DE\r\n" . str_replace("\n", "\r\n", trim($entries)) . "\r\nEND:VCALENDAR\r\n");
		self::assertInstanceOf(VCalendar::class, $calendar);
		$from = new DateTimeImmutable("$now Europe/Berlin");
		return array_map(static fn (Event $event): string => implode('|', [
			$event->title, $event->start->format('Y-m-d H:i T'), $event->end->format('Y-m-d H:i T'), $event->allDay ? 'ja' : 'nein', $event->location,
		]), EventReader::read([$calendar], $from, $from->modify('+2 years'), $limit));
	}

	private static function event(string $lines): string {
		return "BEGIN:VEVENT\nUID:eins\nDTSTAMP:20260101T000000Z\n$lines\nEND:VEVENT\n";
	}

	/** @param list<string> $expected */
	#[DataProvider('entries')]
	public function testTermine(string $lines, array $expected, string $now = '2027-01-01 12:00'): void {
		self::assertSame($expected, self::read(self::event($lines), $now));
	}

	/** @return iterable<string, array{0: string, 1: list<string>, 2?: string}> */
	public static function entries(): iterable {
		yield 'Zeitzone' => ["SUMMARY:Konzert\nDTSTART;TZID=America/New_York:20270301T120000\nDTEND;TZID=America/New_York:20270301T140000", ['Konzert|2027-03-01 18:00 CET|2027-03-01 20:00 CET|nein|']];
		yield 'UTC im Sommer' => ["SUMMARY:Konzert\nDTSTART:20270701T170000Z\nDTEND:20270701T190000Z\nLOCATION:Halle\\, Saal 1", ['Konzert|2027-07-01 19:00 CEST|2027-07-01 21:00 CEST|nein|Halle, Saal 1']];
		yield 'ohne Zeitzone' => ["SUMMARY:Konzert\nDTSTART:20270701T190000\nDURATION:PT90M", ['Konzert|2027-07-01 19:00 CEST|2027-07-01 20:30 CEST|nein|']];
		yield 'ganztägig' => ["SUMMARY:Fest\nDTSTART;VALUE=DATE:20270508", ['Fest|2027-05-08 00:00 CEST|2027-05-09 00:00 CEST|ja|']];
		yield 'mehrtägig' => ["SUMMARY:Fahrt\nDTSTART;VALUE=DATE:20270327\nDTEND;VALUE=DATE:20270330", ['Fahrt|2027-03-27 00:00 CET|2027-03-30 00:00 CEST|ja|']];
		yield 'Sonderzeichen' => ["SUMMARY:Bräuche & <b>Töne</b>\\; 🎶\\nzweite Zeile\nDTSTART:20270301T180000Z", ['Bräuche & <b>Töne</b>; 🎶 zweite Zeile|2027-03-01 19:00 CET|2027-03-01 19:00 CET|nein|']];
		yield 'läuft noch' => ["SUMMARY:Fahrt\nDTSTART:20261231T100000Z\nDTEND:20270102T100000Z", ['Fahrt|2026-12-31 11:00 CET|2027-01-02 11:00 CET|nein|']];
		yield 'heute ganztägig' => ["SUMMARY:Fest\nDTSTART;VALUE=DATE:20270101", ['Fest|2027-01-01 00:00 CET|2027-01-02 00:00 CET|ja|'], '2027-01-01 23:30'];
		yield 'vorbei' => ["SUMMARY:Alt\nDTSTART:20261231T100000Z\nDTEND:20261231T110000Z", []];
		yield 'abgesagt' => ["SUMMARY:Konzert\nSTATUS:CANCELLED\nDTSTART:20270301T180000Z", []];
		yield 'privat' => ["SUMMARY:Sitzung\nCLASS:PRIVATE\nDTSTART:20270301T180000Z", []];
		yield 'vertraulich' => ["SUMMARY:Sitzung\nCLASS:CONFIDENTIAL\nDTSTART:20270301T180000Z", []];
		yield 'ohne Titel' => ['DTSTART:20270301T180000Z', []];
		yield 'Serie über die Zeitumstellung' => ["SUMMARY:Probe\nDTSTART;TZID=Europe/Berlin:20270322T190000\nDTEND;TZID=Europe/Berlin:20270322T210000\nRRULE:FREQ=WEEKLY;COUNT=2", [
			'Probe|2027-03-22 19:00 CET|2027-03-22 21:00 CET|nein|', 'Probe|2027-03-29 19:00 CEST|2027-03-29 21:00 CEST|nein|',
		]];
	}

	public function testSerieMitAusnahmen(): void {
		$series = self::event("SUMMARY:Probe\nDTSTART;TZID=Europe/Berlin:20270301T190000\nDTEND;TZID=Europe/Berlin:20270301T210000\nRRULE:FREQ=WEEKLY;COUNT=5\nEXDATE;TZID=Europe/Berlin:20270308T190000")
			. self::event("SUMMARY:Probe\nRECURRENCE-ID;TZID=Europe/Berlin:20270315T190000\nDTSTART;TZID=Europe/Berlin:20270315T190000\nSTATUS:CANCELLED")
			. self::event("SUMMARY:Hauptprobe\nRECURRENCE-ID;TZID=Europe/Berlin:20270322T190000\nDTSTART;TZID=Europe/Berlin:20270323T180000\nDTEND;TZID=Europe/Berlin:20270323T200000");
		self::assertSame([
			'Probe|2027-03-01 19:00 CET|2027-03-01 21:00 CET|nein|',
			'Hauptprobe|2027-03-23 18:00 CET|2027-03-23 20:00 CET|nein|',
			'Probe|2027-03-29 19:00 CEST|2027-03-29 21:00 CEST|nein|',
		], self::read($series));
	}

	public function testSerieOhneEndeIstBegrenzt(): void {
		self::assertCount(100, self::read(self::event("SUMMARY:Probe\nDTSTART:20270104T180000Z\nRRULE:FREQ=WEEKLY")));
	}

	public function testKeinTermin(): void {
		self::assertSame([], self::read("BEGIN:VTODO\nUID:eins\nDTSTAMP:20260101T000000Z\nSUMMARY:Aufgabe\nEND:VTODO"));
	}
}
