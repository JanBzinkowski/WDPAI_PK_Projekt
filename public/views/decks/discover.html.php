<?php

declare(strict_types=1);

/** @var array<string, mixed> $result */
/** @var string $searchQuery */
/** @var string $sort */
$items = $result['items'] ?? [];
$currentPage = (int) ($result['page'] ?? 1);
$totalPages = (int) ($result['total_pages'] ?? 1);
$totalCount = (int) ($result['total'] ?? 0);
$isLoggedIn = isset($_SESSION['user_id']);
?>
<section class="ms-mobile-page" aria-labelledby="discover-heading">
    <header class="ms-page-header">
        <div>
            <p class="ms-eyebrow"><?= e(t('discover.eyebrow')) ?></p>
            <h1 id="discover-heading" class="ms-page-title"><?= e(t('discover.title')) ?></h1>
        </div>
        <span class="ms-pill ms-pill-mint" id="discover-total-badge">
            <?= e(t('discover.results_count', ['count' => $totalCount])) ?>
        </span>
    </header>

    <form id="discover-search-form" action="/discover" method="GET" class="ms-card ms-discover-controls">
        <div class="form-group">
            <label for="discover-search-input" class="form-label"><?= e(t('discover.search_label')) ?></label>
            <input
                type="search"
                id="discover-search-input"
                name="q"
                class="form-input ms-input"
                value="<?= e($searchQuery) ?>"
                placeholder="<?= e(t('discover.search_placeholder')) ?>"
                autocomplete="off"
            >
        </div>

        <div class="ms-discover-filter-row">
            <label for="discover-sort-select" class="form-label"><?= e(t('discover.sort_label')) ?></label>
            <select id="discover-sort-select" name="sort" class="ms-timezone-select">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('discover.sort_newest')) ?></option>
                <option value="cards_desc" <?= $sort === 'cards_desc' ? 'selected' : '' ?>><?= e(t('discover.sort_cards_desc')) ?></option>
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>><?= e(t('discover.sort_title_asc')) ?></option>
            </select>
        </div>
    </form>

    <div id="discover-loading" class="ms-loading-pill" hidden role="status" aria-live="polite">
        <span class="ms-spinner" aria-hidden="true"></span>
        <span><?= e(t('discover.searching')) ?></span>
    </div>

    <div id="discover-error" class="alert alert-danger" hidden role="alert"></div>

    <div id="discover-results-list" class="ms-discover-list" data-authenticated="<?= $isLoggedIn ? '1' : '0' ?>">
        <?php if (empty($items)): ?>
            <article class="ms-card">
                <p class="ms-card-subtitle"><?= e(t('discover.empty_results')) ?></p>
            </article>
        <?php else: ?>
            <?php foreach ($items as $entry): ?>
                <?php /** @var \App\Model\Deck $deck */ $deck = $entry['deck']; ?>
                <article class="ms-card ms-discover-card">
                    <div class="ms-discover-card-top">
                        <div>
                            <h2 class="ms-card-title">
                                <a href="/decks/<?= e((string) $deck->getId()) ?>" class="ms-deck-title-link">
                                    <?= e($deck->getTitle()) ?>
                                </a>
                            </h2>
                            <p class="ms-card-subtitle">
                                <?= e(t('discover.by_author', ['author' => $entry['author_username']])) ?>
                                • <?= e(t('discover.cards_count', ['count' => $entry['flashcard_count']])) ?>
                            </p>
                        </div>
                        <span class="ms-pill ms-pill-mint"><?= e(t('discover.public_badge')) ?></span>
                    </div>

                    <?php if ($deck->getDescription() !== null): ?>
                        <p class="ms-card-subtitle"><?= e($deck->getDescription()) ?></p>
                    <?php endif; ?>

                    <div class="ms-discover-card-actions">
                        <a href="/decks/<?= e((string) $deck->getId()) ?>" class="ms-btn-ghost ms-link-btn">
                            <?= e(t('discover.preview_btn')) ?>
                        </a>
                        <?php if ($isLoggedIn): ?>
                            <form action="/decks/<?= e((string) $deck->getId()) ?>/study/start" method="POST">
                                <?= \App\Core\CsrfToken::field() ?>
                                <button type="submit" class="btn btn-primary ms-btn-inline">
                                    <?= e(t('discover.start_study_btn')) ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="ms-pagination" aria-label="Paginacja publicznych zestawów" id="discover-pagination">
            <?php if ($currentPage > 1): ?>
                <a class="ms-btn-ghost ms-link-btn" href="/discover?q=<?= urlencode($searchQuery) ?>&amp;sort=<?= urlencode($sort) ?>&amp;page=<?= e((string) ($currentPage - 1)) ?>">
                    ← <?= e(t('discover.prev_page')) ?>
                </a>
            <?php endif; ?>
            <span class="ms-card-subtitle">
                <?= e(t('discover.page_of', ['page' => $currentPage, 'total' => $totalPages])) ?>
            </span>
            <?php if ($currentPage < $totalPages): ?>
                <a class="ms-btn-ghost ms-link-btn" href="/discover?q=<?= urlencode($searchQuery) ?>&amp;sort=<?= urlencode($sort) ?>&amp;page=<?= e((string) ($currentPage + 1)) ?>">
                    <?= e(t('discover.next_page')) ?> →
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<script src="/js/discover.js" type="module"></script>
