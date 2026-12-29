<?php

declare(strict_types=1);

// Sichert, leert oder erneuert Entwurf, Stände und Einstellungen der lokalen Testinstanz (SQLite).
$files = glob('/var/www/html/data/*.db') ?: exit(1);
$db = new PDO('sqlite:' . $files[0]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_TIMEOUT, 10);

$own = "appid = 'easywebseitegenerator' AND configkey IN ('group', 'site_id') OR appid = 'easywebseitegenerator' AND (configkey LIKE 'target_%' OR configkey LIKE 'source_%' OR configkey LIKE 'meta_%' OR configkey LIKE 'youtube_%' OR configkey = 'alert_email')";
$tables = ['ewg_draft' => '1 = 1', 'ewg_release' => '1 = 1', 'ewg_source' => '1 = 1', 'ewg_visits' => '1 = 1', 'appconfig' => $own];
$db->beginTransaction();
foreach ($tables as $table => $where) {
	match ($argv[1] ?? '') {
		// Eine Sicherung aus einem abgebrochenen Lauf hat Vorrang
		'sichern' => $db->exec("CREATE TABLE IF NOT EXISTS sicherung_$table AS SELECT * FROM oc_$table WHERE $where"),
		'leeren' => $db->exec("DELETE FROM oc_$table WHERE $where"),
		'zurueck' => $db->exec("DELETE FROM oc_$table WHERE $where; INSERT INTO oc_$table SELECT * FROM sicherung_$table; DROP TABLE sicherung_$table"),
		default => exit(1),
	};
}
$db->commit();
