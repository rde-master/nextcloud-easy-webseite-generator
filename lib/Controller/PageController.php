<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller {
	public function __construct(IRequest $request) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Ohne NoAdminRequired lässt Nextcloud nur Administratoren zu.
	 * NoCSRFRequired ist hier nötig, weil die Seite direkt im Browser aufgerufen
	 * wird. Sie zeigt nur etwas an und ändert nichts.
	 *
	 * @return TemplateResponse<Http::STATUS_OK, array{}>
	 */
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/')]
	public function index(): TemplateResponse {
		Util::addScript(Application::APP_ID, Application::APP_ID . '-main');
		Util::addStyle(Application::APP_ID, Application::APP_ID . '-main');

		return new TemplateResponse(Application::APP_ID, 'index');
	}
}
