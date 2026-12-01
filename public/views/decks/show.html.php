<?php

declare(strict_types=1);

/** @var \App\Model\Deck $deck */
/** @var bool $canManage */
/** @var list<array<string, mixed>> $flashcardItems */
?>
<section class="ms-mobile-page" aria-labelledby="deck-detail-title">
    <header class="ms-page-header">
        <h1 id="deck-detail-title" class="ms-page-title"><?= e($deck->getTitle()) ?></h1>
    </header>

    <?php if ($deck->getDescription() !== null): ?>
        <article class="ms-card">
            <p class="ms-card-subtitle"><?= e($deck->getDescription()) ?></p>
        </article>
    <?php endif; ?>
</section>
