<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Publishing;

use OCA\EasyWebseiteGenerator\Source\SocialSettings;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCP\IURLGenerator;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;

/** Meldet Störungen genau einmal und noch einmal, sobald alles wieder läuft. */
class AlertService {
	public const NAMES = [
		'folder' => 'Fotos und Dokumente', 'calendar' => 'Kalender', 'instagram' => 'Instagram',
		'facebook' => 'Facebook', 'youtube' => 'YouTube', 'website' => 'Webseite', 'visits' => 'Besucherzähler',
	];
	private const FAILURES = 3;

	public function __construct(
		private readonly SocialSettings $settings,
		private readonly SourceStore $states,
		private readonly IMailer $mailer,
		private readonly IURLGenerator $urls,
		private readonly LoggerInterface $logger,
	) {
	}

	/** Nach jedem automatischen Lauf aufrufen. */
	public function notify(): void {
		$broken = $fixed = [];
		foreach (self::NAMES as $name => $label) {
			$state = $this->states->load($name);
			if (!$state->notified && $state->failures >= self::FAILURES) {
				$broken[$name] = "$label: $state->error";
			} elseif ($state->notified && $state->failures === 0) {
				$fixed[$name] = $label;
			}
		}
		if ($broken !== [] && $this->send('Störung bei der Webseite', "Seit mehreren Versuchen klappt etwas nicht. Die Webseite zeigt so lange den letzten Stand.\n\n- " . implode("\n- ", $broken))) {
			array_map(fn (string $name) => $this->states->setNotified($name, true), array_keys($broken));
		}
		if ($fixed !== [] && $this->send('Die Webseite läuft wieder', "Diese Störung ist behoben:\n\n- " . implode("\n- ", $fixed))) {
			array_map(fn (string $name) => $this->states->setNotified($name, false), array_keys($fixed));
		}
	}

	public function sendTest(): bool {
		return $this->send('Testnachricht zur Webseite', 'An diese Adresse schickt die App eine Nachricht, wenn etwas mehrmals hintereinander nicht klappt.');
	}

	private function send(string $subject, string $text): bool {
		$email = $this->settings->alertEmail();
		if ($email === '') {
			return false;
		}
		$link = $this->urls->linkToRouteAbsolute('easywebseitegenerator.page.index');
		try {
			$message = $this->mailer->createMessage();
			$message->setTo([$email]);
			$message->setSubject($subject);
			$message->setPlainBody("Hallo,\n\n$text\n\nMehr dazu steht in der Nextcloud unter „Status“:\n$link\n");
			return $this->mailer->send($message) === [];
		} catch (\Exception $e) {
			$this->logger->warning('Störungsmail nicht verschickt', ['exception' => $e, 'app' => 'easywebseitegenerator']);
			return false;
		}
	}
}
