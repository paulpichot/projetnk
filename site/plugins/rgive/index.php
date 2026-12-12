<?php

use Kirby\Cms\App as Kirby;
use Kirby\Http\Remote;
use Kirby\Http\Response;

/**
 * RGive : campagne de don affichée en formulaire intégré (format Embed) sur Nous soutenir et ses copies privées.
 * Lien saisi sur la page, sinon celui de Nous soutenir (copies privées), sinon celui du bouton « Faire un don » du menu
 * s'il mène à la plateforme RGive (Site > Identité)
 *
 * Bandeau d'objectif au-dessus du formulaire (snippet components/rgive-goal) : route /rgive/<page> qui renvoie en JSON
 * le nombre de contributeurs (API publique de RGive), l'objectif et la date de fin (lus sur la page de la campagne, que
 * l'API ne fournit pas). Appel côté serveur : l'API refuse les autres domaines et la page Nous soutenir est en cache
 * statique. Résultat gardé 5 minutes en cache ; valeur absente = null (le bandeau garde alors celle du Panel)
 */
Kirby::plugin('projetnk/rgive', [
    'options' => [
        'cache' => true,
    ],
    'pageMethods' => [
        'rgiveCampaign' => function (): ?string {
            if (!in_array($this->intendedTemplate()->name(), ['support', 'support-private'])) {
                return null;
            }

            $site = $this->site();
            $source = $site->children()->template('support')->first();
            if ($link = $this->rgive_campaign()->or($source?->rgive_campaign())->toUrl()) {
                return $link;
            }

            $platform = $site->rgive_url()->toUrl();
            $cta = $site->menucta()->toStructure()->first()?->link()->toUrl();

            return $platform && $cta && str_starts_with($cta, rtrim($platform, '/') . '/') ? $cta : null;
        },
        // Objectif affiché : premier palier pas encore atteint parmi les paliers du Panel (champ rgive_tiers, sinon
        // ceux de Nous soutenir) et l'objectif de la campagne RGive ($goal) ; tous atteints = le
        // plus haut (barre pleine) ; aucun = null
        'rgiveGoal' => function (?int $count, ?int $goal = null): ?int {
            $source = $this->site()->children()->template('support')->first();
            $tiers = $this->content()->get('rgive_tiers')->or($source?->content()->get('rgive_tiers'))->split();
            $tiers = array_map(fn ($tier) => (int) preg_replace('/\D/', '', $tier), [...$tiers, (string) $goal]);
            $tiers = array_values(array_unique(array_filter($tiers, fn ($tier) => $tier > 0)));
            sort($tiers);

            foreach ($tiers as $tier) {
                if ($tier > (int) $count) {
                    return $tier;
                }
            }

            return $tiers ? end($tiers) : null;
        },
    ],
    'routes' => [
        [
            'pattern' => 'rgive/(:all)',
            'action' => function (string $id) {
                $page = page($id);
                $campaign = $page?->rgiveCampaign();
                if (!$campaign) {
                    return false;
                }

                $data = kirby()->cache('projetnk.rgive')->getOrSet(md5($campaign), function () use ($campaign) {
                    // Navigateur annoncé : le CDN de RGive refuse les requêtes sans User-Agent (erreur 403)
                    $options = ['timeout' => 5, 'agent' => 'Mozilla/5.0 (compatible; ProjetNK)'];
                    $html = (string) Remote::get($campaign, $options)->content();
                    $match = fn (string $pattern) => preg_match($pattern, $html, $found) ? $found[1] : null;

                    $uuid = $match('/"campaignUuid":\s*"([0-9a-f-]{36})"/');
                    $goal = $match('/live-counter-contributors-goal[^>]*>\s*([^<]+?)\s*</');
                    $deadline = $match('/data-countdown-deadline="(\d+)"/');
                    $counter = $uuid ? Remote::get(parse_url($campaign, PHP_URL_SCHEME) . '://' . parse_url($campaign, PHP_URL_HOST) . "/api/campaign-widgets-data/$uuid/", $options)->json()['live_counter'] ?? null : null;

                    return [
                        'contributors' => $counter['total_contributors'] ?? null,
                        'goal' => (int) preg_replace('/\D/', '', (string) $goal) ?: null,
                        'deadline' => $deadline ? (int) $deadline * 1000 : null,
                    ];
                }, 5);

                // Paliers : objectif = premier palier pas encore atteint (compteur de RGive, sinon celui du Panel)
                $source = $page->site()->children()->template('support')->first();
                $panel = fn (string $key) => $page->content()->get($key)->or($source?->content()->get($key))->toInt() ?: null;
                $data['goal'] = $page->rgiveGoal($data['contributors'] ?? $panel('rgive_contributors'), $data['goal'] ?? $panel('rgive_goal'));

                return Response::json($data);
            },
        ],
    ],
]);
