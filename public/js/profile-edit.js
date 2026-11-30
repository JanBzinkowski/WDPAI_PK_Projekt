/**
 * Profile & Security Form Handler (KAN-44)
 * ES6 Module - Client-side validation & Fetch API submission
 */

document.addEventListener('DOMContentLoaded', () => {
    const feedbackBox = document.getElementById('profile-edit-feedback');
    const avatarForm = document.getElementById('profile-avatar-form');
    const avatarInput = document.getElementById('avatar-file-input');
    const avatarPreview = document.getElementById('profile-avatar-preview');
    const avatarFallback = document.getElementById('profile-avatar-fallback');
    const detailsForm = document.getElementById('profile-details-form');
    const passwordForm = document.getElementById('profile-password-form');

    const showFeedback = (message, isSuccess) => {
        if (!feedbackBox) return;
        feedbackBox.hidden = false;
        feedbackBox.className = isSuccess ? 'alert alert-success' : 'alert alert-danger';
        feedbackBox.textContent = message;
    };

    const clearFormErrors = (form) => {
        form.querySelectorAll('[aria-invalid]').forEach((input) => {
            input.setAttribute('aria-invalid', 'false');
        });
        form.querySelectorAll('.form-error-msg').forEach((msg) => {
            msg.textContent = '';
            msg.style.display = 'none';
        });
    };

    const setFieldError = (fieldId, errorId, message) => {
        const input = document.getElementById(fieldId);
        const errorBox = document.getElementById(errorId);
        if (input) {
            input.setAttribute('aria-invalid', 'true');
        }
        if (errorBox) {
            errorBox.textContent = message;
            errorBox.style.display = 'block';
        }
    };

    if (avatarInput) {
        avatarInput.addEventListener('change', () => {
            const file = avatarInput.files && avatarInput.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                setFieldError('avatar-file-input', 'avatar-error', 'Rozmiar zdjęcia nie może przekraczać 2 MB.');
                return;
            }
            const allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowed.includes(file.type)) {
                setFieldError('avatar-file-input', 'avatar-error', 'Dozwolone formaty zdjęć to JPG, PNG oraz WEBP.');
                return;
            }
            if (avatarPreview) {
                avatarPreview.src = URL.createObjectURL(file);
                avatarPreview.hidden = false;
            }
            if (avatarFallback) {
                avatarFallback.hidden = true;
            }
        });
    }

    if (avatarForm) {
        avatarForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFormErrors(avatarForm);

            const file = avatarInput && avatarInput.files ? avatarInput.files[0] : null;
            const submitBtn = document.getElementById('save-avatar-btn');

            if (!file) {
                setFieldError('avatar-file-input', 'avatar-error', 'Wybierz plik obrazu do przesłania.');
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                setFieldError('avatar-file-input', 'avatar-error', 'Rozmiar zdjęcia nie może przekraczać 2 MB.');
                return;
            }

            const formData = new FormData(avatarForm);
            if (submitBtn) submitBtn.disabled = true;

            try {
                const response = await fetch('/api/profile/avatar', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    const errMsg = (result.errors && result.errors.avatar) || result.message || 'Nie udało się zapisać zdjęcia.';
                    setFieldError('avatar-file-input', 'avatar-error', errMsg);
                    showFeedback(errMsg, false);
                    return;
                }

                if (result.avatar_path && avatarPreview) {
                    avatarPreview.src = `${result.avatar_path}?t=${Date.now()}`;
                    avatarPreview.hidden = false;
                }
                if (avatarFallback) {
                    avatarFallback.hidden = true;
                }
                avatarForm.reset();
                showFeedback(result.message || 'Zdjęcie profilowe zostało zaktualizowane.', true);
            } catch {
                showFeedback('Wystąpił błąd połączenia z serwerem.', false);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    if (detailsForm) {
        detailsForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFormErrors(detailsForm);

            const usernameInput = document.getElementById('profile-username');
            const emailInput = document.getElementById('profile-email');
            const submitBtn = document.getElementById('save-profile-btn');

            const username = usernameInput ? usernameInput.value.trim() : '';
            const email = emailInput ? emailInput.value.trim() : '';
            let valid = true;

            if (username.length < 3 || username.length > 50) {
                setFieldError('profile-username', 'username-error', 'Nazwa użytkownika musi mieć od 3 do 50 znaków.');
                valid = false;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                setFieldError('profile-email', 'email-error', 'Wprowadź poprawny adres e-mail.');
                valid = false;
            }

            if (!valid) return;

            const formData = new FormData(detailsForm);
            const payload = Object.fromEntries(formData.entries());

            if (submitBtn) submitBtn.disabled = true;

            try {
                const response = await fetch(detailsForm.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    if (result.errors) {
                        if (result.errors.username) {
                            setFieldError('profile-username', 'username-error', result.errors.username);
                        }
                        if (result.errors.email) {
                            setFieldError('profile-email', 'email-error', result.errors.email);
                        }
                    }
                    showFeedback(result.message || 'Nie udało się zapisać zmian profilu.', false);
                    return;
                }

                showFeedback(result.message || 'Dane profilu zostały zaktualizowane.', true);
            } catch {
                showFeedback('Wystąpił błąd połączenia z serwerem.', false);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    if (passwordForm) {
        passwordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFormErrors(passwordForm);

            const currentPwd = document.getElementById('current_password')?.value || '';
            const newPwd = document.getElementById('new_password')?.value || '';
            const confirmPwd = document.getElementById('new_password_confirmation')?.value || '';
            const submitBtn = document.getElementById('save-password-btn');
            let valid = true;

            if (currentPwd.length === 0) {
                setFieldError('current_password', 'current_password-error', 'Podaj swoje obecne hasło.');
                valid = false;
            }

            if (newPwd.length < 8) {
                setFieldError('new_password', 'new_password-error', 'Nowe hasło musi mieć co najmniej 8 znaków.');
                valid = false;
            }

            if (newPwd !== confirmPwd) {
                setFieldError('new_password_confirmation', 'new_password_confirmation-error', 'Powtórzone hasło musi być identyczne.');
                valid = false;
            }

            if (!valid) return;

            const formData = new FormData(passwordForm);
            const payload = Object.fromEntries(formData.entries());

            if (submitBtn) submitBtn.disabled = true;

            try {
                const response = await fetch(passwordForm.action, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    if (result.errors) {
                        Object.entries(result.errors).forEach(([field, msg]) => {
                            setFieldError(field, `${field}-error`, String(msg));
                        });
                    }
                    showFeedback(result.message || 'Nie udało się zmienić hasła.', false);
                    return;
                }

                passwordForm.reset();
                showFeedback(result.message || 'Hasło zostało pomyślnie zmienione.', true);
            } catch {
                showFeedback('Wystąpił błąd połączenia z serwerem.', false);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
});
