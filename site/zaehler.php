<?php

declare(strict_types=1);

/*
 * Zählt die Aufrufe der Webseite. Einzige PHP-Datei auf dem Webspace, ohne Verbindung zur Nextcloud.
 * Läuft auch mit älterem PHP ab 7.4. Es gibt keine Cookies und die IP-Adresse wird nie gespeichert:
 * Ein Kürzel mit täglich neuem Zufallswert verhindert nur, dass jemand am selben Tag doppelt zählt.
 */

const FOLDER = __DIR__ . '/zaehlung';
// Selbst wenn die .htaccess nicht wirkt, gibt eine Datendatei so nichts aus
const GUARD = "<?php exit; ?>\n";
const MAX_VISITORS = 20000;
const MAX_REFERRERS = 50;
const KEEP_DAYS = 60;

/** Öffnet eine Tagesdatei gesperrt, ändert ihren Inhalt und schreibt sie zurück. */
function update(string $file, callable $change): void {
	$handle = @fopen($file, 'c+b');
	if ($handle === false) {
		return;
	}
	if (flock($handle, LOCK_EX)) {
		$data = json_decode(substr((string)stream_get_contents($handle), strlen(GUARD)), true);
		$old = is_array($data) ? $data : [];
		$new = $change($old);
		if ($new !== $old) {
			$content = GUARD . json_encode($new);
			rewind($handle);
			fwrite($handle, $content);
			ftruncate($handle, strlen($content));
			fflush($handle);
		}
		flock($handle, LOCK_UN);
	}
	fclose($handle);
}

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
	http_response_code(405);
	exit;
}
http_response_code(204);
$agent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
if ($agent === '' || preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview/i', $agent)) {
	exit;
}
if (!is_dir(FOLDER) && !@mkdir(FOLDER, 0755) && !is_dir(FOLDER)) {
	http_response_code(500);
	exit;
}

$referrer = is_string($_POST['von'] ?? null) ? strtolower($_POST['von']) : '';
$referrer = (string)preg_replace('/^www\./', '', $referrer);
if (strlen($referrer) > 100 || !preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+\z/', $referrer)) {
	$referrer = '';
}

$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin'));
$today = $now->format('Y-m-d');
$isNewDay = !is_file(FOLDER . "/$today.php");

update(FOLDER . "/$today.php", static function (array $data) use ($agent, $referrer): array {
	$data += ['salt' => bin2hex(random_bytes(16)), 'views' => 0, 'visitors' => [], 'mobile' => 0, 'referrers' => []];
	$data['views']++;
	if (preg_match('/Mobi|Android|iPhone|iPad/i', $agent)) {
		$data['mobile']++;
	}
	$visitor = substr(hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . "\n" . $agent, $data['salt']), 0, 12);
	if (count($data['visitors']) < MAX_VISITORS && !in_array($visitor, $data['visitors'], true)) {
		$data['visitors'][] = $visitor;
	}
	if ($referrer !== '' && (isset($data['referrers'][$referrer]) || count($data['referrers']) < MAX_REFERRERS)) {
		$data['referrers'][$referrer] = ($data['referrers'][$referrer] ?? 0) + 1;
	}
	return $data;
});

// Beim ersten Aufruf des Tages bleiben von früheren Tagen nur Summen übrig
if ($isNewDay) {
	$oldest = $now->modify('-' . KEEP_DAYS . ' days')->format('Y-m-d');
	foreach (glob(FOLDER . '/????-??-??.php') ?: [] as $file) {
		$day = basename($file, '.php');
		if ($day < $oldest) {
			@unlink($file);
		} elseif ($day < $today) {
			update($file, static function (array $data): array {
				unset($data['salt']);
				if (is_array($data['visitors'] ?? null)) {
					$data['visitors'] = count($data['visitors']);
				}
				return $data;
			});
		}
	}
}
