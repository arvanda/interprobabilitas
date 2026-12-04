import { apiRequest, getApiBaseUrl, getToken, setToken } from './api.js';

const state = {
  health: null,
  user: null,
  authTab: 'login',
  characters: [],
  conversations: [],
  activeConversation: null,
  editingCharacterId: null,
  notice: null,
};

function setNotice(type, text) {
  state.notice = { type, text };
  render();
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function checkHealth() {
  try {
    const res = await apiRequest('/health');
    state.health = { ok: true, label: `API OK (${res.service})` };
  } catch (err) {
    state.health = { ok: false, label: `API Offline: ${err.message}` };
  }
  render();
}

async function loadSessionData() {
  if (!getToken()) {
    state.user = null;
    state.characters = [];
    state.conversations = [];
    state.activeConversation = null;
    render();
    return;
  }

  try {
    const [meRes, charRes, convRes] = await Promise.all([
      apiRequest('/auth/me'),
      apiRequest('/characters'),
      apiRequest('/conversations'),
    ]);
    state.user = meRes.user;
    state.characters = charRes.data || [];
    state.conversations = convRes.data || [];

    if (state.activeConversation) {
      const stillExists = state.conversations.find((c) => c.id === state.activeConversation.id);
      if (stillExists) {
        const detail = await apiRequest(`/conversations/${stillExists.id}`);
        state.activeConversation = detail.data;
      } else {
        state.activeConversation = null;
      }
    }
  } catch (err) {
    if (err.status === 401) {
      setToken('');
      state.user = null;
      setNotice('error', 'Token tidak valid atau kedaluwarsa (401). Silakan login ulang.');
      return;
    }
    setNotice('error', err.message);
  }
  render();
}

async function openConversation(id) {
  try {
    const detail = await apiRequest(`/conversations/${id}`);
    state.activeConversation = detail.data;
    render();
    const box = document.getElementById('chat-box');
    if (box) box.scrollTop = box.scrollHeight;
  } catch (err) {
    setNotice('error', err.message);
  }
}

function renderAuthCard() {
  if (state.user) {
    return `
      <div class="card">
        <h2>Akun &amp; Bearer Token</h2>
        <div class="stack">
          <div>
            <strong>${escapeHtml(state.user.name)}</strong>
            <div class="meta">${escapeHtml(state.user.email)}</div>
          </div>
          <div class="meta">Token tersimpan di browser &amp; dikirim via header <code>Authorization: Bearer</code>.</div>
          <button id="btn-logout" class="danger">Logout (Revoke Token)</button>
        </div>
      </div>
    `;
  }

  const isLogin = state.authTab === 'login';
  return `
    <div class="card">
      <h2>Autentikasi REST API</h2>
      <div class="tabs">
        <button id="tab-login" class="secondary ${isLogin ? 'active-tab' : ''}">Login</button>
        <button id="tab-register" class="secondary ${!isLogin ? 'active-tab' : ''}">Register</button>
      </div>
      ${
        isLogin
          ? `
            <form id="form-login" class="stack">
              <div>
                <label>Email</label>
                <input name="email" type="email" required value="demo@example.com" />
              </div>
              <div>
                <label>Password</label>
                <input name="password" type="password" required value="password123" />
              </div>
              <button type="submit">Login &amp; Ambil Token</button>
              <div class="meta">Akun seeder default: demo@example.com / password123</div>
            </form>
          `
          : `
            <form id="form-register" class="stack">
              <div>
                <label>Nama</label>
                <input name="name" type="text" required minlength="2" placeholder="Nama lengkap" />
              </div>
              <div>
                <label>Email</label>
                <input name="email" type="email" required placeholder="user@example.com" />
              </div>
              <div>
                <label>Password (min 8 karakter)</label>
                <input name="password" type="password" required minlength="8" />
              </div>
              <div>
                <label>Konfirmasi Password</label>
                <input name="password_confirmation" type="password" required minlength="8" />
              </div>
              <button type="submit">Register Akun Baru</button>
            </form>
          `
      }
    </div>
  `;
}

function renderCharactersCard() {
  if (!state.user) return '';

  const editingChar = state.characters.find((c) => c.id === state.editingCharacterId);

  return `
    <div class="card">
      <h2>${editingChar ? 'Edit Karakter AI' : 'Karakter Tutor Bahasa (CRUD)'}</h2>
      <form id="form-character" class="stack">
        <div>
          <label>Nama Karakter</label>
          <input name="name" required value="${escapeHtml(editingChar?.name || '')}" placeholder="Contoh: Sora Sensei" />
        </div>
        <div class="row">
          <div style="flex:1">
            <label>Bahasa Target</label>
            <select name="target_language">
              ${['en', 'ja', 'ko', 'id', 'es', 'fr']
                .map(
                  (lang) =>
                    `<option value="${lang}" ${editingChar?.target_language === lang ? 'selected' : ''}>${lang.toUpperCase()}</option>`
                )
                .join('')}
            </select>
          </div>
          <div style="flex:1">
            <label>Level</label>
            <select name="proficiency_level">
              ${['beginner', 'intermediate', 'advanced']
                .map(
                  (lvl) =>
                    `<option value="${lvl}" ${editingChar?.proficiency_level === lvl ? 'selected' : ''}>${lvl}</option>`
                )
                .join('')}
            </select>
          </div>
          <div style="width:72px">
            <label>Emoji</label>
            <input name="avatar_emoji" value="${escapeHtml(editingChar?.avatar_emoji || '🤖')}" />
          </div>
        </div>
        <div>
          <label>Persona Prompt (min 10 karakter)</label>
          <textarea name="persona_prompt" required placeholder="Deskripsi gaya mengajar karakter...">${escapeHtml(
            editingChar?.persona_prompt || ''
          )}</textarea>
        </div>
        <div>
          <label>Greeting Awal (opsional)</label>
          <input name="greeting_message" value="${escapeHtml(editingChar?.greeting_message || '')}" placeholder="Kalimat sapaan pembuka" />
        </div>
        <div class="row">
          <button type="submit">${editingChar ? 'Simpan Perubahan' : 'Tambah Karakter'}</button>
          ${editingChar ? '<button type="button" id="btn-cancel-char" class="secondary">Batal</button>' : ''}
        </div>
      </form>

      <div class="stack" style="margin-top:14px;">
        ${
          state.characters.length === 0
            ? '<div class="meta">Belum ada karakter. Buat karakter pertama di atas.</div>'
            : state.characters
                .map(
                  (char) => `
                  <div class="list-item">
                    <div class="row-between">
                      <strong>${escapeHtml(char.avatar_emoji)} ${escapeHtml(char.name)}</strong>
                      <span class="meta">${escapeHtml(char.target_language.toUpperCase())} · ${escapeHtml(char.proficiency_level)}</span>
                    </div>
                    <div class="meta">${escapeHtml(char.persona_prompt)}</div>
                    <div class="row">
                      <button class="small secondary btn-edit-char" data-id="${char.id}">Edit</button>
                      <button class="small danger btn-del-char" data-id="${char.id}">Hapus</button>
                    </div>
                  </div>
                `
                )
                .join('')
        }
      </div>
    </div>
  `;
}

function renderConversationsPanel() {
  if (!state.user) {
    return `
      <div class="card">
        <h2>Percakapan Karakter AI</h2>
        <div class="meta">Silakan login terlebih dahulu di panel kiri untuk mengakses endpoint terproteksi <code>/api/characters</code> dan <code>/api/conversations</code>.</div>
      </div>
    `;
  }

  const charOptions = state.characters
    .map((c) => `<option value="${c.id}">${escapeHtml(c.avatar_emoji)} ${escapeHtml(c.name)} (${escapeHtml(c.target_language)})</option>`)
    .join('');

  const active = state.activeConversation;
  const messagesHtml = active
    ? (active.messages || [])
        .map(
          (m) => `
          <div class="msg ${m.sender_role === 'user' ? 'user' : 'assistant'}">
            <div>${escapeHtml(m.content)}</div>
            ${m.feedback_note ? `<div class="msg-feedback">💡 ${escapeHtml(m.feedback_note)}</div>` : ''}
          </div>
        `
        )
        .join('')
    : '<div class="meta">Pilih atau buat sesi percakapan untuk mulai berlatih.</div>';

  return `
    <div class="card">
      <h2>Buat Sesi Percakapan Baru</h2>
      ${
        state.characters.length === 0
          ? '<div class="meta">Buat minimal 1 karakter di panel kiri sebelum memulai percakapan.</div>'
          : `
            <form id="form-conversation" class="row" style="flex-wrap:wrap;">
              <select name="character_id" style="flex:1;min-width:180px;">${charOptions}</select>
              <input name="title" required placeholder="Judul percakapan (mis. Latihan Perkenalan)" style="flex:1;min-width:180px;" />
              <input name="language_focus" placeholder="Fokus topik (opsional)" style="flex:1;min-width:150px;" />
              <button type="submit">Mulai Sesi</button>
            </form>
          `
      }
    </div>

    <div class="card">
      <h2>Daftar Percakapan (${state.conversations.length})</h2>
      <div class="stack">
        ${
          state.conversations.length === 0
            ? '<div class="meta">Belum ada percakapan.</div>'
            : state.conversations
                .map(
                  (conv) => `
                  <div class="list-item ${active?.id === conv.id ? 'active' : ''}">
                    <div class="row-between">
                      <div>
                        <strong>${escapeHtml(conv.character?.avatar_emoji || '💬')} ${escapeHtml(conv.title)}</strong>
                        <div class="meta">Karakter: ${escapeHtml(conv.character?.name || '-')} · Fokus: ${escapeHtml(
                    conv.language_focus || 'umum'
                  )}</div>
                      </div>
                      <div class="row">
                        <button class="small btn-open-conv" data-id="${conv.id}">Buka</button>
                        <button class="small secondary btn-rename-conv" data-id="${conv.id}" data-title="${escapeHtml(conv.title)}">Rename</button>
                        <button class="small danger btn-del-conv" data-id="${conv.id}">Hapus</button>
                      </div>
                    </div>
                  </div>
                `
                )
                .join('')
        }
      </div>
    </div>

    ${
      active
        ? `
        <div class="card">
          <div class="row-between" style="margin-bottom:10px;">
            <h2 style="margin:0;border:none;padding:0;">${escapeHtml(active.character?.avatar_emoji || '🤖')} ${escapeHtml(active.title)}</h2>
            <span class="meta">${escapeHtml(active.character?.name || '')} (${escapeHtml(active.character?.target_language?.toUpperCase() || '')})</span>
          </div>
          <div id="chat-box" class="chat-box">${messagesHtml}</div>
          <form id="form-message" class="row">
            <input name="content" required placeholder="Tulis kalimat latihan dalam bahasa target..." autocomplete="off" />
            <button type="submit">Kirim</button>
          </form>
        </div>
      `
        : ''
    }
  `;
}

function render() {
  const healthBadge = state.health
    ? `<span class="badge ${state.health.ok ? 'ok' : 'err'}">${escapeHtml(state.health.label)}</span>`
    : '<span class="badge">Memeriksa API...</span>';

  const noticeHtml = state.notice
    ? `<div class="alert ${state.notice.type}">${escapeHtml(state.notice.text)}</div>`
    : '';

  document.getElementById('app').innerHTML = `
    <div class="container">
      <div class="header">
        <div>
          <h1>AI Language Character Client</h1>
          <p class="subtitle">Frontend Client (Port 5173) &harr; Laravel REST API (<code>${escapeHtml(getApiBaseUrl())}</code>)</p>
        </div>
        <div class="status-bar">
          ${healthBadge}
          <button id="btn-health" class="secondary small">Cek Koneksi API</button>
        </div>
      </div>

      ${noticeHtml}

      <div class="grid">
        <div>
          ${renderAuthCard()}
          ${renderCharactersCard()}
        </div>
        <div>
          ${renderConversationsPanel()}
        </div>
      </div>
    </div>
  `;

  bindEvents();
}

function bindEvents() {
  document.getElementById('btn-health')?.addEventListener('click', checkHealth);

  document.getElementById('tab-login')?.addEventListener('click', () => {
    state.authTab = 'login';
    render();
  });

  document.getElementById('tab-register')?.addEventListener('click', () => {
    state.authTab = 'register';
    render();
  });

  document.getElementById('form-login')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = new FormData(e.target);
    try {
      const res = await apiRequest('/auth/login', {
        method: 'POST',
        body: JSON.stringify(Object.fromEntries(form.entries())),
      });
      setToken(res.access_token);
      setNotice('success', 'Login berhasil. Bearer token aktif.');
      await loadSessionData();
    } catch (err) {
      setNotice('error', err.message);
    }
  });

  document.getElementById('form-register')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = new FormData(e.target);
    try {
      const res = await apiRequest('/auth/register', {
        method: 'POST',
        body: JSON.stringify(Object.fromEntries(form.entries())),
      });
      setToken(res.access_token);
      setNotice('success', 'Registrasi berhasil & token langsung aktif.');
      await loadSessionData();
    } catch (err) {
      setNotice('error', err.message);
    }
  });

  document.getElementById('btn-logout')?.addEventListener('click', async () => {
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
    } catch {
      // ignore if token already expired
    }
    setToken('');
    state.user = null;
    state.characters = [];
    state.conversations = [];
    state.activeConversation = null;
    setNotice('success', 'Logout berhasil. Token dicabut.');
  });

  document.getElementById('form-character')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    try {
      if (state.editingCharacterId) {
        await apiRequest(`/characters/${state.editingCharacterId}`, {
          method: 'PUT',
          body: JSON.stringify(payload),
        });
        state.editingCharacterId = null;
        setNotice('success', 'Karakter berhasil diperbarui.');
      } else {
        await apiRequest('/characters', {
          method: 'POST',
          body: JSON.stringify(payload),
        });
        setNotice('success', 'Karakter berhasil dibuat.');
      }
      await loadSessionData();
    } catch (err) {
      setNotice('error', err.message);
    }
  });

  document.getElementById('btn-cancel-char')?.addEventListener('click', () => {
    state.editingCharacterId = null;
    render();
  });

  document.querySelectorAll('.btn-edit-char').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.editingCharacterId = Number(btn.dataset.id);
      render();
    });
  });

  document.querySelectorAll('.btn-del-char').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await apiRequest(`/characters/${btn.dataset.id}`, { method: 'DELETE' });
        setNotice('success', 'Karakter dihapus.');
        await loadSessionData();
      } catch (err) {
        setNotice('error', err.message);
      }
    });
  });

  document.getElementById('form-conversation')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = Object.fromEntries(new FormData(e.target).entries());
    payload.character_id = Number(payload.character_id);
    try {
      const res = await apiRequest('/conversations', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      state.activeConversation = res.data;
      setNotice('success', 'Percakapan dibuat.');
      await loadSessionData();
    } catch (err) {
      setNotice('error', err.message);
    }
  });

  document.querySelectorAll('.btn-open-conv').forEach((btn) => {
    btn.addEventListener('click', () => openConversation(Number(btn.dataset.id)));
  });

  document.querySelectorAll('.btn-rename-conv').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const nextTitle = window.prompt('Judul baru percakapan:', btn.dataset.title || '');
      if (!nextTitle || !nextTitle.trim()) return;
      try {
        await apiRequest(`/conversations/${btn.dataset.id}`, {
          method: 'PATCH',
          body: JSON.stringify({ title: nextTitle.trim() }),
        });
        setNotice('success', 'Judul percakapan diperbarui.');
        await loadSessionData();
      } catch (err) {
        setNotice('error', err.message);
      }
    });
  });

  document.querySelectorAll('.btn-del-conv').forEach((btn) => {
    btn.addEventListener('click', async () => {
      try {
        await apiRequest(`/conversations/${btn.dataset.id}`, { method: 'DELETE' });
        if (state.activeConversation?.id === Number(btn.dataset.id)) {
          state.activeConversation = null;
        }
        setNotice('success', 'Percakapan dihapus.');
        await loadSessionData();
      } catch (err) {
        setNotice('error', err.message);
      }
    });
  });

  document.getElementById('form-message')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = e.target.querySelector('input[name="content"]');
    const content = input.value;
    if (!state.activeConversation) return;
    try {
      await apiRequest(`/conversations/${state.activeConversation.id}/messages`, {
        method: 'POST',
        body: JSON.stringify({ content }),
      });
      input.value = '';
      await openConversation(state.activeConversation.id);
    } catch (err) {
      setNotice('error', err.message);
    }
  });
}

render();
checkHealth();
loadSessionData();
