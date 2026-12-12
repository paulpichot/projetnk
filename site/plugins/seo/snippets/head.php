<?php
/**
 * Balises title, meta et Open Graph de la page ; les balises sans valeur ne sont pas écrites
 */
use Kirby\Cms\Html;

$seo = $page->seo();
$image = $seo->image();

$metas = [
    ['name' => 'description', 'content' => $seo->description()],
    ['property' => 'og:title', 'content' => $seo->ogTitle()],
    ['property' => 'og:description', 'content' => $seo->ogDescription()],
    ['property' => 'og:url', 'content' => $page->url()],
    ['property' => 'og:site_name', 'content' => $seo->get('ogSiteName')->or($site->title())->value()],
    ['property' => 'og:image', 'content' => $image?->url()],
    ['property' => 'og:image:width', 'content' => $image?->width()],
    ['property' => 'og:image:height', 'content' => $image?->height()],
    ['property' => 'og:image:alt', 'content' => $image ? $seo->imageAlt() : null],
    ['property' => 'og:type', 'content' => $seo->get('ogType')->or('website')->value()],
    ['property' => 'og:locale', 'content' => 'fr_FR'],
    ['property' => 'article:published_time', 'content' => $seo->get('publishedTime')->value()],
    ['name' => 'twitter:card', 'content' => $seo->get('twitterCardType')->or('summary')->value()],
    ['name' => 'twitter:title', 'content' => $seo->ogTitle()],
    ['name' => 'twitter:description', 'content' => $seo->ogDescription()],
    ['name' => 'twitter:image', 'content' => $image?->url()],
    ['name' => 'twitter:image:alt', 'content' => $image ? $seo->imageAlt() : null],
    ['name' => 'twitter:creator', 'content' => $seo->get('twitterAuthor')->isNotEmpty() ? '@' . $seo->get('twitterAuthor') : null],
    ['name' => 'robots', 'content' => $seo->robots()],
];
?>
<?= Html::tag('title', $seo->title()) ?>

<?= Html::tag('link', null, ['rel' => 'canonical', 'href' => $page->url()]) ?>

<?php foreach ($metas as $meta): ?>
<?php if ((string)$meta['content'] !== ''): ?>
<?= Html::tag('meta', null, $meta) ?>

<?php endif ?>
<?php endforeach ?>
