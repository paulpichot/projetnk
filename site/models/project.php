<?php

use Kirby\Cms\Page;

/**
 * Projet : description et image de partage par défaut (plugin seo), tirées du chapô et de l'image principale
 * (ou du visuel de la carte) tant que les champs de l'onglet SEO sont vides ; un projet « à venir » n'a pas
 * encore de contenu et reste hors des moteurs de recherche et du sitemap
 */
class ProjectPage extends Page
{
    public function metaDefaults(): array
    {
        $defaults = [
            'metaDescription' => $this->lead()->or($this->headline())->excerpt(160),
            'ogType' => 'article',
        ];

        if ($image = $this->cover()->toFile() ?? $this->thumbnail()->toFile()) {
            $defaults['ogImage'] = $image->filename();
        }

        if ($this->published()->isNotEmpty()) {
            $defaults['publishedTime'] = date('c', $this->published()->toDate());
        }

        if ($this->upcoming()->toBool()) {
            $defaults['robotsIndex'] = 'false';
        }

        return $defaults;
    }
}
