<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Target;

/** Ordner auf demselben Server, zum Beispiel der Webspace neben der Nextcloud. */
final class LocalTarget implements Target {
	private readonly string $root;

	/**
	 * @param list<string> $protected Ordner der Nextcloud, die weder Ziel sein noch darin liegen dürfen
	 * @throws TargetException
	 */
	public function __construct(string $root, array $protected) {
		$real = str_starts_with($root, '/') ? realpath($root) : false;
		if ($real === false || !is_dir($real) || !is_writable($real)) {
			throw new TargetException('Den Zielordner gibt es nicht oder die Nextcloud darf dort nicht schreiben.');
		}
		foreach ($protected as $folder) {
			$folder = realpath($folder);
			if ($folder !== false && (str_starts_with("$folder/", rtrim($real, '/') . '/') || str_starts_with("$real/", "$folder/"))) {
				throw new TargetException('Der Zielordner darf nicht in der Nextcloud liegen und sie nicht enthalten.');
			}
		}
		$this->root = $real;
	}

	#[\Override]
	public function names(string $folder): array {
		$path = $folder === '' ? $this->root : $this->root . '/' . TargetPath::check($folder);
		if (!is_dir($path)) {
			return [];
		}
		$names = scandir($path);
		if ($names === false) {
			throw new TargetException('Der Zielordner lässt sich nicht lesen.');
		}
		return array_values(array_diff($names, ['.', '..']));
	}

	#[\Override]
	public function read(string $path): ?string {
		$file = $this->resolve($path);
		if (!file_exists($file)) {
			return null;
		}
		$content = @file_get_contents($file);
		return $content === false ? throw new TargetException('Eine Datei im Zielordner lässt sich nicht lesen.') : $content;
	}

	#[\Override]
	public function write(string $path, string $content): void {
		$file = $this->resolve($path);
		if (@file_put_contents($file, $content) !== strlen($content)) {
			throw new TargetException('Eine Datei konnte nicht geschrieben werden. Vielleicht ist der Speicherplatz voll.');
		}
		@chmod($file, 0644);
	}

	#[\Override]
	public function rename(string $from, string $to): void {
		if (!@rename($this->resolve($from), $this->resolve($to))) {
			throw new TargetException('Eine Datei konnte nicht umbenannt werden.');
		}
	}

	#[\Override]
	public function delete(string $path): void {
		$file = $this->resolve($path);
		if (file_exists($file) && !@unlink($file)) {
			throw new TargetException('Eine alte Datei konnte nicht gelöscht werden.');
		}
	}

	/** Legt den Unterordner bei Bedarf an und stellt sicher, dass alles im Zielordner bleibt. */
	private function resolve(string $path): string {
		$file = $this->root . '/' . TargetPath::check($path);
		$folder = dirname($file);
		if (!is_dir($folder) && !@mkdir($folder, 0755)) {
			throw new TargetException('Ein Unterordner konnte nicht angelegt werden.');
		}
		if (realpath($folder) !== $folder || is_link($file) || is_dir($file)) {
			throw new TargetException('Im Zielordner liegt eine Verknüpfung, die aus ihm herausführt.');
		}
		return $file;
	}
}
