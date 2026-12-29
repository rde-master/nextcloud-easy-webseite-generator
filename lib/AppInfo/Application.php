<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\AppInfo;

use OCA\EasyWebseiteGenerator\Listener\NavigationListener;
use OCA\EasyWebseiteGenerator\Middleware\AccessMiddleware;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

class Application extends App implements IBootstrap {
	public const APP_ID = 'easywebseitegenerator';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	#[\Override]
	public function register(IRegistrationContext $context): void {
		$context->registerMiddleware(AccessMiddleware::class);
		$context->registerEventListener(LoadAdditionalEntriesEvent::class, NavigationListener::class);
	}

	#[\Override]
	public function boot(IBootContext $context): void {
	}
}
