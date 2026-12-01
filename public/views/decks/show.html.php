<?php

declare(strict_types=1);

/** @var \App\Model\Deck $deck */
/** @var bool $canManage */
/** @var list<array{flashcard: \App\Model\Flashcard, box: int, is_due: bool, next_review_at: ?string}> $flashcardItems */
/** @var array{boxes: array<int, int>, due_today: int, mastered_percent: int, total_cards: int} $deckStats */
/** @var array{streak: int, coins: int, gems: int, level: int} $gamification */

$boxes = $deckStats['boxes'] ?? [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$totalCards = max(count($flashcardItems), (int) ($deckStats['total_cards'] ?? $deck->getFlashcardCount()));
$dueToday = (int) ($deckStats['due_today'] ?? 0);
$masteredPercent = (int) ($deckStats['mastered_percent'] ?? 0);
$gamification = $gamification ?? ['streak' => 0, 'coins' => 0, 'gems' => 0, 'level' => 1];

$stageDefinitions = [
    1 => ['label' => t('deck_detail.stage_1'), 'dotClass' => 'ms-stage-dot-1', 'barClass' => 'ms-stage-bar-1'],
    2 => ['label' => t('deck_detail.stage_2'), 'dotClass' => 'ms-stage-dot-2', 'barClass' => 'ms-stage-bar-2'],
    3 => ['label' => t('deck_detail.stage_3'), 'dotClass' => 'ms-stage-dot-3', 'barClass' => 'ms-stage-bar-3'],
    4 => ['label' => t('deck_detail.stage_4'), 'dotClass' => 'ms-stage-dot-4', 'barClass' => 'ms-stage-bar-4'],
    5 => ['label' => t('deck_detail.stage_5'), 'dotClass' => 'ms-stage-dot-5', 'barClass' => 'ms-stage-bar-5'],
];
?>
<section
    class="ms-mobile-page ms-deck-detail-screen"
    aria-labelledby="deck-detail-title"
    data-deck-id="<?= e((string) $deck->getId()) ?>"
    data-can-manage="<?= $canManage ? '1' : '0' ?>"
>
    <div class="ms-detail-subbar">
        <a href="/decks" class="ms-icon-btn" aria-label="<?= e(t('deck_detail.back_to_decks')) ?>">
            <img src="/images/figma/deck-detail/icon-arrow-back.svg" alt="" width="16" height="16">
        </a>
        <span class="ms-subbar-label"><?= e(t('deck_detail.preview_header')) ?></span>
    </div>

    <div class="ms-gamification-strip" aria-label="<?= e(t('profile.resources_aria')) ?>">
        <span class="ms-gami-pill">
            <span aria-hidden="true">🔥</span>
            <strong><?= e((string) $gamification['streak']) ?> <?= e(t('profile.days_unit')) ?></strong>
        </span>
        <span class="ms-gami-pill">
            <span aria-hidden="true">🪙</span>
            <strong><?= e((string) $gamification['coins']) ?></strong>
        </span>
        <span class="ms-gami-pill">
            <span aria-hidden="true">💎</span>
            <strong><?= e((string) $gamification['gems']) ?></strong>
        </span>
        <span class="ms-gami-pill ms-gami-lvl">
            <strong>Lvl <?= e((string) $gamification['level']) ?></strong>
        </span>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div id="deck-detail-feedback" class="alert" hidden role="status" aria-live="polite"></div>

    <header class="ms-deck-top-actions">
        <div class="ms-deck-top-left">
            <div class="ms-deck-purple-tile">
                <img src="/images/figma/deck-detail/icon-deck-terminal.svg" alt="" width="20" height="16">
            </div>
            <div>
                <p class="ms-deck-eyebrow"><?= e(t('deck_detail.eyebrow')) ?></p>
                <h1 id="deck-detail-title" class="ms-deck-h1"><?= e($deck->getTitle()) ?></h1>
            </div>
        </div>

        <div class="ms-deck-action-circles">
            <?php if ($canManage): ?>
                <button
                    type="button"
                    class="ms-icon-btn"
                    id="toggle-edit-deck-btn"
                    aria-label="<?= e(t('deck_detail.edit_deck_aria')) ?>"
                    aria-expanded="false"
                >
                    <img src="/images/figma/deck-detail/icon-edit-pencil.svg" alt="" width="15" height="15">
                </button>
            <?php endif; ?>
            <button
                type="button"
                class="ms-icon-btn"
                id="share-deck-btn"
                aria-label="<?= e(t('deck_detail.share_deck_aria')) ?>"
            >
                <img src="/images/figma/deck-detail/icon-share.svg" alt="" width="15" height="17">
            </button>
        </div>
    </header>

    <?php if ($canManage): ?>
        <section id="edit-deck-panel" class="ms-card" hidden aria-labelledby="edit-deck-heading">
            <h2 id="edit-deck-heading" class="ms-card-title"><?= e(t('deck_detail.edit_deck_heading')) ?></h2>
            <form action="/decks/<?= e((string) $deck->getId()) ?>/edit" method="POST" novalidate>
                <?= \App\Core\CsrfToken::field() ?>
                <div class="form-group">
                    <label for="edit-deck-title" class="form-label"><?= e(t('decks.title_label')) ?></label>
                    <input
                        type="text"
                        id="edit-deck-title"
                        name="title"
                        class="form-input ms-input"
                        value="<?= e($deck->getTitle()) ?>"
                        minlength="2"
                        maxlength="200"
                        required
                    >
                </div>
                <div class="form-group">
                    <label for="edit-deck-description" class="form-label"><?= e(t('decks.description_label')) ?></label>
                    <input
                        type="text"
                        id="edit-deck-description"
                        name="description"
                        class="form-input ms-input"
                        value="<?= e($deck->getDescription() ?? '') ?>"
                        maxlength="1000"
                    >
                </div>
                <div class="form-group">
                    <label for="edit-deck-visibility" class="form-label"><?= e(t('decks.visibility_label')) ?></label>
                    <select id="edit-deck-visibility" name="visibility" class="form-input ms-input">
                        <option value="PRIVATE" <?= !$deck->isPublic() ? 'selected' : '' ?>><?= e(t('decks.badge_private')) ?></option>
                        <option value="PUBLIC" <?= $deck->isPublic() ? 'selected' : '' ?>><?= e(t('decks.badge_public')) ?></option>
                    </select>
                </div>
                <div class="ms-daily-goal-form-row">
                    <button type="submit" class="btn btn-primary ms-btn-inline"><?= e(t('deck_detail.save_deck_btn')) ?></button>
                    <button type="button" class="ms-btn-ghost" id="cancel-edit-deck-btn"><?= e(t('settings.cancel')) ?></button>
                </div>
            </form>

            <form action="/decks/<?= e((string) $deck->getId()) ?>/delete" method="POST" class="ms-delete-deck-inline">
                <?= \App\Core\CsrfToken::field() ?>
                <button type="submit" class="ms-logout-btn">
                    <?= e(t('decks.delete_deck')) ?>
                </button>
            </form>
        </section>
    <?php endif; ?>

    <article class="ms-overview-card" aria-label="<?= e(t('deck_detail.overview_aria')) ?>">
        <div class="ms-overview-top">
            <p class="ms-overview-desc">
                <?= e($deck->getDescription() ?: t('decks.default_topic')) ?>
            </p>
            <span class="ms-pill ms-pill-mint">
                <?= e($deck->isPublic() ? t('decks.badge_public') : t('decks.badge_private')) ?>
            </span>
        </div>

        <div class="ms-bento-metrics-strip">
            <div class="ms-bento-metric ms-bento-total">
                <strong id="metric-total-cards"><?= e((string) $totalCards) ?></strong>
                <span><?= e(t('deck_detail.metric_all')) ?></span>
            </div>
            <div class="ms-bento-metric ms-bento-due">
                <strong id="metric-due-today"><?= e((string) $dueToday) ?></strong>
                <span><?= e(t('deck_detail.metric_due_today')) ?></span>
            </div>
            <div class="ms-bento-metric ms-bento-mastered">
                <strong><?= e((string) $masteredPercent) ?>%</strong>
                <span><?= e(t('deck_detail.metric_mastered')) ?></span>
            </div>
        </div>
    </article>

    <section class="ms-leitner-visualizer-card" aria-labelledby="leitner-system-heading">
        <div class="ms-leitner-head">
            <div class="ms-leitner-head-left">
                <img src="/images/figma/deck-detail/icon-hourglass.svg" alt="" width="14" height="17">
                <h2 id="leitner-system-heading" class="ms-card-title"><?= e(t('deck_detail.leitner_heading')) ?></h2>
            </div>
            <span class="ms-leitner-sub"><?= e(t('deck_detail.leitner_5_levels')) ?></span>
        </div>

        <div class="ms-stages-list">
            <?php foreach ($stageDefinitions as $boxNum => $stage): ?>
                <?php
                $boxCount = (int) ($boxes[$boxNum] ?? 0);
                $boxRatio = $totalCards > 0 ? (int) min(100, round(($boxCount / $totalCards) * 100)) : 0;
                ?>
                <div class="ms-stage-item">
                    <div class="ms-stage-row-top">
                        <span class="ms-stage-label-wrap">
                            <span class="ms-stage-dot <?= e($stage['dotClass']) ?>" aria-hidden="true"></span>
                            <span class="ms-stage-name"><?= e($stage['label']) ?></span>
                        </span>
                        <span class="ms-stage-count<?= $boxNum === 5 ? ' is-mastered' : '' ?>" id="stage-count-<?= e((string) $boxNum) ?>">
                            <?= e(t('discover.cards_count', ['count' => $boxCount])) ?>
                        </span>
                    </div>
                    <progress
                        class="ms-stage-progress <?= e($stage['barClass']) ?>"
                        value="<?= e((string) $boxRatio) ?>"
                        max="100"
                    ><?= e((string) $boxRatio) ?>%</progress>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="ms-primary-cta-stack" id="study">
        <form action="/decks/<?= e((string) $deck->getId()) ?>/study/start" method="POST">
            <?= \App\Core\CsrfToken::field() ?>
            <button type="submit" class="ms-cta-review-btn">
                <img src="/images/figma/deck-detail/icon-play.svg" alt="" width="11" height="14">
                <span><?= e(t('deck_detail.start_review_cta', ['count' => $dueToday])) ?></span>
            </button>
        </form>

        <a href="#flashcards-preview-section" class="ms-cta-browse-btn">
            <img src="/images/figma/deck-detail/icon-cards-stack.svg" alt="" width="17" height="16">
            <span><?= e(t('deck_detail.browse_cards_cta')) ?></span>
        </a>

        <?php if ($canManage): ?>
            <button type="button" class="ms-cta-browse-btn ms-cta-add-card-btn" id="toggle-add-card-btn" aria-expanded="false">
                <span>+ <?= e(t('deck_detail.add_card_btn')) ?></span>
            </button>
        <?php endif; ?>
    </div>

    <?php if ($canManage): ?>
        <section id="add-flashcard-panel" class="ms-card" hidden aria-labelledby="add-card-heading">
            <h2 id="add-card-heading" class="ms-card-title"><?= e(t('deck_detail.add_card_heading')) ?></h2>
            <form id="add-flashcard-form" action="/decks/<?= e((string) $deck->getId()) ?>/flashcards" method="POST" novalidate>
                <?= \App\Core\CsrfToken::field() ?>

                <div class="form-group">
                    <label for="new-card-hint" class="form-label"><?= e(t('deck_detail.card_hint_label')) ?></label>
                    <input
                        type="text"
                        id="new-card-hint"
                        name="hint"
                        class="form-input ms-input"
                        maxlength="200"
                        placeholder="<?= e(t('deck_detail.card_hint_placeholder')) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="new-card-front" class="form-label"><?= e(t('deck_detail.card_front_label')) ?></label>
                    <input
                        type="text"
                        id="new-card-front"
                        name="front"
                        class="form-input ms-input"
                        maxlength="500"
                        placeholder="<?= e(t('deck_detail.card_front_placeholder')) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="new-card-back" class="form-label"><?= e(t('deck_detail.card_back_label')) ?></label>
                    <textarea
                        id="new-card-back"
                        name="back"
                        rows="3"
                        class="form-input ms-input"
                        maxlength="1500"
                        placeholder="<?= e(t('deck_detail.card_back_placeholder')) ?>"
                        required
                    ></textarea>
                </div>

                <div class="ms-daily-goal-form-row">
                    <button type="submit" class="btn btn-primary ms-btn-inline" id="submit-new-card-btn">
                        <?= e(t('deck_detail.save_card_btn')) ?>
                    </button>
                    <button type="button" class="ms-btn-ghost" id="cancel-add-card-btn"><?= e(t('settings.cancel')) ?></button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section id="flashcards-preview-section" class="ms-cards-preview-section" aria-labelledby="cards-preview-heading">
        <div class="ms-cards-preview-head">
            <h2 id="cards-preview-heading" class="ms-card-title"><?= e(t('deck_detail.cards_preview_heading')) ?></h2>
            <span class="ms-cards-shown-label" id="cards-shown-counter">
                <?= e(t('deck_detail.cards_shown_of', ['shown' => count($flashcardItems), 'total' => $totalCards])) ?>
            </span>
        </div>

        <div id="flashcards-list-container" class="ms-flashcards-stack">
            <?php if (empty($flashcardItems)): ?>
                <article class="ms-card" id="empty-flashcards-msg">
                    <p class="ms-card-subtitle"><?= e(t('deck_detail.no_cards_yet')) ?></p>
                </article>
            <?php else: ?>
                <?php foreach ($flashcardItems as $item): ?>
                    <?php
                    /** @var \App\Model\Flashcard $card */
                    $card = $item['flashcard'];
                    $cardBox = (int) ($item['box'] ?? 1);
                    $isDue = !empty($item['is_due']);
                    $hintTag = $card->getHint() ?: t('deck_detail.default_card_tag');
                    ?>
                    <article class="ms-flashcard-item" data-card-id="<?= e((string) $card->getId()) ?>">
                        <div class="ms-flashcard-top">
                            <span class="ms-card-tag-pill"><?= e($hintTag) ?></span>
                            <?php if ($isDue): ?>
                                <span class="ms-card-status ms-card-status-due">
                                    <img src="/images/figma/deck-detail/icon-due-bell.svg" alt="" width="11" height="13">
                                    <span><?= e(t('deck_detail.metric_due_today')) ?></span>
                                </span>
                            <?php elseif ($cardBox >= 4): ?>
                                <span class="ms-card-status ms-card-status-green">
                                    <img src="/images/figma/deck-detail/icon-stage-check.svg" alt="" width="13" height="13">
                                    <span><?= e(t('deck_detail.stage_short', ['box' => $cardBox])) ?></span>
                                </span>
                            <?php else: ?>
                                <span class="ms-card-status ms-card-status-indigo">
                                    <img src="/images/figma/deck-detail/icon-stage-clock.svg" alt="" width="13" height="13">
                                    <span><?= e(t('deck_detail.stage_short', ['box' => $cardBox])) ?></span>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="ms-flashcard-qa">
                            <p class="ms-qa-label"><?= e(t('deck_detail.question_label')) ?></p>
                            <p class="ms-qa-question" data-card-front><?= e($card->getFront()) ?></p>
                        </div>

                        <div class="ms-flashcard-answer-box">
                            <p class="ms-qa-label"><?= e(t('deck_detail.answer_label')) ?></p>
                            <p class="ms-qa-answer" data-card-back><?= e($card->getBack()) ?></p>
                        </div>

                        <?php if ($canManage): ?>
                            <div class="ms-flashcard-owner-actions">
                                <button
                                    type="button"
                                    class="ms-card-edit-chip"
                                    data-toggle-card-edit="<?= e((string) $card->getId()) ?>"
                                >
                                    <img src="/images/figma/deck-detail/icon-card-edit.svg" alt="" width="12" height="12">
                                    <span><?= e(t('deck_detail.edit_card_btn')) ?></span>
                                </button>

                                <form
                                    action="/decks/<?= e((string) $deck->getId()) ?>/flashcards/<?= e((string) $card->getId()) ?>/delete"
                                    method="POST"
                                    class="ms-card-delete-form"
                                    data-delete-card-id="<?= e((string) $card->getId()) ?>"
                                >
                                    <?= \App\Core\CsrfToken::field() ?>
                                    <button type="submit" class="ms-card-delete-chip">
                                        <?= e(t('deck_detail.delete_card_btn')) ?>
                                    </button>
                                </form>
                            </div>

                            <form
                                action="/decks/<?= e((string) $deck->getId()) ?>/flashcards/<?= e((string) $card->getId()) ?>/edit"
                                method="POST"
                                class="ms-inline-card-editor"
                                id="card-editor-<?= e((string) $card->getId()) ?>"
                                data-edit-card-id="<?= e((string) $card->getId()) ?>"
                                hidden
                            >
                                <?= \App\Core\CsrfToken::field() ?>
                                <div class="form-group">
                                    <label for="edit-front-<?= e((string) $card->getId()) ?>" class="form-label"><?= e(t('deck_detail.card_front_label')) ?></label>
                                    <input
                                        type="text"
                                        id="edit-front-<?= e((string) $card->getId()) ?>"
                                        name="front"
                                        class="form-input ms-input"
                                        value="<?= e($card->getFront()) ?>"
                                        required
                                    >
                                </div>
                                <div class="form-group">
                                    <label for="edit-back-<?= e((string) $card->getId()) ?>" class="form-label"><?= e(t('deck_detail.card_back_label')) ?></label>
                                    <input
                                        type="text"
                                        id="edit-back-<?= e((string) $card->getId()) ?>"
                                        name="back"
                                        class="form-input ms-input"
                                        value="<?= e($card->getBack()) ?>"
                                        required
                                    >
                                </div>
                                <div class="form-group">
                                    <label for="edit-hint-<?= e((string) $card->getId()) ?>" class="form-label"><?= e(t('deck_detail.card_hint_label')) ?></label>
                                    <input
                                        type="text"
                                        id="edit-hint-<?= e((string) $card->getId()) ?>"
                                        name="hint"
                                        class="form-input ms-input"
                                        value="<?= e($card->getHint() ?? '') ?>"
                                    >
                                </div>
                                <div class="ms-daily-goal-form-row">
                                    <button type="submit" class="btn btn-primary ms-btn-inline"><?= e(t('deck_detail.save_card_btn')) ?></button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</section>

<script src="/js/deck-detail.js" type="module"></script>
