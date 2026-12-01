/**
 * Deck Details & Flashcard Async Manager (KAN-53)
 * ES6 Module - Handles POST /api/decks/{id}/flashcards without page reload,
 * inline card edit/delete via Fetch API, deck edit toggle, and share link copy.
 */

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    const screen = document.querySelector('.ms-deck-detail-screen');
    if (!screen) return;

    const deckId = screen.getAttribute('data-deck-id');
    const feedback = document.getElementById('deck-detail-feedback');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const notify = (message, isError = false) => {
        if (!feedback) return;
        feedback.hidden = false;
        feedback.className = isError ? 'alert alert-danger' : 'alert alert-success';
        feedback.textContent = message;
    };

    // 1. Toggle deck edit panel
    const editDeckBtn = document.getElementById('toggle-edit-deck-btn');
    const cancelEditDeckBtn = document.getElementById('cancel-edit-deck-btn');
    const editDeckPanel = document.getElementById('edit-deck-panel');

    if (editDeckBtn && editDeckPanel) {
        editDeckBtn.addEventListener('click', () => {
            editDeckPanel.hidden = !editDeckPanel.hidden;
            editDeckBtn.setAttribute('aria-expanded', editDeckPanel.hidden ? 'false' : 'true');
        });
    }
    if (cancelEditDeckBtn && editDeckPanel) {
        cancelEditDeckBtn.addEventListener('click', () => {
            editDeckPanel.hidden = true;
        });
    }

    // 2. Share deck URL
    const shareBtn = document.getElementById('share-deck-btn');
    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            try {
                if (navigator.clipboard) {
                    await navigator.clipboard.writeText(window.location.href);
                    notify('Skopiowano link do zestawu do schowka.');
                }
            } catch {
                notify('Link zestawu: ' + window.location.pathname);
            }
        });
    }

    // 3. Toggle add flashcard form & async POST /api/decks/{id}/flashcards
    const toggleAddCardBtn = document.getElementById('toggle-add-card-btn');
    const cancelAddCardBtn = document.getElementById('cancel-add-card-btn');
    const addCardPanel = document.getElementById('add-flashcard-panel');
    const addCardForm = document.getElementById('add-flashcard-form');
    const cardsList = document.getElementById('flashcards-list-container');

    if (toggleAddCardBtn && addCardPanel) {
        toggleAddCardBtn.addEventListener('click', () => {
            addCardPanel.hidden = !addCardPanel.hidden;
            toggleAddCardBtn.setAttribute('aria-expanded', addCardPanel.hidden ? 'false' : 'true');
        });
    }
    if (cancelAddCardBtn && addCardPanel) {
        cancelAddCardBtn.addEventListener('click', () => {
            addCardPanel.hidden = true;
        });
    }

    if (addCardForm && deckId && cardsList) {
        addCardForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const frontInput = document.getElementById('new-card-front');
            const backInput = document.getElementById('new-card-back');
            const hintInput = document.getElementById('new-card-hint');
            const submitBtn = document.getElementById('submit-new-card-btn');

            const front = frontInput ? frontInput.value.trim() : '';
            const back = backInput ? backInput.value.trim() : '';
            const hint = hintInput ? hintInput.value.trim() : '';

            if (!front || !back) {
                notify('Wprowadź pytanie (przód) oraz odpowiedź (tył) fiszki.', true);
                return;
            }

            if (submitBtn) submitBtn.disabled = true;

            try {
                const response = await fetch(`/api/decks/${deckId}/flashcards`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ front, back, hint }),
                });

                const result = await response.json();
                if (!response.ok || !result.success) {
                    notify(result.message || 'Nie udało się dodać fiszki.', true);
                    return;
                }

                const card = result.flashcard;
                const emptyMsg = document.getElementById('empty-flashcards-msg');
                if (emptyMsg) emptyMsg.remove();

                const article = document.createElement('article');
                article.className = 'ms-flashcard-item';
                article.dataset.cardId = String(card.id);
                article.innerHTML = `
                    <div class="ms-flashcard-top">
                        <span class="ms-card-tag-pill">${escapeHtml(card.hint || 'Fiszka')}</span>
                        <span class="ms-card-status ms-card-status-due">
                            <img src="/images/figma/deck-detail/icon-due-bell.svg" alt="" width="11" height="13">
                            <span>Na dziś</span>
                        </span>
                    </div>
                    <div class="ms-flashcard-qa">
                        <p class="ms-qa-label">PYTANIE:</p>
                        <p class="ms-qa-question" data-card-front>${escapeHtml(card.front)}</p>
                    </div>
                    <div class="ms-flashcard-answer-box">
                        <p class="ms-qa-label">ODPOWIEDŹ:</p>
                        <p class="ms-qa-answer" data-card-back>${escapeHtml(card.back)}</p>
                    </div>
                `;
                cardsList.prepend(article);

                const totalMetric = document.getElementById('metric-total-cards');
                if (totalMetric) {
                    totalMetric.textContent = String(Number(totalMetric.textContent || '0') + 1);
                }

                addCardForm.reset();
                if (addCardPanel) addCardPanel.hidden = true;
                notify(result.message || 'Fiszka została dodana bez przeładowania strony.');
            } catch {
                notify('Wystąpił błąd sieci podczas zapisu fiszki.', true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    // 4. Toggle inline flashcard editors
    document.querySelectorAll('[data-toggle-card-edit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const cardId = btn.getAttribute('data-toggle-card-edit');
            const editor = cardId ? document.getElementById(`card-editor-${cardId}`) : null;
            if (editor) {
                editor.hidden = !editor.hidden;
            }
        });
    });

    // 5. Async DELETE flashcard
    document.querySelectorAll('.ms-card-delete-form[data-delete-card-id]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const cardId = form.getAttribute('data-delete-card-id');
            if (!deckId || !cardId) return;

            try {
                const response = await fetch(`/api/decks/${deckId}/flashcards/${cardId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    notify(result.message || 'Nie udało się usunąć fiszki.', true);
                    return;
                }

                const cardEl = form.closest('.ms-flashcard-item');
                if (cardEl) cardEl.remove();
                notify(result.message || 'Fiszka została usunięta.');
            } catch {
                notify('Błąd połączenia przy usuwaniu fiszki.', true);
            }
        });
    });
});
