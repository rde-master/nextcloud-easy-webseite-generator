<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Generator\Html;
use OCA\EasyWebseiteGenerator\Publishing\Publisher;
use OCA\EasyWebseiteGenerator\Target\TargetException;
use OCA\EasyWebseiteGenerator\Target\TargetSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/** Nur für Administratoren: Es fehlt absichtlich NoAdminRequired, dazu prüft die AccessMiddleware. */
class SettingsController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly AccessGroup $group,
		private readonly TargetSettings $target,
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
}
