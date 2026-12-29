<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Publishing\Publisher;
use OCA\EasyWebseiteGenerator\Source\FolderSource;
use OCA\EasyWebseiteGenerator\Source\SourceException;
use OCA\EasyWebseiteGenerator\Source\SourceSettings;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\NotPermittedException;
use OCP\IRequest;
use OCP\IUserManager;

/** Nur für Administratoren: Es fehlt absichtlich NoAdminRequired, dazu prüft die AccessMiddleware. */
class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly AccessGroup $group,
		private readonly TargetSettings $target,
		private readonly SourceSettings $sources,
		private readonly FolderSource $folder,
		private readonly SourceStore $states,
		private readonly IUserManager $users,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen')]
	public function save(string $group): JSONResponse {
		if (!$this->group->exists($group)) {
			return new JSONResponse(['message' => 'Diese Gruppe gibt es nicht.'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		$this->group->set($group);
		return new JSONResponse(['group' => $group]);
	}

	/** Speichert das Ablageziel und prüft es, ohne dort etwas zu verändern. */
	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen/ablage')]
	public function saveTarget(string $type, string $path = '', string $host = '', int $port = 21, string $user = '', #[\SensitiveParameter] string $password = '', string $folder = '', string $address = ''): JSONResponse {
		$address = trim($address);
		if (!in_array($type, ['local', 'ftps'], true)) {
			return new JSONResponse(['message' => 'Bitte wähle eine Art der Ablage.'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		if ($address !== '' && !str_starts_with((string)Html::safeUrl($address), 'https://')) {
			return new JSONResponse(['message' => 'Die Adresse der Webseite muss mit https:// beginnen.'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		$this->target->save($type, trim($path), trim($host), $port, trim($user), $password, trim($folder), $address);
		$message = 'Gespeichert. Die Verbindung steht und der Zielordner ist geeignet.';
		$ok = true;
		try {
			(new Publisher())->inspect($this->target->open(), $this->target->siteId());
		} catch (TargetException $e) {
			$message = 'Gespeichert, aber noch nicht einsatzbereit: ' . $e->getMessage();
			$ok = false;
		}
		return new JSONResponse(['ok' => $ok, 'message' => $message, 'target' => $this->target->describe()]);
	}

	/** Wählt Konto, Fotoordner und Kalender. Fehlende Ordner werden angelegt. */
	#[FrontpageRoute(verb: 'PUT', url: '/einstellungen/quellen')]
	public function saveSources(string $user, string $folder = 'Webseite', string $calendar = ''): JSONResponse {
		$user = trim($user);
		$folder = trim($folder, " /\n\r\t");
		if ($this->users->get($user) === null) {
			return new JSONResponse(['message' => 'Dieses Konto gibt es nicht.'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		if ($folder === '' || preg_match('~(^|/)\.\.?(/|$)~', $folder)) {
			return new JSONResponse(['message' => 'Bitte gib den Namen eines Ordners an.'], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		if ($user !== $this->sources->user() || $folder !== $this->sources->folder()) {
			$this->states->reset($this->folder->name());
		}
		if ($user !== $this->sources->user() || $calendar !== $this->sources->calendar()) {
			$this->states->reset('calendar');
		}
		$this->sources->save($user, $folder, $calendar);
		if ($calendar !== '' && !isset($this->sources->calendars()[$calendar])) {
			$this->sources->save($user, $folder, '');
		}
		try {
			$this->folder->createFolders();
		} catch (SourceException|NotPermittedException $e) {
			$message = $e instanceof SourceException ? $e->getMessage() : 'Das Konto darf diesen Ordner nicht anlegen.';
			return new JSONResponse(['message' => $message], Http::STATUS_UNPROCESSABLE_ENTITY);
		}
		return new JSONResponse(['sources' => $this->sources->describe()]);
	}
}
