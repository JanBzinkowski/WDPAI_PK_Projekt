<?php

declare(strict_types=1);

/** @var \App\Model\User $user */
$errors = $errors ?? [];
$displayUsername = $oldUsername ?? $user->getUsername();
$displayEmail = $oldEmail ?? $user->getEmail();
?>
<section class="ms-mobile-page" aria-labelledby="security-page-title">
    <header class="ms-page-header">
        <div class="ms-page-header-left">
            <a href="/profile" class="ms-icon-btn" aria-label="<?= e(t('profile.back_to_profile')) ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M15 18L9 12L15 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <div>
                <p class="ms-eyebrow"><?= e(t('profile.eyebrow')) ?></p>
                <h1 id="security-page-title" class="ms-page-title"><?= e(t('profile.security_title')) ?></h1>
            </div>
        </div>
    </header>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" role="status"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div id="profile-edit-feedback" class="alert" hidden role="status" aria-live="polite"></div>

    <article class="ms-card" aria-labelledby="avatar-upload-heading">
        <div class="ms-avatar-upload-row">
            <div class="ms-avatar-ring">
                <?php if ($user->getAvatarPath() !== null): ?>
                    <img
                        src="<?= e($user->getAvatarPath()) ?>"
                        alt="<?= e($user->getUsername()) ?>"
                        class="ms-avatar-img"
                        id="profile-avatar-preview"
                    >
                <?php else: ?>
                    <div class="ms-avatar-fallback" id="profile-avatar-fallback" aria-hidden="true">
                        <?= e(mb_strtoupper(mb_substr($user->getUsername(), 0, 1))) ?>
                    </div>
                    <img
                        src=""
                        alt="<?= e($user->getUsername()) ?>"
                        class="ms-avatar-img"
                        id="profile-avatar-preview"
                        hidden
                    >
                <?php endif; ?>
            </div>
            <div>
                <h2 id="avatar-upload-heading" class="ms-card-title"><?= e(t('profile.avatar_section')) ?></h2>
                <p class="ms-card-subtitle"><?= e(t('profile.avatar_desc')) ?></p>
            </div>
        </div>

        <form id="profile-avatar-form" action="/profile/avatar" method="POST" enctype="multipart/form-data" novalidate>
            <?= \App\Core\CsrfToken::field() ?>
            <input type="hidden" name="user_id" value="<?= e((string) $user->getId()) ?>">

            <div class="form-group">
                <label for="avatar-file-input" class="form-label"><?= e(t('profile.avatar_label')) ?></label>
                <input
                    type="file"
                    id="avatar-file-input"
                    name="avatar"
                    class="form-input ms-input"
                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                    aria-invalid="<?= isset($errors['avatar']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['avatar']) ? ' is-visible' : '' ?>" id="avatar-error">
                    <?= e($errors['avatar'] ?? '') ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary ms-btn-primary" id="save-avatar-btn">
                <?= e(t('profile.avatar_save')) ?>
            </button>
        </form>
    </article>

    <article class="ms-card" aria-labelledby="account-details-heading">
        <div class="ms-card-head">
            <div class="ms-icon-badge ms-icon-badge-indigo" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <path d="M20 21V19C20 16.79 18.21 15 16 15H8C5.79 15 4 16.79 4 19V21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    <circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="2"/>
                </svg>
            </div>
            <div>
                <h2 id="account-details-heading" class="ms-card-title"><?= e(t('profile.account_section')) ?></h2>
                <p class="ms-card-subtitle"><?= e(t('profile.account_desc')) ?></p>
            </div>
        </div>

        <form id="profile-details-form" action="/profile/edit" method="POST" novalidate>
            <?= \App\Core\CsrfToken::field() ?>
            <input type="hidden" name="form_type" value="profile">
            <input type="hidden" name="user_id" value="<?= e((string) $user->getId()) ?>">

            <div class="form-group">
                <label for="profile-username" class="form-label"><?= e(t('profile.username_label')) ?></label>
                <input
                    type="text"
                    id="profile-username"
                    name="username"
                    class="form-input ms-input"
                    value="<?= e($displayUsername) ?>"
                    placeholder="<?= e(t('profile.username_placeholder')) ?>"
                    minlength="3"
                    maxlength="50"
                    autocomplete="username"
                    aria-invalid="<?= isset($errors['username']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['username']) ? ' is-visible' : '' ?>" id="username-error">
                    <?= e($errors['username'] ?? '') ?>
                </div>
            </div>

            <div class="form-group">
                <label for="profile-email" class="form-label"><?= e(t('profile.email_label')) ?></label>
                <input
                    type="email"
                    id="profile-email"
                    name="email"
                    class="form-input ms-input"
                    value="<?= e($displayEmail) ?>"
                    placeholder="<?= e(t('profile.email_placeholder')) ?>"
                    maxlength="255"
                    autocomplete="email"
                    aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['email']) ? ' is-visible' : '' ?>" id="email-error">
                    <?= e($errors['email'] ?? '') ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary ms-btn-primary" id="save-profile-btn">
                <?= e(t('profile.save_profile')) ?>
            </button>
        </form>
    </article>

    <article class="ms-card" aria-labelledby="password-change-heading">
        <div class="ms-card-head">
            <div class="ms-icon-badge ms-icon-badge-purple" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                    <rect x="4" y="11" width="16" height="10" rx="2" stroke="currentColor" stroke-width="2"/>
                    <path d="M8 11V7C8 4.79 9.79 3 12 3C14.21 3 16 4.79 16 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <div>
                <h2 id="password-change-heading" class="ms-card-title"><?= e(t('profile.password_section')) ?></h2>
                <p class="ms-card-subtitle"><?= e(t('profile.password_desc')) ?></p>
            </div>
        </div>

        <form id="profile-password-form" action="/profile/password" method="POST" novalidate>
            <?= \App\Core\CsrfToken::field() ?>
            <input type="hidden" name="user_id" value="<?= e((string) $user->getId()) ?>">

            <div class="form-group">
                <label for="current_password" class="form-label"><?= e(t('profile.current_password_label')) ?></label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    class="form-input ms-input"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    aria-invalid="<?= isset($errors['current_password']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['current_password']) ? ' is-visible' : '' ?>" id="current_password-error">
                    <?= e($errors['current_password'] ?? '') ?>
                </div>
            </div>

            <div class="form-group">
                <label for="new_password" class="form-label"><?= e(t('profile.new_password_label')) ?></label>
                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    class="form-input ms-input"
                    placeholder="••••••••"
                    minlength="8"
                    maxlength="64"
                    autocomplete="new-password"
                    aria-invalid="<?= isset($errors['new_password']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['new_password']) ? ' is-visible' : '' ?>" id="new_password-error">
                    <?= e($errors['new_password'] ?? '') ?>
                </div>
            </div>

            <div class="form-group">
                <label for="new_password_confirmation" class="form-label"><?= e(t('profile.confirm_password_label')) ?></label>
                <input
                    type="password"
                    id="new_password_confirmation"
                    name="new_password_confirmation"
                    class="form-input ms-input"
                    placeholder="••••••••"
                    minlength="8"
                    maxlength="64"
                    autocomplete="new-password"
                    aria-invalid="<?= isset($errors['new_password_confirmation']) ? 'true' : 'false' ?>"
                    required
                >
                <div class="form-error-msg<?= isset($errors['new_password_confirmation']) ? ' is-visible' : '' ?>" id="new_password_confirmation-error">
                    <?= e($errors['new_password_confirmation'] ?? '') ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary ms-btn-primary" id="save-password-btn">
                <?= e(t('profile.save_password')) ?>
            </button>
        </form>
    </article>

    <article class="ms-card ms-status-strip" aria-labelledby="session-status-heading">
        <div>
            <h2 id="session-status-heading" class="ms-card-title"><?= e(t('profile.session_section')) ?></h2>
            <p class="ms-card-subtitle"><?= e(t('profile.role_label')) ?>: <strong><?= e($user->getRole()->value) ?></strong></p>
        </div>
        <span class="ms-pill ms-pill-mint">
            <span class="ms-dot ms-dot-green" aria-hidden="true"></span>
            <?= e(t('profile.status_active')) ?>
        </span>
    </article>
</section>

<script src="/js/profile-edit.js" type="module"></script>
