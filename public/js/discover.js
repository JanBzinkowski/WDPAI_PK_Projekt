/**
 * Public Decks Live Search with Debounce (KAN-51)
 * ES6 Module - Queries GET /api/decks/public?q=&sort=
 */

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = String(value ?? '');
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('discover-search-input');
    const sortSelect = document.getElementById('discover-sort-select');
    const resultsContainer = document.getElementById('discover-results-list');
    const loadingPill = document.getElementById('discover-loading');
    const errorBox = document.getElementById('discover-error');
    const totalBadge = document.getElementById('discover-total-badge');
    const paginationNav = document.getElementById('discover-pagination');

    if (!searchInput || !resultsContainer) return;

    const isAuthenticated = resultsContainer.dataset.authenticated === '1';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let debounceTimer = null;

    const executeSearch = async () => {
        const query = searchInput.value.trim();
        const sort = sortSelect ? sortSelect.value : 'newest';

        if (loadingPill) loadingPill.hidden = false;
        if (errorBox) errorBox.hidden = true;

        try {
            const url = `/api/decks/public?q=${encodeURIComponent(query)}&sort=${encodeURIComponent(sort)}&page=1`;
            const response = await fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            if (!data.success) {
                throw new Error(data.message || 'Błąd wyszukiwania');
            }

            if (totalBadge) {
                totalBadge.textContent = `Zestawów: ${data.total ?? 0}`;
            }
            if (paginationNav) {
                paginationNav.hidden = (data.total_pages ?? 1) <= 1;
            }

            const decks = Array.isArray(data.decks) ? data.decks : [];
            if (decks.length === 0) {
                resultsContainer.innerHTML = '<article class="ms-card"><p class="ms-card-subtitle">Brak publicznych zestawów spełniających kryteria wyszukiwania.</p></article>';
                return;
            }

            resultsContainer.innerHTML = decks.map((deck) => {
                const descHtml = deck.description
                    ? `<p class="ms-card-subtitle">${escapeHtml(deck.description)}</p>`
                    : '';
                const studyFormHtml = isAuthenticated
                    ? `<form action="/decks/${Number(deck.id)}/study/start" method="POST">
                           <input type="hidden" name="csrf_token" value="${escapeHtml(csrfToken)}">
                           <button type="submit" class="btn btn-primary ms-btn-inline">Rozpocznij naukę</button>
                       </form>`
                    : '';

                return `
                    <article class="ms-card ms-discover-card">
                        <div class="ms-discover-card-top">
                            <div>
                                <h2 class="ms-card-title">
                                    <a href="/decks/${Number(deck.id)}" class="ms-deck-title-link">${escapeHtml(deck.title)}</a>
                                </h2>
                                <p class="ms-card-subtitle">Autor: ${escapeHtml(deck.author_username)} • ${Number(deck.flashcard_count || 0)} fiszek</p>
                            </div>
                            <span class="ms-pill ms-pill-mint">Publiczny</span>
                        </div>
                        ${descHtml}
                        <div class="ms-discover-card-actions">
                            <a href="/decks/${Number(deck.id)}" class="ms-btn-ghost ms-link-btn">Podgląd</a>
                            ${studyFormHtml}
                        </div>
                    </article>
                `;
            }).join('');
        } catch {
            if (errorBox) {
                errorBox.hidden = false;
                errorBox.textContent = 'Nie udało się pobrać publicznych zestawów.';
            }
        } finally {
            if (loadingPill) loadingPill.hidden = true;
        }
    };

    searchInput.addEventListener('input', () => {
        if (debounceTimer) clearTimeout(debounceTimer);
        debounceTimer = setTimeout(executeSearch, 300);
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', executeSearch);
    }
});
