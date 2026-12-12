<?php
/**
 * Bandeau de campagne au-dessus de l'en-tête, sur toutes les pages (Site > Bandeau). Hors du <main> : reste en place
 * pendant la navigation entre les pages. Lien par défaut : page Nous soutenir
 * Desktop : jauge des contributions de Nous soutenir (même objectif que son bandeau d'objectif, plugin rgive), mise à
 * jour par src/js/custom/campaign-bar.js ; masquée tant qu'aucun objectif n'est connu
 */
if (!$site->campaign_bar()->toBool()) return;
$support = $site->children()->template('support')->first();
$href = $site->campaign_link()->toUrl() ?? $support?->url();
$count = $support?->rgive_contributors()->toInt() ?? 0;
$goal = $support?->rgiveGoal($count, $support->rgive_goal()->toInt() ?: null);
$number = fn (int $value) => number_format($value, 0, ',', "\u{202F}");
?>
<a class="group relative z-2 block bg-corail text-encre lg:motion-safe:in-[.intro]:invisible" href="<?= $href ?>">
    <div class="wrapper-wide flex min-h-11 items-center gap-2.5 py-2 lg:justify-center lg:gap-3.5">
        <p class="text-small font-medium lg:text-base"><?= $site->campaign_text()->inline() ?></p>
        <?php if ($support): ?>
            <span class="flex shrink-0 items-center gap-3.5 max-lg:hidden" data-campaign-goal="<?= url('rgive/' . $support->id()) ?>" data-count="<?= $count ?>"<?= $goal ? '' : ' hidden' ?>>
                <span class="h-4 w-[1.5px] bg-encre/30"></span>
                <span class="h-1.5 w-30 bg-encre/20" role="meter" aria-valuemin="0" aria-valuemax="<?= $goal ?>" aria-valuenow="<?= $count ?>" aria-label="Contributions">
                    <span class="block h-full bg-encre" style="width: <?= $goal ? min(100, $count / $goal * 100) : 0 ?>%" data-goal-bar></span>
                </span>
                <span class="font-heading text-small font-medium"><span data-goal-count><?= $number($count) ?></span> / <span data-goal-target><?= $number($goal ?? 0) ?></span></span>
            </span>
        <?php endif ?>
        <span class="ml-auto flex shrink-0 items-center gap-2 font-heading font-bold [&>svg]:size-[1.125rem] lg:ml-0 lg:border-b-[1.5px] [&>svg]:transition-transform [&>svg]:duration-200 group-hover:[&>svg]:translate-x-1 group-focus-visible:[&>svg]:translate-x-1">
            <span class="max-lg:hidden"><?= $site->campaign_cta()->or('Je donne')->esc() ?></span>
            <?= svg('assets/icons/arrow-right.svg') ?>
        </span>
    </div>
</a>
