<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $items */
/** @var array{all: int, mine: int, saved: int} $counts */
/** @var string $searchQuery */
/** @var string $activeFilter */

$counts = $counts ?? ['all' => count($items), 'mine' => count($items), 'saved' => 0];
$activeTotal = count($items);
$deckPalette = [
    ['bg' => 'ms-deck-tile-indigo', 'icon' => '/images/figma/decks/icon-deck-globe.svg'],
    ['bg' => 'ms-deck-tile-purple', 'icon' => '/images/figma/decks/icon-deck-code.svg'],
    ['bg' => 'ms-deck-tile-mint', 'icon' => '/images/figma/decks/icon-deck-history.svg'],
    ['bg' => 'ms-deck-tile-lavender', 'icon' => '/images/figma/decks/icon-deck-algo.svg'],
];
$totalDueSum = array_sum(array_map(static fn (array $e): int => (int) ($e['due_today'] ?? 0), $items));
?>
<section class="ms-mobile-page ms-my-decks-screen" aria-labelledby="decks-page-title">
    <header class="ms-my-decks-header">
        <div class="ms-my-decks-title-col">
            <h1 id="decks-page-title" class="ms-profile-h1"><?= e(t('decks.my_decks_title')) ?></h1>
            <p class="ms-active-decks-sub">
                <span class="ms-dot ms-dot-green" aria-hidden="true"></span>
                <span><?= e(t('decks.active_decks_count', ['count' => $activeTotal])) ?></span>
            </p>
        </div>

        <button type="button" class="ms-new-deck-btn" id="toggle-new-deck-btn" aria-expanded="false" aria-controls="new-deck-panel">
            <img src="/images/figma/decks/icon-plus-circle.svg" alt="" width="17" height="17">
            <span><?= e(t('decks.new_deck')) ?></span>
        </button>
    </header>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div id="decks-feedback" class="alert" hidden role="status" aria-live="polite"></div>

    <section id="new-deck-panel" class="ms-card" hidden aria-labelledby="create-deck-heading">
        <h2 id="create-deck-heading" class="ms-card-title"><?= e(t('decks.create_heading')) ?></h2>
        <form id="create-deck-form" action="/decks" method="POST" novalidate>
            <?= \App\Core\CsrfToken::field() ?>

            <div class="form-group">
                <label for="new-deck-title" class="form-label"><?= e(t('decks.title_label')) ?></label>
                <input
                    type="text"
                    id="new-deck-title"
                    name="title"
                    class="form-input ms-input"
                    minlength="2"
                    maxlength="200"
                    placeholder="<?= e(t('decks.title_placeholder')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="new-deck-description" class="form-label"><?= e(t('decks.description_label')) ?></label>
                <input
                    type="text"
                    id="new-deck-description"
                    name="description"
                    class="form-input ms-input"
                    maxlength="1000"
                    placeholder="<?= e(t('decks.description_placeholder')) ?>"
                >
            </div>

            <div class="form-group">
                <label for="new-deck-visibility" class="form-label"><?= e(t('decks.visibility_label')) ?></label>
                <select id="new-deck-visibility" name="visibility" class="form-input ms-input">
                    <option value="PRIVATE"><?= e(t('decks.badge_private')) ?></option>
                    <option value="PUBLIC"><?= e(t('decks.badge_public')) ?></option>
                </select>
            </div>

            <div class="ms-daily-goal-form-row">
                <button type="submit" class="btn btn-primary ms-btn-inline"><?= e(t('decks.create_submit')) ?></button>
                <button type="button" class="ms-btn-ghost" id="cancel-new-deck-btn"><?= e(t('settings.cancel')) ?></button>
            </div>
        </form>
    </section>

    <form action="/decks" method="GET" class="ms-search-bar-box" role="search">
        <input type="hidden" name="filter" value="<?= e($activeFilter) ?>">
        <label for="my-decks-search" class="ms-sr-only"><?= e(t('decks.search_placeholder')) ?></label>
        <img src="/images/figma/decks/icon-search.svg" alt="" width="15" height="15" class="ms-search-icon-left">
        <input
            type="search"
            id="my-decks-search"
            name="q"
            value="<?= e($searchQuery) ?>"
            placeholder="<?= e(t('decks.search_placeholder')) ?>"
            class="ms-search-input-clean"
            autocomplete="off"
        >
        <button type="submit" class="ms-search-filter-btn" aria-label="<?= e(t('decks.filter_submit_aria')) ?>">
            <img src="/images/figma/decks/icon-sliders.svg" alt="" width="14" height="14">
        </button>
    </form>

    <nav class="ms-filter-chips" aria-label="<?= e(t('decks.filters_aria')) ?>">
        <a href="/decks?filter=all" class="ms-filter-chip<?= $activeFilter === 'all' ? ' is-active' : '' ?>">
            <span><?= e(t('decks.filter_all')) ?></span>
            <span class="ms-chip-count"><?= e((string) $counts['all']) ?></span>
        </a>
        <a href="/decks?filter=mine" class="ms-filter-chip<?= $activeFilter === 'mine' ? ' is-active' : '' ?>">
            <span><?= e(t('decks.filter_mine')) ?></span>
            <span class="ms-chip-count"><?= e((string) $counts['mine']) ?></span>
        </a>
        <a href="/decks?filter=saved" class="ms-filter-chip<?= $activeFilter === 'saved' ? ' is-active' : '' ?>">
            <span><?= e(t('decks.filter_saved')) ?></span>
            <span class="ms-chip-count"><?= e((string) $counts['saved']) ?></span>
        </a>
        <a href="/discover" class="ms-filter-chip">
            <img src="/images/figma/decks/icon-folder.svg" alt="" width="13" height="11">
            <span><?= e(t('nav.discover')) ?></span>
        </a>
    </nav>

    <?php if (empty($items)): ?>
        <article class="ms-card ms-empty-decks-card" id="decks-empty-state">
            <div class="ms-icon-badge ms-icon-badge-indigo">
                <img src="/images/figma/decks/icon-deck-globe.svg" alt="" width="22" height="22">
            </div>
            <h2 class="ms-card-title"><?= e(t('decks.empty_heading')) ?></h2>
            <p class="ms-card-subtitle"><?= e(t('decks.empty_state')) ?></p>
            <div class="ms-empty-actions">
                <button type="button" class="btn btn-primary ms-btn-inline" data-open-new-deck>
                    <?= e(t('decks.new_deck')) ?>
                </button>
                <a href="/discover" class="ms-btn-ghost ms-link-btn"><?= e(t('discover.title')) ?></a>
            </div>
        </article>
    <?php else: ?>
        <div class="ms-decks-cards-stack" id="my-decks-list">
            <?php foreach ($items as $index => $entry): ?>
                <?php
                /** @var \App\Model\Deck $deck */
                $deck = $entry['deck'];
                $palette = $deckPalette[$index % count($deckPalette)];
                $totalCards = (int) ($entry['total_cards'] ?? $deck->getFlashcardCount());
                $dueToday = (int) ($entry['due_today'] ?? 0);
                $masteryPercent = (int) ($entry['mastery_percent'] ?? 0);
                $isOwner = !empty($entry['is_owner']);
                $isMastered = ($totalCards > 0 && $dueToday === 0);
                $descSnippet = $deck->getDescription() !== null && $deck->getDescription() !== ''
                    ? mb_strimwidth($deck->getDescription(), 0, 42, '…')
                    : t('decks.default_topic');
                ?>
                <article class="ms-deck-card" data-deck-title="<?= e(mb_strtolower($deck->getTitle() . ' ' . ($deck->getDescription() ?? ''))) ?>">
                    <div class="ms-deck-card-top">
                        <a href="/decks/<?= e((string) $deck->getId()) ?>" class="ms-deck-card-identity">
                            <div class="ms-deck-icon-tile <?= e($palette['bg']) ?>">
                                <img src="<?= e($palette['icon']) ?>" alt="" width="22" height="22">
                            </div>
                            <div class="ms-deck-meta-col">
                                <div class="ms-deck-title-row">
                                    <h2 class="ms-deck-card-title"><?= e($deck->getTitle()) ?></h2>
                                    <?php if ($deck->isPublic()): ?>
                                        <span class="ms-visibility-pill">
                                            <img src="/images/figma/decks/icon-badge-public.svg" alt="" width="10" height="10">
                                            <span><?= e(t('decks.badge_public')) ?></span>
                                        </span>
                                    <?php else: ?>
                                        <span class="ms-visibility-pill">
                                            <img src="/images/figma/decks/icon-badge-private.svg" alt="" width="8" height="10">
                                            <span><?= e(t('decks.badge_private')) ?></span>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="ms-deck-card-sub">
                                    <?= e(t('decks.cards_bullet_desc', ['count' => $totalCards, 'desc' => $descSnippet])) ?>
                                </p>
                            </div>
                        </a>

                        <?php if ($isOwner): ?>
                            <div class="ms-deck-menu-wrap">
                                <button
                                    type="button"
                                    class="ms-kebab-btn"
                                    data-deck-menu-toggle="deck-menu-<?= e((string) $deck->getId()) ?>"
                                    aria-label="<?= e(t('decks.options_aria')) ?>"
                                >
                                    <img src="/images/figma/decks/icon-kebab.svg" alt="" width="4" height="14">
                                </button>
                                <div id="deck-menu-<?= e((string) $deck->getId()) ?>" class="ms-deck-dropdown" hidden>
                                    <a href="/decks/<?= e((string) $deck->getId()) ?>" class="ms-dropdown-item">
                                        <?= e(t('decks.view_details')) ?>
                                    </a>
                                    <form action="/decks/<?= e((string) $deck->getId()) ?>/delete" method="POST">
                                        <?= \App\Core\CsrfToken::field() ?>
                                        <button type="submit" class="ms-dropdown-item ms-dropdown-danger">
                                            <?= e(t('decks.delete_deck')) ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="ms-deck-metrics-row">
                        <?php if ($isMastered): ?>
                            <span class="ms-due-badge ms-due-badge-mint">
                                <img src="/images/figma/decks/icon-check-double.svg" alt="" width="13" height="8">
                                <span><?= e(t('decks.due_zero_mastered')) ?></span>
                            </span>
                            <span class="ms-mastery-pct ms-mastery-green"><?= e((string) $masteryPercent) ?>%</span>
                        <?php elseif ($dueToday >= 10): ?>
                            <span class="ms-due-badge ms-due-badge-coral">
                                <img src="/images/figma/decks/icon-due-flame.svg" alt="" width="10" height="12">
                                <span><?= e(t('decks.due_today_count', ['count' => $dueToday])) ?></span>
                            </span>
                            <span class="ms-mastery-pct"><?= e((string) $masteryPercent) ?>%</span>
                        <?php else: ?>
                            <span class="ms-due-badge ms-due-badge-soft">
                                <img src="/images/figma/decks/icon-due-clock.svg" alt="" width="12" height="12">
                                <span><?= e(t('decks.due_today_count', ['count' => $dueToday])) ?></span>
                            </span>
                            <span class="ms-mastery-pct ms-mastery-purple"><?= e((string) $masteryPercent) ?>%</span>
                        <?php endif; ?>
                    </div>

                    <progress
                        class="ms-deck-progress<?= $isMastered ? ' is-mint' : '' ?>"
                        value="<?= e((string) $masteryPercent) ?>"
                        max="100"
                        aria-label="<?= e(t('decks.mastery_aria', ['percent' => $masteryPercent])) ?>"
                    ><?= e((string) $masteryPercent) ?>%</progress>

                    <div class="ms-deck-card-footer">
                        <?php if ($isMastered): ?>
                            <span class="ms-session-note ms-session-note-green">
                                <img src="/images/figma/decks/icon-sparkles.svg" alt="" width="14" height="14">
                                <span><?= e(t('decks.great_job')) ?></span>
                            </span>
                            <a href="/decks/<?= e((string) $deck->getId()) ?>" class="ms-study-cta ms-study-cta-neutral">
                                <span><?= e(t('decks.browse_btn')) ?></span>
                                <img src="/images/figma/decks/icon-eye.svg" alt="" width="15" height="10">
                            </a>
                        <?php else: ?>
                            <span class="ms-session-note">
                                <img src="/images/figma/decks/icon-check-circle.svg" alt="" width="13" height="13">
                                <span>
                                    <?= $entry['last_reviewed_at'] !== null
                                        ? e(t('decks.last_session_recent'))
                                        : e(t('decks.ready_to_start')) ?>
                                </span>
                            </span>
                            <a href="/decks/<?= e((string) $deck->getId()) ?>#study" class="ms-study-cta">
                                <span><?= e(t('decks.study_btn')) ?></span>
                                <img src="/images/figma/decks/icon-arrow-right.svg" alt="" width="11" height="11">
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <aside class="ms-leitner-active-banner" aria-label="<?= e(t('decks.leitner_banner_title')) ?>">
        <div class="ms-leitner-brain-circle">
            <img src="/images/figma/decks/icon-leitner-brain.svg" alt="" width="18" height="19">
        </div>
        <div>
            <h2 class="ms-card-title"><?= e(t('decks.leitner_banner_title')) ?></h2>
            <p class="ms-card-subtitle">
                <?= e(t('decks.leitner_banner_desc', ['count' => max(1, $totalDueSum)])) ?>
            </p>
        </div>
    </aside>
</section>

<script src="/js/decks-index.js" type="module"></script>
