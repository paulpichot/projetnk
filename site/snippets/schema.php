<?php
/**
 * Données structurées (schema.org) : le site sur l'accueil ou la page ailleurs, l'association sur toutes les pages, et l'article sur les pages projet
 * publiées ; les propriétés vides ne sont pas écrites
 */
$seo = $page->seo();
$publisher = ['@type' => 'NGO', 'name' => $site->title()->value(), 'url' => $site->url()];

$schemas = [
    [
        '@type' => $page->isHomePage() ? 'WebSite' : 'WebPage',
        'url' => $page->url(),
        'copyrightYear' => date('Y'),
        'description' => $seo->description(),
        'name' => $seo->get('metaTitle')->or($page->title())->value(),
        'headline' => $seo->title(),
    ],
    [
        ...$publisher,
        'description' => $site->description()->value(),
        'email' => 'contact@projetnk.org',
        'logo' => url('assets/favicon/apple-touch-icon.png'),
        'sameAs' => $site->menusocials()->toStructure()
            ->map(fn ($item) => $item->link()->value())
            ->filter(fn ($link) => str_starts_with($link, 'http'))
            ->values(),
    ],
];

if ($page->intendedTemplate()->name() === 'project' && !$page->upcoming()->toBool()) {
    $image = $page->cover()->toFile() ?? $page->thumbnail()->toFile();
    $schemas[] = [
        '@type' => 'Article',
        'headline' => $page->headline()->or($page->title())->value(),
        'description' => $page->lead()->excerpt(300)->value(),
        'url' => $page->url(),
        'dateModified' => date('c', $page->modified()),
        'publisher' => $publisher,
        'datePublished' => $page->published()->isNotEmpty() ? date('c', $page->published()->toDate()) : null,
        'author' => $page->author()->isNotEmpty() ? ['@type' => 'Person', 'name' => $page->author()->value()] : null,
        'image' => $image?->resize(1200)->url(),
    ];
}
?>
<?php foreach ($schemas as $schema): ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', ...array_filter($schema, fn ($value) => $value !== null && $value !== '')], JSON_UNESCAPED_UNICODE) ?></script>
<?php endforeach ?>
