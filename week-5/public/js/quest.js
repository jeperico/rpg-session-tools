'use strict';

function initQuest() {
    loadQuests();
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('quest-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = {
            title: document.getElementById('quest-title').value,
            description: document.getElementById('quest-desc').value,
            reward_gold: parseInt(document.getElementById('quest-gold').value),
            danger_level: document.getElementById('quest-danger').value,
            location: document.getElementById('quest-location').value,
        };
        const res = await apiFetch('/api/quests', { method: 'POST', body: JSON.stringify(data) });
        if (res.success) { e.target.reset(); loadQuests(); }
    });

    document.getElementById('quest-resolve-btn').addEventListener('click', async () => {
        const rune = document.getElementById('quest-rune-input').value.trim();
        if (!rune) return;
        const res = await apiFetch(`/api/quests/${rune}`);
        const el = document.getElementById('quest-list');
        if (res.success) {
            el.innerHTML = renderQuestCard(res.data);
        } else {
            el.innerHTML = `<span class="error">${res.error}</span>`;
        }
    });
});

async function loadQuests() {
    const res = await apiFetch('/api/quests');
    const el = document.getElementById('quest-list');
    if (res.success && res.data.length) {
        el.innerHTML = res.data.map(renderQuestCard).join('');
    } else {
        el.innerHTML = '<em>No quests yet</em>';
    }
}

function renderQuestCard(q) {
    return `<div class="quest-card">
        <strong>${q.title}</strong> <span class="badge">${q.danger_level}</span>
        <br><small>Rune: ${q.rune_code} | ${q.reward_gold}g | ${q.location}</small>
        <br><small>${q.description}</small>
        <br><button onclick="deleteQuest('${q.rune_code}')">Delete</button>
    </div>`;
}

async function deleteQuest(rune) {
    await apiFetch(`/api/quests/${rune}`, { method: 'DELETE' });
    loadQuests();
}
