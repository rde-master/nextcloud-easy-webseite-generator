<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Target;

use CurlHandle;

/**
 * Verschlüsselte Übertragung per FTPS. Ohne TLS oder mit ungültigem Zertifikat
 * kommt keine Verbindung zustande, unverschlüsseltes FTP gibt es nicht.
 */
final class FtpsTarget implements Target {
	// Für diese Fehler von curl hat PHP keine Konstanten
	private const LOGIN_DENIED = 67;
	private const FILE_NOT_FOUND = 78;

	private readonly CurlHandle $curl;
	private readonly string $prefix;
	/** @var array<string, true> */
	private array $folders = [];

	/** @param string $folder Ordner ab dem Startordner des FTP-Benutzers, leer für den Startordner */
	public function __construct(
		private readonly string $host,
		private readonly int $port,
		private readonly string $user,
		#[\SensitiveParameter]
		private readonly string $password,
		string $folder,
		private readonly string $certificates,
	) {
		if (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?\z/i', $host) || $port < 1 || $port > 65535) {
			throw new TargetException('Der Servername oder der Port ist ungültig.');
		}
		$folder = trim($folder, '/');
		if (preg_match('~[^\w ./-]|(^|/)\.\.?(/|$)|//~', $folder)) {
			throw new TargetException('Der Ordner enthält unzulässige Zeichen.');
		}
		$this->prefix = $folder === '' ? '' : "$folder/";
		$this->curl = curl_init();
	}

	#[\Override]
	public function names(string $folder): array {
		$path = $this->prefix . ($folder === '' ? '' : TargetPath::check($folder) . '/');
		[$code, $list] = $this->request($path, [CURLOPT_CUSTOMREQUEST => 'MLSD']);
		$names = [];
		if ($code === CURLE_OK) {
			foreach (preg_split('/\r?\n/', $list) ?: [] as $line) {
				if (preg_match('/^([^ ]*) (.+)$/', $line, $match) && !preg_match('/type=[cp]dir;/i', $match[1])) {
					$names[] = $match[2];
				}
			}
		} elseif ($folder !== '' && $code === CURLE_FTP_COULDNT_RETR_FILE) {
			return []; // Unterordner gibt es noch nicht
		} else {
			// Ältere Server kennen MLSD nicht
			[$code, $list] = $this->request($path, [CURLOPT_CUSTOMREQUEST => 'NLST -a']);
			$this->ensure($code);
			$names = array_map(basename(...), array_filter(preg_split('/\r?\n/', $list) ?: [], static fn (string $line): bool => $line !== ''));
		}
		return array_values(array_diff($names, ['.', '..']));
	}

	#[\Override]
	public function read(string $path): ?string {
		[$code, $content] = $this->request($this->prefix . TargetPath::check($path));
		if ($code === self::FILE_NOT_FOUND) {
			return null;
		}
		$this->ensure($code);
		return $content;
	}

	#[\Override]
	public function write(string $path, string $content): void {
		$folder = dirname(TargetPath::check($path));
		if ($folder !== '.' && !isset($this->folders[$folder])) {
			$this->command(["*MKD {$this->prefix}$folder"]); // * heißt: Der Ordner darf schon da sein
			$this->folders[$folder] = true;
		}
		$stream = fopen('php://temp', 'r+b');
		if ($stream === false) {
			throw new TargetException('Zu wenig Speicher für die Übertragung.');
		}
		fwrite($stream, $content);
		rewind($stream);
		[$code] = $this->request($this->prefix . $path, [
			CURLOPT_UPLOAD => true,
			CURLOPT_INFILE => $stream,
			CURLOPT_INFILESIZE => strlen($content),
		]);
		fclose($stream);
		$this->ensure($code);
	}

	#[\Override]
	public function rename(string $from, string $to): void {
		$this->command(['RNFR ' . $this->prefix . TargetPath::check($from), 'RNTO ' . $this->prefix . TargetPath::check($to)]);
	}

	#[\Override]
	public function delete(string $path): void {
		$this->command(['*DELE ' . $this->prefix . TargetPath::check($path)]);
	}

	/** @param list<string> $commands */
	private function command(array $commands): void {
		[$code] = $this->request('', [CURLOPT_QUOTE => $commands, CURLOPT_NOBODY => true]);
		$this->ensure($code);
	}

	/**
	 * @param array<int, mixed> $options
	 * @return array{int, string}
	 */
	private function request(string $path, array $options = []): array {
		curl_reset($this->curl); // Die Verbindung bleibt dabei offen
		curl_setopt_array($this->curl, $options + [
			CURLOPT_URL => "ftp://$this->host:$this->port/" . implode('/', array_map(rawurlencode(...), explode('/', $path))),
			CURLOPT_PROTOCOLS => CURLPROTO_FTP,
			CURLOPT_USERNAME => $this->user,
			CURLOPT_PASSWORD => $this->password,
			CURLOPT_USE_SSL => CURLUSESSL_ALL,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			// Viele Server verlangen je Datei die Wiederaufnahme der TLS-Sitzung. Bei TLS 1.3
			// gehen curl dafür nach einigen Dateien die Tickets aus, mit TLS 1.2 klappt es.
			CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2 | CURL_SSLVERSION_MAX_TLSv1_2,
			CURLOPT_CAINFO => $this->certificates,
			CURLOPT_PROXY => '',
			CURLOPT_FTP_FILEMETHOD => CURLFTPMETHOD_NOCWD,
			CURLOPT_FTP_SKIP_PASV_IP => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => 60,
			CURLOPT_RETURNTRANSFER => true,
		]);
		$result = curl_exec($this->curl);
		return [curl_errno($this->curl), is_string($result) ? $result : ''];
	}

	private function ensure(int $code): void {
		if ($code === CURLE_OK) {
			return;
		}
		throw new TargetException(match ($code) {
			CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEOUTED => 'Der Webspace ist nicht erreichbar. Stimmen Servername und Port?',
			self::LOGIN_DENIED => 'Benutzername oder Passwort für den Webspace stimmen nicht.',
			CURLE_FTP_SSL_FAILED => 'Der Webspace bietet keine verschlüsselte Verbindung an.',
			CURLE_SSL_CACERT, CURLE_SSL_CONNECT_ERROR => 'Das Zertifikat des Webspace ist ungültig oder passt nicht zum Servernamen.',
			default => "Die Übertragung zum Webspace ist fehlgeschlagen (Fehler $code).",
		});
	}
}
