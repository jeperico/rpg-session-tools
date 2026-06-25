'use strict';

async function apiFetch(url, options = {}) {
    const token = localStorage.getItem('gm_token');
    const headers = options.headers || {};
    if (token) headers['Authorization'] = 'Bearer ' + token;
    if (options.body) headers['Content-Type'] = 'application/json';

    const res = await fetch(url, { ...options, headers });
    return res.json();
}

function showApp() {
    document.getElementById('auth-overlay').classList.add('hidden');
    document.getElementById('main-content').classList.remove('hidden');
    document.getElementById('logout-btn').classList.remove('hidden');
}

function showAuth() {
    document.getElementById('auth-overlay').classList.remove('hidden');
    document.getElementById('main-content').classList.add('hidden');
    document.getElementById('logout-btn').classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    if (localStorage.getItem('gm_token')) {
        showApp();
        if (typeof initDice === 'function') initDice();
        if (typeof initBattle === 'function') initBattle();
        if (typeof initQuest === 'function') initQuest();
        if (typeof initTimeline === 'function') initTimeline();
    }

    document.getElementById('login-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const username = document.getElementById('auth-username').value;
        const password = document.getElementById('auth-password').value;
        const res = await apiFetch('/api/login', { method: 'POST', body: JSON.stringify({ username, password }) });
        if (res.success) {
            localStorage.setItem('gm_token', res.data.token);
            showApp();
            if (typeof initDice === 'function') initDice();
            if (typeof initBattle === 'function') initBattle();
            if (typeof initQuest === 'function') initQuest();
            if (typeof initTimeline === 'function') initTimeline();
        } else {
            const err = document.getElementById('auth-error');
            err.textContent = res.error;
            err.classList.remove('hidden');
        }
    });

    document.getElementById('register-btn').addEventListener('click', async () => {
        const username = document.getElementById('auth-username').value;
        const password = document.getElementById('auth-password').value;
        const res = await apiFetch('/api/register', { method: 'POST', body: JSON.stringify({ username, password }) });
        if (res.success) {
            // Auto-login after register
            const loginRes = await apiFetch('/api/login', { method: 'POST', body: JSON.stringify({ username, password }) });
            if (loginRes.success) {
                localStorage.setItem('gm_token', loginRes.data.token);
                showApp();
                if (typeof initDice === 'function') initDice();
                if (typeof initBattle === 'function') initBattle();
                if (typeof initQuest === 'function') initQuest();
                if (typeof initTimeline === 'function') initTimeline();
            }
        } else {
            const err = document.getElementById('auth-error');
            err.textContent = res.error;
            err.classList.remove('hidden');
        }
    });

    document.getElementById('logout-btn').addEventListener('click', () => {
        localStorage.removeItem('gm_token');
        showAuth();
    });

    // Tab navigation
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(tc => tc.classList.add('hidden'));
            tab.classList.add('active');
            document.getElementById('tab-' + tab.dataset.tab).classList.remove('hidden');
        });
    });
});
