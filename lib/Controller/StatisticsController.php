<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Controller;

use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCA\EasyWebseiteGenerator\Source\SourceStore;
use OCA\EasyWebseiteGenerator\Statistics\VisitStore;
use OCA\EasyWebseiteGenerator\Statistics\VisitSync;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IRequest;

/** Besucherzahlen. Zugriff: Mitglieder der Gruppe, siehe AccessMiddleware. */
class StatisticsController extends Controller {
	public function __construct(
		IRequest $request,
		private readonly VisitStore $visits,
		private readonly SourceStore $states,
		private readonly ITimeFactory $time,
	) {
		parent::__construct(Application::APP_ID, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/statistik')]
	public function index(): JSONResponse {
		$now = $this->time->now();
		$state = $this->states->load('visits');
		return new JSONResponse([
			'today' => VisitSync::today($now),
			'days' => $this->visits->since(VisitSync::today($now->modify('-13 months'))),
			'updatedAt' => $state->succeededAt,
			'error' => $state->error,
		]);
	}
}
