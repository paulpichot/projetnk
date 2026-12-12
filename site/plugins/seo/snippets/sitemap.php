<?= '<?xml version="1.0" encoding="UTF-8"?>' . "\n" ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($pages as $page): ?>
  <url>
    <loc><?= esc($page->url(), 'xml') ?></loc>
    <lastmod><?= date('c', $page->modified()) ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority><?= $page->isHomePage() ? '1.0' : number_format(max(1 - 0.2 * $page->depth(), 0.2), 1) ?></priority>
  </url>
<?php endforeach ?>
</urlset>
