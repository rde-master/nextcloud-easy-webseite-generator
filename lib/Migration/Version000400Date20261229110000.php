<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000400Date20261229110000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if ($schema->hasTable('ewg_release')) {
			return null;
		}
		$table = $schema->createTable('ewg_release');
		$table->addColumn('id', Types::BIGINT, ['notnull' => true, 'autoincrement' => true]);
		$table->addColumn('action', Types::STRING, ['notnull' => true, 'length' => 16]);
		$table->addColumn('content', Types::TEXT, ['notnull' => false]);
		$table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
		$table->addColumn('finished_at', Types::BIGINT, ['notnull' => false]);
		$table->addColumn('release_id', Types::BIGINT, ['notnull' => false]);
		$table->setPrimaryKey(['id']);
		return $schema;
	}
}
