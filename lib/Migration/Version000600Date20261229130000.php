<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/** Zählt Fehler in Folge und merkt sich, ob dazu schon eine E-Mail verschickt wurde. */
class Version000600Date20261229130000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		$table = $schema->getTable('ewg_source');
		if ($table->hasColumn('failures')) {
			return null;
		}
		$table->addColumn('failures', Types::INTEGER, ['notnull' => true, 'default' => 0]);
		$table->addColumn('notified', Types::INTEGER, ['notnull' => true, 'default' => 0]);
		return $schema;
	}
}
