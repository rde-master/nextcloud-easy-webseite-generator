<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000300Date20261229100000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('ewg_draft')) {
			return null;
		}
		$table = $schema->createTable('ewg_draft');
		$table->addColumn('name', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->addColumn('revision', Types::INTEGER, ['notnull' => true]);
		$table->addColumn('content', Types::TEXT, ['notnull' => true]);
		$table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
		$table->addColumn('updated_at', Types::BIGINT, ['notnull' => true]);
		$table->setPrimaryKey(['name']);
		return $schema;
	}
}
