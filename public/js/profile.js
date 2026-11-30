/**
 * Profile & Settings Screen Controller (KAN-48)
 * ES6 Module - Loads live stats via GET /api/me/stats (with loading/error states)
 * and wires interactive settings via settings.js
 */

import { initSettingsControls } from './settings.js';

function formatNumber(num) {
    return Number(num || 0).toLocaleString('pl-PL');
}

async function refreshProfileStats() {
    const loadingEl = document.getElementById('profile-loading-state');
    const bannerEl = document.getElementById('settings-status-banner');

    if (loadingEl) loadingEl.hidden = false;

    try {
        const response = await fetch('/api/me/stats', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const payload = await response.json();
        if (!payload.success || !payload.stats) {
            throw new Error(payload.message || 'Nieprawidłowa odpowiedź serwera');
        }

        const stats = payload.stats;
        const prog = stats.progression || {};

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setText('stat-total-reviews', formatNumber(stats.total_reviews_done));
        setText('stat-current-streak', String(stats.current_streak ?? 0));
        setText('stat-best-streak', String(stats.best_streak ?? 0));
        setText('stat-total-decks', String(stats.total_decks ?? 0));
        setText('header-coins-value', formatNumber(stats.coins));
        setText('header-gems-value', formatNumber(stats.gems));

        if (prog.level) {
            setText('profile-level-badge-text', `POZIOM ${prog.level}`);
            setText('profile-rank-chip-text', prog.rank_title || '');
            setText('profile-xp-heading', `Poziom ${prog.level} — ${prog.rank_title || ''}`);
            setText('profile-xp-counter', `${formatNumber(prog.total_xp)} / ${formatNumber(prog.next_level_xp)} XP`);
            setText('profile-xp-remaining', `Jeszcze ${formatNumber(prog.xp_remaining)} XP do Poziomu ${prog.level + 1}`);
            setText('profile-xp-today', `+${stats.today_xp ?? 0} XP dziś`);

            const xpBar = document.getElementById('profile-xp-bar');
            if (xpBar) {
                xpBar.value = Number(prog.progress_percent ?? 0);
            }
        }
    } catch {
        if (bannerEl) {
            bannerEl.hidden = false;
            bannerEl.className = 'alert alert-danger';
            bannerEl.textContent = 'Nie udało się odświeżyć statystyk z serwera.';
        }
    } finally {
        if (loadingEl) loadingEl.hidden = true;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    initSettingsControls(document);
    refreshProfileStats();
});
