<?php

declare(strict_types=1);

/** @var array<string, mixed> $stats */
/** @var \App\Model\UserSettings $settings */
/** @var list<string> $timezones */

$progression = $stats['progression'] ?? [];
$level = (int) ($progression['level'] ?? 1);
$nextLevel = $level + 1;
$rankTitle = (string) ($progression['rank_title'] ?? 'Adept Fiszki');
$totalXp = (int) ($progression['total_xp'] ?? 0);
$nextLevelXp = (int) ($progression['next_level_xp'] ?? 100);
$xpRemaining = (int) ($progression['xp_remaining'] ?? 100);
$progressPercent = (int) ($progression['progress_percent'] ?? 0);
$frameName = (string) ($progression['frame_name'] ?? 'Złoty Laur Epicki');
$frameDesc = (string) ($progression['frame_tier_desc'] ?? '');
$nextFrameName = (string) ($progression['next_frame_name'] ?? 'Cesarski Szmaragdowy Laur');
$levelsToNextFrame = (int) ($progression['levels_to_next_frame'] ?? 5);
$todayXp = (int) ($stats['today_xp'] ?? 0);

$username = (string) ($stats['username'] ?? '');
$email = (string) ($stats['email'] ?? '');
$handle = '@' . strtolower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', strtok($email, '@') ?: $username));
$avatarSrc = !empty($stats['avatar_path']) ? (string) $stats['avatar_path'] : '/images/figma/profile/default-avatar.png';
$currentTheme = $settings->getTheme();
?>
<section class="ms-mobile-page ms-profile-screen" aria-labelledby="profile-heading">
    <div id="profile-loading-state" class="ms-loading-pill" hidden role="status" aria-live="polite">
        <span class="ms-spinner" aria-hidden="true"></span>
        <span><?= e(t('profile.loading_stats')) ?></span>
    </div>

    <div id="settings-status-banner" class="alert" hidden role="status" aria-live="polite"></div>

    <header class="ms-profile-top-row">
        <div>
            <p class="ms-eyebrow"><?= e(t('profile.eyebrow')) ?></p>
            <h1 id="profile-heading" class="ms-profile-h1"><?= e(t('profile.title')) ?></h1>
        </div>
        <a href="/profile/edit" class="ms-edit-circle-btn" aria-label="<?= e(t('profile.edit_profile_aria')) ?>">
            <img src="/images/figma/profile/icon-edit-profile.svg" alt="" width="20" height="17">
        </a>
    </header>

    <article class="ms-hero-profile-card" aria-labelledby="profile-username-title">
        <div class="ms-hero-glow" aria-hidden="true"></div>

        <div class="ms-hero-identity">
            <div class="ms-hero-avatar-wrap">
                <img src="/images/figma/profile/laurel-wreath.svg" alt="" width="96" height="96" class="ms-laurel-svg">
                <div class="ms-hero-avatar-gold">
                    <div class="ms-hero-avatar-inner">
                        <img src="<?= e($avatarSrc) ?>" alt="<?= e($username) ?>" width="80" height="80" class="ms-hero-avatar-photo" id="profile-hero-avatar">
                    </div>
                </div>
                <div class="ms-level-badge">
                    <img src="/images/figma/profile/icon-star.svg" alt="" width="16" height="15">
                    <span id="profile-level-badge-text"><?= e(t('profile.level_badge', ['level' => $level])) ?></span>
                </div>
            </div>

            <div class="ms-hero-user-meta">
                <h2 id="profile-username-title" class="ms-hero-username"><?= e($username) ?></h2>
                <p class="ms-hero-handle"><?= e($handle) ?></p>
                <div class="ms-rank-chip">
                    <img src="/images/figma/profile/icon-rank-focus.svg" alt="" width="19" height="20">
                    <span id="profile-rank-chip-text"><?= e($rankTitle) ?></span>
                </div>
            </div>
        </div>

        <div class="ms-xp-box">
            <div class="ms-xp-box-top">
                <div class="ms-xp-title-group">
                    <img src="/images/figma/profile/icon-medal.svg" alt="" width="10" height="20">
                    <span class="ms-xp-rank-label" id="profile-xp-heading">
                        <?= e(t('profile.level_rank_heading', ['level' => $level, 'rank' => $rankTitle])) ?>
                    </span>
                </div>
                <span class="ms-xp-counter" id="profile-xp-counter">
                    <?= e(number_format($totalXp, 0, ',', ' ')) ?> / <?= e(number_format($nextLevelXp, 0, ',', ' ')) ?> XP
                </span>
            </div>

            <progress
                class="ms-xp-progress"
                id="profile-xp-bar"
                value="<?= e((string) $progressPercent) ?>"
                max="100"
                aria-label="Postęp poziomu doświadczenia"
            ><?= e((string) $progressPercent) ?>%</progress>

            <div class="ms-xp-box-bottom">
                <span class="ms-xp-remaining" id="profile-xp-remaining">
                    <?= e(t('profile.xp_to_next', ['xp' => number_format($xpRemaining, 0, ',', ' '), 'next' => $nextLevel])) ?>
                </span>
                <span class="ms-xp-today" id="profile-xp-today">
                    <?= e(t('profile.xp_today', ['xp' => $todayXp])) ?>
                </span>
            </div>
        </div>

        <div class="ms-frame-card">
            <div class="ms-frame-card-top">
                <div class="ms-frame-info">
                    <div class="ms-frame-icon-box">
                        <img src="/images/figma/profile/icon-frame-gold.svg" alt="" width="16" height="21">
                    </div>
                    <div>
                        <p class="ms-frame-title"><?= e(t('profile.frame_heading', ['frame' => $frameName])) ?></p>
                        <p class="ms-frame-desc"><?= e($frameDesc) ?></p>
                    </div>
                </div>
                <span class="ms-equipped-pill">
                    <span class="ms-dot ms-dot-amber" aria-hidden="true"></span>
                    <?= e(t('profile.frame_equipped')) ?>
                </span>
            </div>

            <div class="ms-frame-card-bottom">
                <div class="ms-frame-next-left">
                    <img src="/images/figma/profile/icon-lock-green.svg" alt="" width="16" height="21">
                    <p class="ms-frame-next-text">
                        <?= e(t('profile.frame_next_prefix')) ?>
                        <strong><?= e($nextFrameName) ?></strong>
                    </p>
                </div>
                <span class="ms-frame-levels-left">
                    <?= e(t('profile.frame_in_levels', ['count' => $levelsToNextFrame])) ?>
                </span>
            </div>
        </div>
    </article>

    <section class="ms-stats-bento-grid" aria-label="Kafelki statystyk nauki">
        <article class="ms-stat-tile">
            <div class="ms-stat-icon ms-stat-icon-indigo">
                <img src="/images/figma/profile/icon-stat-cards.svg" alt="" width="20" height="19">
            </div>
            <p class="ms-stat-value" id="stat-total-reviews"><?= e(number_format((int) ($stats['total_reviews_done'] ?? 0), 0, ',', ' ')) ?></p>
            <p class="ms-stat-label"><?= e(t('profile.stat_reviewed')) ?></p>
        </article>

        <article class="ms-stat-tile">
            <div class="ms-stat-icon ms-stat-icon-coral">
                <img src="/images/figma/profile/icon-stat-streak.svg" alt="" width="16" height="18">
            </div>
            <p class="ms-stat-value">
                <span id="stat-current-streak"><?= e((string) ($stats['current_streak'] ?? 0)) ?></span>
                <span class="ms-stat-unit"><?= e(t('profile.days_unit')) ?></span>
            </p>
            <p class="ms-stat-label"><?= e(t('profile.stat_current_streak')) ?></p>
        </article>

        <article class="ms-stat-tile">
            <div class="ms-stat-icon ms-stat-icon-mint">
                <img src="/images/figma/profile/icon-stat-trophy.svg" alt="" width="18" height="18">
            </div>
            <p class="ms-stat-value">
                <span id="stat-best-streak"><?= e((string) ($stats['best_streak'] ?? 0)) ?></span>
                <span class="ms-stat-unit"><?= e(t('profile.days_unit')) ?></span>
            </p>
            <p class="ms-stat-label"><?= e(t('profile.stat_best_streak')) ?></p>
        </article>

        <article class="ms-stat-tile">
            <div class="ms-stat-icon ms-stat-icon-purple">
                <img src="/images/figma/profile/icon-stat-decks.svg" alt="" width="20" height="20">
            </div>
            <p class="ms-stat-value" id="stat-total-decks"><?= e((string) ($stats['total_decks'] ?? 0)) ?></p>
            <p class="ms-stat-label"><?= e(t('profile.stat_owned_decks')) ?></p>
        </article>
    </section>

    <section class="ms-daily-goal-section" aria-labelledby="daily-goal-heading">
        <div class="ms-daily-goal-banner">
            <div class="ms-daily-goal-left">
                <div class="ms-daily-goal-flag">
                    <img src="/images/figma/profile/icon-flag.svg" alt="" width="15" height="17">
                </div>
                <div>
                    <p id="daily-goal-heading" class="ms-daily-goal-eyebrow"><?= e(t('settings.daily_goal_eyebrow')) ?></p>
                    <p class="ms-daily-goal-text" id="daily-goal-value-text" data-goal="<?= e((string) $settings->getDailyGoal()) ?>">
                        <?= e(t('settings.daily_goal_cards', ['count' => $settings->getDailyGoal()])) ?>
                    </p>
                </div>
            </div>
            <button type="button" class="ms-change-goal-btn" id="change-daily-goal-btn">
                <?= e(t('settings.change_goal')) ?>
            </button>
        </div>

        <div id="daily-goal-editor" class="ms-daily-goal-editor" hidden>
            <form id="daily-goal-form" class="ms-daily-goal-form" novalidate>
                <label for="daily-goal-input" class="form-label"><?= e(t('settings.daily_goal_eyebrow')) ?> (1–500)</label>
                <div class="ms-daily-goal-form-row">
                    <input
                        type="number"
                        id="daily-goal-input"
                        name="daily_goal"
                        class="form-input ms-input"
                        min="1"
                        max="500"
                        value="<?= e((string) $settings->getDailyGoal()) ?>"
                        required
                    >
                    <button type="submit" class="btn btn-primary ms-btn-inline"><?= e(t('settings.save_goal')) ?></button>
                    <button type="button" class="ms-btn-ghost" id="cancel-daily-goal-btn"><?= e(t('settings.cancel')) ?></button>
                </div>
            </form>
        </div>
    </section>

    <section class="ms-settings-group" aria-labelledby="appearance-heading">
        <h2 id="appearance-heading" class="ms-group-label"><?= e(t('settings.appearance')) ?></h2>
        <div class="ms-theme-segmented" role="group" aria-labelledby="appearance-heading">
            <button
                type="button"
                class="ms-theme-btn<?= $currentTheme === 'light' ? ' is-active' : '' ?>"
                data-theme-choice="light"
                aria-pressed="<?= $currentTheme === 'light' ? 'true' : 'false' ?>"
            >
                <img src="/images/figma/profile/icon-theme-light.svg" alt="" width="20" height="20">
                <span><?= e(t('settings.theme_light')) ?></span>
            </button>
            <button
                type="button"
                class="ms-theme-btn<?= $currentTheme === 'dark' ? ' is-active' : '' ?>"
                data-theme-choice="dark"
                aria-pressed="<?= $currentTheme === 'dark' ? 'true' : 'false' ?>"
            >
                <img src="/images/figma/profile/icon-theme-dark.svg" alt="" width="18" height="18">
                <span><?= e(t('settings.theme_dark')) ?></span>
            </button>
            <button
                type="button"
                class="ms-theme-btn<?= $currentTheme === 'system' ? ' is-active' : '' ?>"
                data-theme-choice="system"
                aria-pressed="<?= $currentTheme === 'system' ? 'true' : 'false' ?>"
            >
                <img src="/images/figma/profile/icon-theme-system.svg" alt="" width="20" height="16">
                <span><?= e(t('settings.theme_system')) ?></span>
            </button>
        </div>
    </section>

    <section class="ms-settings-group" aria-labelledby="general-settings-heading">
        <h2 id="general-settings-heading" class="ms-group-label"><?= e(t('settings.general')) ?></h2>

        <div class="ms-settings-list-card">
            <div class="ms-settings-row">
                <div class="ms-settings-row-left">
                    <div class="ms-icon-badge ms-icon-badge-indigo">
                        <img src="/images/figma/profile/icon-bell.svg" alt="" width="16" height="20">
                    </div>
                    <div>
                        <label for="notifications-toggle" class="ms-settings-item-title"><?= e(t('settings.notifications_title')) ?></label>
                        <p class="ms-settings-item-desc"><?= e(t('settings.notifications_desc')) ?></p>
                    </div>
                </div>
                <label class="ms-switch" aria-label="<?= e(t('settings.notifications_title')) ?>">
                    <input
                        type="checkbox"
                        id="notifications-toggle"
                        <?= $settings->isNotificationsEnabled() ? 'checked' : '' ?>
                    >
                    <span class="ms-switch-slider"></span>
                </label>
            </div>

            <div class="ms-settings-row ms-settings-row-bordered">
                <div class="ms-settings-row-left">
                    <div class="ms-icon-badge ms-icon-badge-indigo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/>
                            <path d="M12 7V12L15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <div>
                        <label for="timezone-select" class="ms-settings-item-title"><?= e(t('settings.timezone_title')) ?></label>
                        <p class="ms-settings-item-desc"><?= e(t('settings.timezone_desc')) ?></p>
                    </div>
                </div>
                <select id="timezone-select" class="ms-timezone-select">
                    <?php foreach ($timezones as $tz): ?>
                        <option value="<?= e($tz) ?>" <?= $settings->getTimezone() === $tz ? 'selected' : '' ?>>
                            <?= e($tz) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ms-settings-row ms-settings-row-bordered">
                <div class="ms-settings-row-left">
                    <div class="ms-icon-badge ms-icon-badge-indigo">
                        <img src="/images/figma/profile/icon-cloud-sync.svg" alt="" width="20" height="16">
                    </div>
                    <div>
                        <p class="ms-settings-item-title"><?= e(t('settings.cloud_sync_title')) ?></p>
                        <p class="ms-settings-item-desc"><?= e(t('settings.cloud_sync_desc')) ?></p>
                    </div>
                </div>
                <span class="ms-pill ms-pill-mint">
                    <span class="ms-dot ms-dot-green" aria-hidden="true"></span>
                    <?= e(t('settings.cloud_sync_active')) ?>
                </span>
            </div>

            <a href="/profile/edit" class="ms-settings-row ms-settings-row-bordered ms-settings-link-row">
                <div class="ms-settings-row-left">
                    <div class="ms-icon-badge ms-icon-badge-indigo">
                        <img src="/images/figma/profile/icon-security-lock.svg" alt="" width="16" height="21">
                    </div>
                    <div>
                        <p class="ms-settings-item-title"><?= e(t('profile.security_title')) ?></p>
                        <p class="ms-settings-item-desc"><?= e(t('profile.security_subtitle')) ?></p>
                    </div>
                </div>
                <img src="/images/figma/profile/icon-chevron-right.svg" alt="" width="8" height="12">
            </a>
        </div>
    </section>

    <div class="ms-logout-row">
        <form action="/logout" method="POST">
            <?= \App\Core\CsrfToken::field() ?>
            <button type="submit" class="ms-logout-btn">
                <img src="/images/figma/profile/icon-logout.svg" alt="" width="18" height="18">
                <span><?= e(t('nav.logout')) ?></span>
            </button>
        </form>
    </div>
</section>

<script src="/js/profile.js" type="module"></script>
