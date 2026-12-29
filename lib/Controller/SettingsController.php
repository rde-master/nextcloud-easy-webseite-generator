<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\AppInfo\Application;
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
}
