<?php

use Kirby\Cms\Page;

/**
 * Nous soutenir : l'accroche et l'image du haut de page servent de description et d'image de partage par défaut
 * (plugin seo)
 */
class SupportPage extends Page
{
    public function metaDefaults(): array
    {
        $defaults = [
            'metaDescription' => $this->headline()->excerpt(160),
        ];

        if ($image = $this->hero_image()->toFile()) {
            $defaults['ogImage'] = $image->filename();
        }

        return $defaults;
    }
}
