<?php

use Kirby\Cms\App;
use Kirby\Cms\Response;

load(['Seo\\Meta' => __DIR__ . '/src/Meta.php']);

/**
 * SEO : balises title, meta et Open Graph et sitemap.xml (robots.txt : fichier à la racine du site). Chaque valeur vient de l'onglet SEO de la page,
 * sinon des valeurs par défaut du modèle (metaDefaults), sinon de l'onglet SEO du site. Hors debug, le site est indexable
 */
App::plugin('projetnk/seo', [
    'options' => [
        // Gabarits exclus du sitemap
        'excludeTemplates' => ['error', 'soon'],
        // Gabarits non indexés par défaut (réglable page par page dans l'onglet SEO)
        'noindexTemplates' => ['support-private', 'confirmation', 'legal'],
    ],
    'blueprints' => [
        'seo/site' => __DIR__ . '/blueprints/site.yml',
        'seo/page' => __DIR__ . '/blueprints/page.yml',
    ],
    'snippets' => [
        'seo/head' => __DIR__ . '/snippets/head.php',
        'seo/sitemap' => __DIR__ . '/snippets/sitemap.php',
    ],
    'pageMethods' => [
        'seo' => function () {
            return new Seo\Meta($this);
        },
    ],
    'routes' => [
        [
            'pattern' => 'sitemap.xml',
            'action' => function () {
                $exclude = option('projetnk.seo.excludeTemplates');
                $pages = site()->index()->filter(
                    fn ($page) => $page->seo()->isIndexable() && !in_array($page->intendedTemplate()->name(), $exclude)
                );

                return new Response(snippet('seo/sitemap', ['pages' => $pages], true), 'text/xml');
            },
        ],
    ],
]);
