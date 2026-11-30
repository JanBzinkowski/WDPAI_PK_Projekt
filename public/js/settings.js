/**
 * User Settings Fetch API Module (KAN-46)
 * Handles PATCH /api/settings for daily goal (1-500), theme (light/dark/system),
 * review notifications toggle, and timezone preference.
 */

import { applyThemePreference } from './main.js';

export async function patchUserSettings(payload) {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

    const response = await fetch('/api/settings', {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify(payload),
    });

    const data = await response.json();
    if (!response.ok || !data.success) {
        const err = new Error(data.message || 'Nie udało się zapisać ustawień.');
        err.errors = data.errors || {};
        err.status = response.status;
        throw err;
    }

    return data.settings;
}

export function initSettingsControls(root = document) {
    const statusToast = root.getElementById ? root.getElementById('settings-status-banner') : document.getElementById('settings-status-banner');

    const notify = (msg, isError = false) => {
        if (!statusToast) return;
        statusToast.hidden = false;
        statusToast.className = isError ? 'alert alert-danger' : 'alert alert-success';
        statusToast.textContent = msg;
    };

    // 1. Wybór motywu: Jasny / Ciemny / System
    const themeButtons = document.querySelectorAll('[data-theme-choice]');
    const syncActiveThemeButtons = (pref) => {
        themeButtons.forEach((btn) => {
            const isSelected = btn.getAttribute('data-theme-choice') === pref;
            btn.classList.toggle('is-active', isSelected);
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });
    };

    if (themeButtons.length > 0) {
        const initialPref = localStorage.getItem('theme')
            || document.documentElement.getAttribute('data-theme-preference')
            || 'light';
        syncActiveThemeButtons(initialPref);

        themeButtons.forEach((btn) => {
            btn.addEventListener('click', async () => {
                const chosen = btn.getAttribute('data-theme-choice') || 'system';
                applyThemePreference(chosen);
                syncActiveThemeButtons(chosen);

                try {
                    await patchUserSettings({ theme: chosen });
                } catch (err) {
                    notify(err.message || 'Nie udało się zsynchronizować motywu z serwerem.', true);
                }
            });
        });
    }

    // 2. Przełącznik Powiadomienia o powtórkach
    const notificationsToggle = document.getElementById('notifications-toggle');
    if (notificationsToggle) {
        notificationsToggle.addEventListener('change', async () => {
            const desired = notificationsToggle.checked;
            notificationsToggle.disabled = true;

            try {
                await patchUserSettings({ notifications_enabled: desired });
                notify('Zapisano ustawienie powiadomień.');
            } catch (err) {
                notificationsToggle.checked = !desired;
                notify(err.message || 'Błąd zapisu powiadomień.', true);
            } finally {
                notificationsToggle.disabled = false;
            }
        });
    }

    // 3. Strefa czasowa użytkownika
    const timezoneSelect = document.getElementById('timezone-select');
    if (timezoneSelect) {
        timezoneSelect.addEventListener('change', async () => {
            const chosenTz = timezoneSelect.value;
            timezoneSelect.disabled = true;

            try {
                await patchUserSettings({ timezone: chosenTz });
                notify('Zaktualizowano strefę czasową.');
            } catch (err) {
                notify(err.message || 'Nieprawidłowa strefa czasowa.', true);
            } finally {
                timezoneSelect.disabled = false;
            }
        });
    }

    // 4. Cel dzienny (1-500) - przycisk "Zmień cel" i formularz edycji
    const openGoalBtn = document.getElementById('change-daily-goal-btn');
    const goalEditor = document.getElementById('daily-goal-editor');
    const goalForm = document.getElementById('daily-goal-form');
    const goalCancelBtn = document.getElementById('cancel-daily-goal-btn');
    const goalInput = document.getElementById('daily-goal-input');
    const goalValueLabel = document.getElementById('daily-goal-value-text');

    if (openGoalBtn && goalEditor) {
        openGoalBtn.addEventListener('click', () => {
            goalEditor.hidden = !goalEditor.hidden;
            if (!goalEditor.hidden && goalInput) {
                goalInput.focus();
            }
        });
    }

    if (goalCancelBtn && goalEditor) {
        goalCancelBtn.addEventListener('click', () => {
            goalEditor.hidden = true;
        });
    }

    if (goalForm && goalInput) {
        goalForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const parsedGoal = Number.parseInt(goalInput.value, 10);

            if (!Number.isInteger(parsedGoal) || parsedGoal < 1 || parsedGoal > 500) {
                goalInput.setAttribute('aria-invalid', 'true');
                notify('Cel dzienny musi mieścić się w zakresie 1–500 fiszek.', true);
                return;
            }

            goalInput.setAttribute('aria-invalid', 'false');
            const submitBtn = goalForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const updated = await patchUserSettings({ daily_goal: parsedGoal });
                if (goalValueLabel) {
                    goalValueLabel.dataset.goal = String(updated.daily_goal);
                    goalValueLabel.textContent = `${updated.daily_goal} fiszek dziennie`;
                }
                if (goalEditor) goalEditor.hidden = true;
                notify('Zaktualizowano dzienny cel nauki.');
            } catch (err) {
                notify(err.message || 'Nie udało się zapisać celu dziennego.', true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initSettingsControls(document);
});
