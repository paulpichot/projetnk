<?php snippet('head') ?>
<?php /* Styles : utilitaires soon-* et countdown-* de src/index.css (mobile, puis desktop d'après l'ancien countdown) */ ?>
<main class="soon-page" role="main">
    <div class="soon-column">
        <h1 class="soon-logo">
            <?php if ($logo = $site->logoblack()->toFile()): ?>
                <?= svg($logo) ?>
                <span class="sr-only"><?= $site->title()->esc() ?></span>
            <?php else: ?>
                <?= $site->title()->esc() ?>
            <?php endif ?>
        </h1>

        <div class="countdown" data-countdown="<?= date('c', $page->launch()->toDate()) ?>">
            <?php foreach (['days' => 'Jours', 'hours' => 'Heures', 'minutes' => 'Minutes', 'seconds' => 'Secondes'] as $unit => $label): ?>
                <p class="countdown-unit">
                    <span class="countdown-value" data-unit="<?= $unit ?>">00</span>
                    <span class="countdown-label"><?= $label ?></span>
                </p>
            <?php endforeach ?>
        </div>

        <p class="soon-text"><?= $page->text()->kti() ?></p>

        <div class="soon-form">
            <?php snippet('components/newsletter', ['mention' => false]) ?>
        </div>
    </div>

    <footer class="soon-footer">
        <p>© <?= date('Y') ?> <?= $site->title()->esc() ?></p>
        <ul class="list-dots">
            <?php foreach ($site->menumobile()->toStructure() as $item): ?>
                <li><?php snippet('header/nav-link', ['item' => $item]) ?></li>
            <?php endforeach ?>
            <?php if ($page->email()->isNotEmpty()): ?>
                <li><?= Html::email($page->email()->value()) ?></li>
            <?php endif ?>
        </ul>
    </footer>
</main>
<?php snippet('foot') ?>
