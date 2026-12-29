<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Listener;

use OCA\EasyWebseiteGenerator\Access\AccessGroup;
use OCA\EasyWebseiteGenerator\AppInfo\Application;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

/**
 * Zeigt den Menüpunkt nur Personen, die ihn auch öffnen dürfen.
 *
 * @template-implements IEventListener<LoadAdditionalEntriesEvent>
 */
class NavigationListener implements IEventListener {
	public function __construct(
		private readonly INavigationManager $navigation,
		private readonly IURLGenerator $urls,
		private readonly IUserSession $session,
		private readonly AccessGroup $group,
	) {
	}

	#[\Override]
	public function handle(Event $event): void {
		if (!$event instanceof LoadAdditionalEntriesEvent || !$this->group->includes($this->session->getUser()?->getUID())) {
			return;
		}
		$this->navigation->add([
			'id' => Application::APP_ID,
			'app' => Application::APP_ID,
			'name' => 'Webseite',
			'href' => $this->urls->linkToRoute(Application::APP_ID . '.page.index'),
			'icon' => $this->urls->imagePath(Application::APP_ID, 'app.svg'),
			'order' => 50,
		]);
	}
}
