<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $items */
?>
<section class="ms-mobile-page" aria-labelledby="decks-page-title">
    <header class="ms-page-header">
        <h1 id="decks-page-title" class="ms-page-title"><?= e(t('decks.my_decks_title')) ?></h1>
    </header>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <article class="ms-card">
            <p class="ms-card-subtitle"><?= e(t('decks.empty_state')) ?></p>
        </article>
    <?php else: ?>
        <?php foreach ($items as $entry): ?>
            <?php /** @var \App\Model\Deck $deck */ $deck = $entry['deck']; ?>
            <article class="ms-card">
                <h2 class="ms-card-title">
                    <a href="/decks/<?= e((string) $deck->getId()) ?>"><?= e($deck->getTitle()) ?></a>
                </h2>
                <?php if ($deck->getDescription() !== null): ?>
                    <p class="ms-card-subtitle"><?= e($deck->getDescription()) ?></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
