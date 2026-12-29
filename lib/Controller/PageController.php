<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Content\DraftStore;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IRequest;
use OCP\Util;

class PageController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly DraftStore $drafts,
		private readonly IInitialState $state,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	/**
	 * Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware.
	 * NoCSRFRequired ist nur hier nötig, weil die Seite direkt im Browser aufgerufen
	 * wird. Sie zeigt nur etwas an und ändert nichts.
	 *
	 * @return TemplateResponse<Http::STATUS_OK, array{}>
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/')]
	public function index(): TemplateResponse {
		$draft = $this->drafts->load();
		$this->state->provideInitialState('draft', ['content' => $draft->content, 'revision' => $draft->revision]);
		Util::addScript(Application::APP_ID, Application::APP_ID . '-main');
		Util::addStyle(Application::APP_ID, Application::APP_ID . '-main');

		return new TemplateResponse(Application::APP_ID, 'index');
	}
}
