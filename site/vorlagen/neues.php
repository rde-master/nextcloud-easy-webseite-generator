<?php

declare(strict_types=1);

use OCA\EasyWebseiteGenerator\Generator\Html;

if ($posts === []) {
	return;
}
$used = array_merge(...array_map(static fn ($post): array => $post->networks, $posts));
$filters = array_intersect_key($networks, array_flip($used));
?>
    <section class="karte neues rein" id="neues">
      <div class="neues__kopf">
        <h2>Neues vom Verein</h2>
<?php if (count($filters) > 1) { ?>
        <div class="filter" role="group" aria-label="Beiträge filtern">
          <button type="button" data-filter="alle" aria-pressed="true">Alle</button>
<?php foreach ($filters as $network => $label) { ?>
          <button type="button" data-filter="<?= $network ?>" aria-pressed="false"><?= $label ?></button>
<?php } ?>
        </div>
<?php } ?>
      </div>
      <div class="wand" data-filter="alle">
<?php foreach ($posts as $index => $post) {
	$image = $assets->image($post->image, $index === 0 ? '(min-width: 1160px) 540px, 100vw' : '(min-width: 1160px) 270px, 50vw', ['loading' => 'lazy'], $post->videoId === '' ? $post->title : '');
	$badge = '<span class="beitrag__netz">' . $networks[$post->networks[0]] . '</span>';
	$common = ' data-netze="' . implode(' ', $post->networks) . '"';
	$start = $index < 8 ? ' data-start' : '';
	if ($post->videoId !== '') { ?>
      <button type="button" class="beitrag beitrag--video"<?= $common ?> data-video="<?= $e($post->videoId) ?>" aria-label="Video abspielen: <?= $e($post->title) ?>. Dabei werden Daten an YouTube übertragen."<?= $start ?>><?= $image ?><svg class="beitrag__play" viewBox="0 0 68 48" aria-hidden="true"><rect width="68" height="48" rx="12"/><path d="M27 14 47 24 27 34z" fill="#FFF"/></svg><?= $badge ?></button>
<?php } else { ?>
      <a class="beitrag<?= $index === 0 ? ' beitrag--gross' : '' ?>" href="<?= $e((string)Html::safeUrl($post->url)) ?>"<?= $common ?><?= $start ?>><?= $image ?><?= $badge ?></a>
<?php }
} ?>
      </div>
    </section>
