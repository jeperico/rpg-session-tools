'use strict';

function initTimeline() {
    loadEvents();
    loadCriticalPath();
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('event-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = {
            title: document.getElementById('evt-title').value,
            description: document.getElementById('evt-desc').value,
            goal: document.getElementById('evt-goal').value,
            conflict: document.getElementById('evt-conflict').value,
            cliffhanger: document.getElementById('evt-cliffhanger').value,
            type: document.getElementById('evt-type').value,
            scheduled_at: document.getElementById('evt-scheduled').value || null,
        };
        const res = await apiFetch('/api/events', { method: 'POST', body: JSON.stringify(data) });
        if (res.success) { e.target.reset(); loadEvents(); }
    });
});

async function loadEvents() {
    const res = await apiFetch('/api/events');
    const el = document.getElementById('event-list');
    if (res.success && res.data.length) {
        el.innerHTML = res.data.map(renderEventCard).join('');
    } else {
        el.innerHTML = '<em>No events yet</em>';
    }
}

async function loadCriticalPath() {
    const res = await apiFetch('/api/timeline/critical-path');
    const el = document.getElementById('critical-path');
    if (res.success && res.data.length) {
        el.innerHTML = res.data.map(e => `<div class="event-card"><strong>${e.title}</strong> [${e.status}]</div>`).join('');
    } else {
        el.innerHTML = '<em>No blockers</em>';
    }
}

function renderEventCard(e) {
    const badgeClass = e.status === 'Active' ? 'badge-active' : e.status === 'Cancelled' ? 'badge-cancelled' : e.status === 'Resolved' ? 'badge-resolved' : '';
    let html = `<div class="event-card">
        <strong>${e.title}</strong> <span class="badge ${badgeClass}">${e.status}</span> <span class="badge">${e.type}</span>
        <br><small>${e.description || ''}</small>`;
    if (e.scheduled_at) html += `<br><small>📅 ${e.scheduled_at}</small>`;

    // Status transition buttons
    if (e.status === 'Planned') {
        html += ` <button onclick="changeEventStatus(${e.id},'Active')">Activate</button>`;
        html += ` <button onclick="changeEventStatus(${e.id},'Cancelled')">Cancel</button>`;
    } else if (e.status === 'Active') {
        html += ` <button onclick="changeEventStatus(${e.id},'Resolved')">Resolve</button>`;
        html += ` <button onclick="changeEventStatus(${e.id},'Cancelled')">Cancel</button>`;
    }
    html += `</div>`;
    return html;
}

async function changeEventStatus(id, status) {
    await apiFetch(`/api/events/${id}/status`, { method: 'PATCH', body: JSON.stringify({ status }) });
    loadEvents();
    loadCriticalPath();
}
