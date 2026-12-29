<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000500Date20261229120000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('ewg_source')) {
			return null;
		}
		$table = $schema->createTable('ewg_source');
		$table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->addColumn('data', Types::TEXT, ['notnull' => false]);
		$table->addColumn('error', Types::STRING, ['notnull' => false, 'length' => 500]);
		$table->addColumn('checked_at', Types::BIGINT, ['notnull' => true]);
		$table->addColumn('succeeded_at', Types::BIGINT, ['notnull' => false]);
		$table->setPrimaryKey(['name']);
		return $schema;
	}
}
