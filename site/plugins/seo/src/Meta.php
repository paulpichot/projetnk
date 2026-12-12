<?php

namespace Seo;

use Kirby\Cms\FileVersion;
use Kirby\Cms\Page;
use Kirby\Content\Field;

/**
 * Métadonnées d'une page : valeur de la page, sinon du modèle (metaDefaults), sinon du site ;
 * « default » (choix « Par défaut » des interrupteurs robots) vaut non renseigné
 */
class Meta
{
    // Directives robots réglables dans le panel
    public const ROBOTS = ['index', 'follow', 'archive', 'imageindex', 'snippet'];

    protected array $defaults;

    public function __construct(protected Page $page)
    {
        $this->defaults = method_exists($page, 'metaDefaults') ? $page->metaDefaults() : [];

        if (in_array($page->intendedTemplate()->name(), option('projetnk.seo.noindexTemplates', []))) {
            $this->defaults += ['robotsIndex' => 'false'];
        }
    }

    public function get(string $key): Field
    {
        $field = $this->page->content()->get($key);

        if ($this->isFilled($field) === false) {
            $field = array_key_exists($key, $this->defaults)
                ? new Field($this->page, $key, $this->defaults[$key])
                : $this->page->site()->content()->get($key);
        }

        return $this->isFilled($field) ? $field : new Field($this->page, $key, '');
    }

    public function title(): string
    {
        return $this->applyTemplate('metaTemplate', 'useTitleTemplate');
    }

    public function ogTitle(): string
    {
        return $this->applyTemplate('ogTemplate', 'useOgTemplate');
    }

    public function description(): string
    {
        return $this->get('metaDescription')->value();
    }

    public function ogDescription(): string
    {
        return $this->get('ogDescription')->or($this->description())->value();
    }

    // JPEG : le WebP du site n'est pas lu par tous les réseaux sociaux
    public function image(): FileVersion|null
    {
        return $this->get('ogImage')->toFile()?->thumb(['width' => 1200, 'height' => 630, 'crop' => true, 'format' => 'jpg']);
    }

    public function imageAlt(): string|null
    {
        return $this->get('ogImage')->toFile()?->alt()->value();
    }

    // Directives refusées (« noindex », « nofollow »…), vide si tout est autorisé
    public function robots(): string
    {
        $denied = array_filter(self::ROBOTS, fn ($type) => $this->allows($type) === false);

        return implode(',', array_map(fn ($type) => 'no' . $type, $denied));
    }

    public function isIndexable(): bool
    {
        return $this->allows('index');
    }

    protected function allows(string $type): bool
    {
        $field = $this->get('robots' . ucfirst($type));

        return option('debug') === false && ($field->isEmpty() || $field->toBool());
    }

    protected function applyTemplate(string $template, string $toggle): string
    {
        $title = $this->get('metaTitle')->or($this->page->title())->value();
        $useTemplate = $this->page->content()->get($toggle);

        if ($useTemplate->isNotEmpty() && $useTemplate->toBool() === false) {
            return $title;
        }

        $template = $this->get($template)->or('{{ title }}')->value();

        return $this->page->toString($template, ['title' => $title]);
    }

    protected function isFilled(Field $field): bool
    {
        return $field->isNotEmpty() && $field->value() !== 'default';
    }
}
