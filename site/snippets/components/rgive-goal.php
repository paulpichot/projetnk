<?php
/**
 * Bandeau d'objectif collé au-dessus du formulaire de don RGive, dans son style : jours restants, prochain objectif et
 * barre de progression. Même largeur et même padding latéral que la carte du formulaire (370px, 24px) ; recouvre son
 * haut (marge et padding haut, 48px) pour n'en faire qu'une, avec les mêmes coins arrondis (32px).
 * Chiffres de la campagne RGive (route /rgive/<page>, src/js/custom/rgive-goal.js), sinon ceux du Panel (onglet
 * « Don et accroche ») ; plusieurs paliers possibles (champ Paliers) : l'objectif affiché est le premier pas encore
 * atteint ; masqué tant qu'aucun objectif n'est connu
 * @var \Kirby\Cms\Page $page
 * @var \Closure $field Champ de la page, sinon de Nous soutenir (support.php)
 */
$count = $field('rgive_contributors')->toInt();
// Premier palier pas encore atteint (plugin rgive)
$goal = $page->rgiveGoal($count, $field('rgive_goal')->toInt() ?: null);
$deadline = $field('rgive_deadline')->toTimestamp();
// Textes du Panel, sinon ceux d'origine ; {jours} = nombre de jours restants (rgive-goal.js), espace insécable avant ! ? : ;
$title = $field('rgive_goal_title')->or('Il nous reste {jours} jours pour atteindre notre objectif !')->esc();
$title = preg_replace('/ ([!?:;])/u', "\u{00A0}$1", $title);
// Sans {jours}, compteur gardé caché : rgive-goal.js le remplit dans tous les cas
$title = str_contains($title, '{jours}') ? str_replace('{jours}', '<span data-goal-days>…</span>', $title) : $title . '<span data-goal-days hidden></span>';
$text = $field('rgive_goal_text')->or('Chaque don compte. Même un petit montant peut aider.')->esc();
?>
<div class="relative mx-auto -mb-12 w-[23.125rem] max-w-full rounded-t-[2rem] bg-blanc px-6 pt-8 pb-14 text-encre" data-rgive-goal="<?= url('rgive/' . $page->id()) ?>" data-deadline="<?= $deadline ? $deadline * 1000 : '' ?>"<?= $goal ? '' : ' hidden' ?>>
    <p class="text-h3 text-balance"><?= $title ?></p>
    <?php if ($text !== ''): ?>
        <p class="mt-2 text-base"><?= $text ?></p>
    <?php endif ?>
    <p class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2 text-base">
        <span class="eyebrow bg-encre px-2 py-1 text-blanc">★ Prochain objectif</span>
        <span><span data-goal-target><?= $goal ?></span> contributions&nbsp;!</span>
    </p>
    <div class="mt-3 h-2 bg-sable" role="meter" aria-valuemin="0" aria-valuemax="<?= $goal ?>" aria-valuenow="<?= $count ?>" aria-label="Contributions">
        <div class="h-full bg-corail" style="width: <?= $goal ? min(100, $count / $goal * 100) : 0 ?>%" data-goal-bar></div>
    </div>
    <p class="mt-2 text-right text-small"><span data-goal-count><?= $count ?></span> / <span data-goal-target><?= $goal ?></span> contributions</p>
</div>
