<?php

declare(strict_types=1);

namespace OCA\EasyWebseiteGenerator\Tests\unit;

use OCA\EasyWebseiteGenerator\Generator\RichText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase {
	/** @return array<string, array{string, string}> */
	public static function texts(): array {
		return [
			'Formate' => ['<h3>Übung</h3><p><strong>fett</strong> <em>kursiv</em> <u>unten</u><br>neu</p>', "<h3>Übung</h3>\n<p><strong>fett</strong> <em>kursiv</em> <u>unten</u><br>neu</p>"],
			'Listen aus dem Editor' => ['<ul><li><p>eins</p></li><li><p>zwei</p><ol><li><p>innen</p></li></ol></li></ul>', '<ul><li>eins</li><li>zwei<ol><li>innen</li></ol></li></ul>'],
			'eingefügt aus Word' => ['<h1 style="color:red">A</h1><p class="Mso" onclick="x()"><span lang="de"><b>B</b></span> C</p><h6>D</h6>', "<h3>A</h3>\n<p><strong>B</strong> C</p>\n<h4>D</h4>"],
			'erlaubte Links' => ['<p><a href="https://example.org/?a=1&amp;b=2" target="_blank" onclick="x()">x</a><a href="a@example.org">y</a></p>', '<p><a href="https://example.org/?a=1&amp;b=2">x</a><a href="mailto:a@example.org">y</a></p>'],
			'verbotene Links' => ['<p><a href="javascript:alert(1)">a</a><a href=" java&#10;script:x">b</a><a href="data:text/html,x">c</a><a href="http://example.org">d</a></p>', '<p>abcd</p>'],
			'Skripte' => ['<p>a<script>alert(1)</script><style>p{}</style><img src=x onerror=alert(1)><svg onload=x()><b>c</b></svg></p>', '<p>a</p>'],
			'Text bleibt Text' => ['<p>&lt;script&gt;alert(1)&lt;/script&gt; "&amp;lt;"</p>', '<p>&lt;script&gt;alert(1)&lt;/script&gt; &quot;&amp;lt;&quot;</p>'],
			'kaputtes HTML' => ['<p>a <strong>b', '<p>a <strong>b</strong></p>'],
			'leere Absätze' => ["<p></p><p> <br></p><p>\u{A0}</p><ul><li><p></p></li></ul>", ''],
			'Markdown von früher' => ["1. eins\n2. <b>zwei</b>", '<ol><li>eins</li><li>&lt;b&gt;zwei&lt;/b&gt;</li></ol>'],
		];
	}

	#[DataProvider('texts')]
	public function testNurErlaubtesBleibt(string $text, string $expected): void {
		self::assertSame($expected, RichText::clean($text));
		self::assertSame($expected, RichText::clean($expected));
	}

	public function testKlassenFuerDieWebseite(): void {
		self::assertSame("<p class=\"leise\">a</p>\n<ul class=\"liste\"><li>b</li></ul>", RichText::toHtml('<p>a</p><ul><li><p>b</p></li></ul>', 'leise'));
	}

	public function testTiefeVerschachtelungIstBegrenzt(): void {
		self::assertStringNotContainsString('x', RichText::clean(str_repeat('<ul><li>', 200) . 'x'));
		self::assertStringNotContainsString('x', RichText::clean('<p>' . str_repeat('<b>', 200) . 'x'));
	}
}
