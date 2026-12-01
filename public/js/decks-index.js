/**
 * My Decks View Module (KAN-52)
 * ES6 Module - New deck panel toggle, live card filter, and options dropdowns
 */

document.addEventListener('DOMContentLoaded', () => {
    const newDeckBtn = document.getElementById('toggle-new-deck-btn');
    const cancelNewDeckBtn = document.getElementById('cancel-new-deck-btn');
    const newDeckPanel = document.getElementById('new-deck-panel');
    const titleInput = document.getElementById('new-deck-title');

    const togglePanel = (open) => {
        if (!newDeckPanel) return;
        const shouldOpen = typeof open === 'boolean' ? open : newDeckPanel.hidden;
        newDeckPanel.hidden = !shouldOpen;
        if (newDeckBtn) {
            newDeckBtn.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
        }
        if (shouldOpen && titleInput) {
            titleInput.focus();
        }
    };

    if (newDeckBtn) {
        newDeckBtn.addEventListener('click', () => togglePanel());
    }
    if (cancelNewDeckBtn) {
        cancelNewDeckBtn.addEventListener('click', () => togglePanel(false));
    }
    document.querySelectorAll('[data-open-new-deck]').forEach((btn) => {
        btn.addEventListener('click', () => togglePanel(true));
    });

    // Live instant filter on rendered deck cards
    const searchInput = document.getElementById('my-decks-search');
    const deckCards = document.querySelectorAll('.ms-deck-card[data-deck-title]');
    if (searchInput && deckCards.length > 0) {
        searchInput.addEventListener('input', () => {
            const needle = searchInput.value.trim().toLowerCase();
            deckCards.forEach((card) => {
                const haystack = card.getAttribute('data-deck-title') || '';
                card.hidden = needle !== '' && !haystack.includes(needle);
            });
        });
    }

    // Kebab context menus
    document.querySelectorAll('[data-deck-menu-toggle]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = btn.getAttribute('data-deck-menu-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) return;

            const wasHidden = menu.hidden;
            document.querySelectorAll('.ms-deck-dropdown').forEach((m) => {
                m.hidden = true;
            });
            menu.hidden = !wasHidden;
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.ms-deck-dropdown').forEach((m) => {
            m.hidden = true;
        });
    });
});
