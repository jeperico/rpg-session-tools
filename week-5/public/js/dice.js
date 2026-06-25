'use strict';

function initDice() {
    loadDiceHistory();
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('dice-roll-btn').addEventListener('click', async () => {
        const notation = document.getElementById('dice-notation').value.trim();
        if (!notation) return;

        const res = await apiFetch('/api/dice/roll', { method: 'POST', body: JSON.stringify({ notation }) });
        const box = document.getElementById('dice-result');

        if (res.success) {
            const d = res.data;
            const emoji = d.results.map(r => r === 1 ? '💀' : r === d.results.length ? '🎯' : '🎲').join(' ');
            box.innerHTML = `<strong>${d.formatted}</strong><br>${emoji}`;
            loadDiceHistory();
        } else {
            box.innerHTML = `<span class="error">${res.error}</span>`;
        }
    });
});

async function loadDiceHistory() {
    const res = await apiFetch('/api/dice/history');
    const el = document.getElementById('dice-history');
    if (res.success && res.data.length) {
        el.innerHTML = res.data.map(r =>
            `<div class="quest-card"><strong>${r.notation}</strong> → [${r.results.join(', ')}] = ${r.total} <small>${r.created_at}</small></div>`
        ).join('');
    } else {
        el.innerHTML = '<em>No rolls yet</em>';
    }
}
