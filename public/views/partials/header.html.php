<?php

declare(strict_types=1);

$isLoggedIn = isset($_SESSION['user_id']);
$sessionUser = isset($_SESSION['user']) && is_object($_SESSION['user']) ? $_SESSION['user'] : null;
$headerCoins = isset($stats['coins'])
    ? (int) $stats['coins']
    : ($sessionUser !== null && method_exists($sessionUser, 'getCoins') ? (int) $sessionUser->getCoins() : 0);
$headerGems = isset($stats['gems'])
    ? (int) $stats['gems']
    : ($sessionUser !== null && method_exists($sessionUser, 'getGems') ? (int) $sessionUser->getGems() : 0);
$headerAvatar = isset($stats['avatar_path']) && is_string($stats['avatar_path']) && $stats['avatar_path'] !== ''
    ? $stats['avatar_path']
    : ($sessionUser !== null && method_exists($sessionUser, 'getAvatarPath') && $sessionUser->getAvatarPath() !== null
        ? $sessionUser->getAvatarPath()
        : '/images/figma/profile/header-profile.png');
?>
<header class="app-header ms-glass-header">
    <div class="header-container ms-header-inner">
        <a href="/" class="brand-logo ms-brand-link" aria-label="MemoSwipe - <?= e(t('nav.home')) ?>">
            <img src="/images/figma/profile/memoswipe-logo.png" alt="" width="32" height="32" class="ms-brand-logo-img">
            <span class="ms-brand-text">MemoSwipe</span>
        </a>

        <?php if ($isLoggedIn): ?>
            <div class="ms-resource-pills" aria-label="<?= e(t('profile.resources_aria')) ?>">
                <span class="ms-resource-pill ms-resource-coins">
                    <img src="/images/figma/profile/icon-coin.svg" alt="" width="18" height="18">
                    <strong id="header-coins-value"><?= e(number_format($headerCoins, 0, ',', ' ')) ?></strong>
                </span>
                <span class="ms-resource-pill ms-resource-gems">
                    <img src="/images/figma/profile/icon-gem.svg" alt="" width="18" height="16">
                    <strong id="header-gems-value"><?= e(number_format($headerGems, 0, ',', ' ')) ?></strong>
                </span>
            </div>

            <a href="/profile" class="ms-header-avatar-link" aria-label="<?= e(t('nav.profile')) ?>">
                <span class="ms-header-avatar-ring">
                    <img src="<?= e($headerAvatar) ?>" alt="<?= e(t('nav.profile')) ?>" width="32" height="32" class="ms-header-avatar-img">
                </span>
            </a>
        <?php else: ?>
            <div class="ms-guest-actions">
                <a href="/login" class="nav-link"><?= e(t('nav.login')) ?></a>
                <a href="/register" class="ms-btn-chip"><?= e(t('nav.register')) ?></a>
            </div>
        <?php endif; ?>
    </div>
</header>
