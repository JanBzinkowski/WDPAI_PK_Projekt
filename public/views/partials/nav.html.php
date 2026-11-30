<?php

declare(strict_types=1);

$isLoggedIn = isset($_SESSION['user_id']);
$activeNav = $activeNav ?? '';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($activeNav === '') {
    if ($currentPath === '/') {
        $activeNav = 'home';
    } elseif (str_starts_with($currentPath, '/decks')) {
        $activeNav = 'decks';
    } elseif (str_starts_with($currentPath, '/discover')) {
        $activeNav = 'study';
    } elseif (str_starts_with($currentPath, '/profile')) {
        $activeNav = 'profile';
    }
}
?>
<?php if ($isLoggedIn): ?>
<nav class="ms-bottom-nav" aria-label="<?= e(t('profile.main_nav_aria')) ?>">
    <div class="ms-bottom-nav-inner">
        <a href="/" class="ms-bottom-nav-item<?= $activeNav === 'home' ? ' is-active' : '' ?>">
            <img src="/images/figma/profile/nav-home.svg" alt="" width="16" height="18">
            <span><?= e(t('nav.home')) ?></span>
        </a>
        <a href="/decks" class="ms-bottom-nav-item<?= $activeNav === 'decks' ? ' is-active' : '' ?>">
            <img src="<?= $activeNav === 'decks' ? '/images/figma/profile/nav-decks-active.svg' : '/images/figma/profile/nav-decks.svg' ?>" alt="" width="20" height="19">
            <span><?= e(t('nav.decks')) ?></span>
        </a>
        <a href="/discover" class="ms-bottom-nav-item<?= $activeNav === 'study' ? ' is-active' : '' ?>">
            <img src="/images/figma/profile/nav-study.svg" alt="" width="20" height="21">
            <span><?= e(t('nav.study')) ?></span>
        </a>
        <a href="/profile" class="ms-bottom-nav-item<?= $activeNav === 'profile' ? ' is-active' : '' ?>">
            <img src="/images/figma/profile/nav-shop.svg" alt="" width="20" height="18">
            <span><?= e(t('nav.profile')) ?></span>
        </a>
    </div>
</nav>
<?php endif; ?>
