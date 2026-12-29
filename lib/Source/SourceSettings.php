<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Source;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\Calendar\ICalendar;
use OCP\Calendar\ICalendarExport;
use OCP\Calendar\IManager;
use OCP\IAppConfig;

/** Konto, dem Kalender und Fotoordner gehören. Hintergrundläufe haben keinen angemeldeten Benutzer. */
class SourceSettings {
	private const APP = Application::APP_ID;

	public function __construct(
		private readonly IAppConfig $config,
		private readonly IManager $calendars,
	) {
	}

	public function user(): string {
		return $this->config->getValueString(self::APP, 'source_user');
	}

	public function folder(): string {
		return $this->config->getValueString(self::APP, 'source_folder', 'Webseite');
	}

	public function calendar(): string {
		return $this->config->getValueString(self::APP, 'source_calendar');
	}

	public function save(string $user, string $folder, string $calendar): void {
		foreach (['source_user' => $user, 'source_folder' => $folder, 'source_calendar' => $calendar] as $key => $value) {
			$this->config->setValueString(self::APP, $key, $value);
		}
	}

	/** @return array<string, ICalendar&ICalendarExport> Kennung => Kalender des Kontos */
	public function calendars(): array {
		if ($this->user() === '') {
			return [];
		}
		$found = [];
		foreach ($this->calendars->getCalendarsForPrincipal('principals/users/' . $this->user()) as $calendar) {
			if ($calendar instanceof ICalendarExport && !$calendar->isDeleted()) {
				$found[$calendar->getUri()] = $calendar;
			}
		}
		return $found;
	}

	/** @return array{user: string, folder: string, calendar: string, calendars: list<array{id: string, label: string}>} */
	public function describe(): array {
		$calendars = [];
		foreach ($this->calendars() as $uri => $calendar) {
			$calendars[] = ['id' => (string)$uri, 'label' => $calendar->getDisplayName() ?? (string)$uri];
		}
		return ['user' => $this->user(), 'folder' => $this->folder(), 'calendar' => $this->calendar(), 'calendars' => $calendars];
	}
}
