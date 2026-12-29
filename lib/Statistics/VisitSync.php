<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Statistics;

use DateTimeImmutable;
use DateTimeZone;
use OCA\EasyWebseiteGenerator\Target\Target;
use OCA\EasyWebseiteGenerator\Target\TargetException;

/** Holt die Zahlen des Zählers vom Webspace in die Datenbank. */
class VisitSync {
	private const FOLDER = 'zaehlung';

	public function __construct(
		private readonly VisitStore $store,
	) {
	}

	/** Der Zähler rechnet auf dem Webspace in derselben Zeitzone. */
	public static function today(DateTimeImmutable $now): string {
		return $now->setTimezone(new DateTimeZone('Europe/Berlin'))->format('Y-m-d');
	}

	/** @throws TargetException */
	public function run(Target $target, DateTimeImmutable $now): void {
		$today = self::today($now);
		$latest = $this->store->latestDay();
		$names = array_filter($target->names(self::FOLDER), static fn (string $name): bool => preg_match('/^\d{4}-\d\d-\d\d\.php\z/', $name) === 1);
		sort($names); // Älteste zuerst: Alles vor dem neuesten gespeicherten Tag ist damit vollständig
		foreach ($names as $name) {
			$day = basename($name, '.php');
			if ($day < $latest || $day > $today) {
				continue;
			}
			$count = DayCount::parse($target->read(self::FOLDER . "/$name") ?? '');
			if ($count === null) {
				continue;
			}
			$this->store->save($day, $count);
			if ($day < $today) {
				try {
					$target->delete(self::FOLDER . "/$name");
				} catch (TargetException) {
					// Gehört die Datei einem anderen Benutzer, räumt der Zähler selbst auf
				}
			}
		}
	}
}
