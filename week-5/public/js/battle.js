'use strict';

let currentBattleId = null;

function initBattle() {
    loadCombatants();
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('combatant-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = {
            name: document.getElementById('comb-name').value,
            max_hp: parseInt(document.getElementById('comb-hp').value),
            type: document.getElementById('comb-type').value,
            speed: parseInt(document.getElementById('comb-speed').value) || 30,
        };
        await apiFetch('/api/combatants', { method: 'POST', body: JSON.stringify(data) });
        e.target.reset();
        loadCombatants();
    });

    document.getElementById('battle-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const name = document.getElementById('battle-name').value;
        const checks = document.querySelectorAll('#battle-combatant-list input:checked');
        const combatants = Array.from(checks).map(c => ({
            combatant_id: parseInt(c.value),
            initiative: parseInt(c.dataset.init || Math.floor(Math.random() * 20 + 1)),
        }));
        if (!combatants.length) return;

        const res = await apiFetch('/api/battles', { method: 'POST', body: JSON.stringify({ name, combatants }) });
        if (res.success) {
            currentBattleId = res.data.id;
            renderBattle(res.data);
        }
    });
});

async function loadCombatants() {
    const res = await apiFetch('/api/combatants');
    const el = document.getElementById('battle-combatant-list');
    if (res.success && res.data.length) {
        el.innerHTML = res.data.map(c =>
            `<label><input type="checkbox" value="${c.id}" data-init="${Math.floor(Math.random()*20+1)}"> ${c.name} (${c.type}, HP:${c.max_hp})</label><br>`
        ).join('');
    } else {
        el.innerHTML = '<em>No combatants registered</em>';
    }
}

function renderBattle(b) {
    const el = document.getElementById('battle-state');
    if (!b) { el.innerHTML = ''; return; }

    let html = `<h3>${b.name} — Round ${b.round_number}</h3>`;
    if (b.ended_at) html += `<p><strong>Ended:</strong> ${b.ended_at}</p>`;

    html += '<table style="width:100%;border-collapse:collapse;margin:0.5rem 0"><tr><th>Name</th><th>HP</th><th>Init</th><th>Actions</th></tr>';
    b.combatants.forEach((c, i) => {
        const active = i === b.current_turn ? ' style="background:var(--bg-parchment)"' : '';
        const dead = parseInt(c.current_hp) <= 0 ? ' 💀' : '';
        html += `<tr${active}><td>${c.name}${dead}</td><td>${c.current_hp}/${c.max_hp}</td><td>${c.initiative}</td>`;
        html += `<td><button onclick="doDamage(${c.combatant_id})">-HP</button> <button onclick="doHeal(${c.combatant_id})">+HP</button></td></tr>`;
    });
    html += '</table>';

    if (!b.ended_at) {
        html += `<button onclick="advanceTurn()">Next Turn</button> <button onclick="endBattle()">End Battle</button>`;
    }
    el.innerHTML = html;
}

async function advanceTurn() {
    const res = await apiFetch(`/api/battles/${currentBattleId}/turn`, { method: 'POST' });
    if (res.success) renderBattle(res.data);
}

async function doDamage(cid) {
    const amount = parseInt(prompt('Damage amount:') || '0');
    if (amount <= 0) return;
    const res = await apiFetch(`/api/battles/${currentBattleId}/damage`, { method: 'POST', body: JSON.stringify({ combatant_id: cid, amount }) });
    if (res.success) renderBattle(res.data);
}

async function doHeal(cid) {
    const amount = parseInt(prompt('Heal amount:') || '0');
    if (amount <= 0) return;
    const res = await apiFetch(`/api/battles/${currentBattleId}/heal`, { method: 'POST', body: JSON.stringify({ combatant_id: cid, amount }) });
    if (res.success) renderBattle(res.data);
}

async function endBattle() {
    const res = await apiFetch(`/api/battles/${currentBattleId}/end`, { method: 'POST' });
    if (res.success) renderBattle(res.data);
}
