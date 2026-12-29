<?php

declare(strict_types=1);

// Sichert, leert oder erneuert den Entwurf der lokalen Testinstanz (SQLite).
$files = glob('/var/www/html/data/*.db') ?: exit(1);
$db = new PDO('sqlite:' . $files[0]);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_TIMEOUT, 10);
match ($argv[1] ?? '') {
	// Eine Sicherung aus einem abgebrochenen Lauf hat Vorrang
	'sichern' => $db->exec('CREATE TABLE IF NOT EXISTS ewg_sicherung AS SELECT * FROM oc_ewg_draft'),
	'leeren' => $db->exec('DELETE FROM oc_ewg_draft'),
	'zurueck' => $db->exec('BEGIN; DELETE FROM oc_ewg_draft; INSERT INTO oc_ewg_draft SELECT * FROM ewg_sicherung; DROP TABLE ewg_sicherung; COMMIT'),
	default => exit(1),
};
