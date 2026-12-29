<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Besucherzahlen der Webseite, eine Zeile je Tag. */
class Version000800Date20261229140000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('ewg_visits')) {
			return null;
		}
		$table = $schema->createTable('ewg_visits');
		$table->addColumn('day', Types::STRING, ['notnull' => true, 'length' => 10]);
		$table->addColumn('views', Types::INTEGER, ['notnull' => true, 'default' => 0]);
		$table->addColumn('visitors', Types::INTEGER, ['notnull' => true, 'default' => 0]);
		$table->addColumn('mobile', Types::INTEGER, ['notnull' => true, 'default' => 0]);
		$table->addColumn('referrers', Types::TEXT, ['notnull' => false]);
		$table->setPrimaryKey(['day']);
		return $schema;
	}
}
