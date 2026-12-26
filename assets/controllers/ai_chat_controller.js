import { Controller } from '@hotwired/stimulus';

/**
 * StageConnect AI Chat — Module JS
 * Chargé via AssetMapper (import depuis app.js).
 * Toutes les fonctions appelées depuis onclick="" sont exposées sur window.
 */

// =========================================================================
// État global du chatbot
// =========================================================================
let scAiIsOpen = false;
let scAiConversationId = null;
let scAiIsLoading = false;
let scAiLastMessageTime = 0;
let scAiInputListenersAttached = false;

// =========================================================================
// Références DOM
// =========================================================================
function els() {
    return {
        fab:        document.getElementById('sc-ai-fab'),
        fabIcon:    document.getElementById('sc-ai-fab-icon'),
        fabClose:   document.getElementById('sc-ai-fab-close'),
        fabPulse:   document.getElementById('sc-ai-fab-pulse'),
        win:        document.getElementById('sc-ai-window'),
        messages:   document.getElementById('sc-ai-messages'),
        input:      document.getElementById('sc-ai-input'),
        sendBtn:    document.getElementById('sc-ai-send-btn'),
        typing:     document.getElementById('sc-ai-typing'),
        statusDot:  document.getElementById('sc-ai-status-dot'),
        statusText: document.getElementById('sc-ai-status-text'),
        charCount:  document.getElementById('sc-ai-char-count'),
        suggestions:document.getElementById('sc-ai-suggestions'),
        welcomeMsg: document.getElementById('sc-ai-welcome-msg'),
    };
}

// =========================================================================
// TOGGLE — exposé sur window pour onclick=""
// =========================================================================
function scAiToggle() {
    const e = els();
    if (!e.win || !e.fab) return;

    scAiIsOpen = !scAiIsOpen;

    if (scAiIsOpen) {
        // Afficher la fenêtre
        e.win.style.display = 'flex';
        e.win.style.flexDirection = 'column';
        // Rejouer l'animation
        e.win.style.animation = 'none';
        // eslint-disable-next-line no-unused-expressions
        e.win.offsetHeight; // force reflow
        e.win.style.animation = 'sc-ai-open-anim 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards';

        // Changer l'icône FAB
        if (e.fabIcon)  e.fabIcon.style.display = 'none';
        if (e.fabClose) e.fabClose.style.display = 'flex';
        if (e.fabPulse) e.fabPulse.style.display = 'none';

        e.fab.setAttribute('aria-expanded', 'true');
        e.win.setAttribute('aria-hidden', 'false');

        // Focus input
        setTimeout(() => { if (e.input) e.input.focus(); }, 320);
        scrollToBottom();
    } else {
        e.win.style.display = 'none';

        if (e.fabIcon)  e.fabIcon.style.display = 'flex';
        if (e.fabClose) e.fabClose.style.display = 'none';
        if (e.fabPulse) e.fabPulse.style.display = 'block';

        e.fab.setAttribute('aria-expanded', 'false');
        e.win.setAttribute('aria-hidden', 'true');
    }
}

// =========================================================================
// NOUVELLE CONVERSATION — exposé sur window
// =========================================================================
function scAiNewChat() {
    const e = els();
    if (!e.messages) return;

    scAiConversationId = null;

    // Supprimer tous les messages ajoutés dynamiquement
    const toRemove = e.messages.querySelectorAll('.sc-ai-msg:not(#sc-ai-welcome-msg)');
    toRemove.forEach(el => el.remove());

    // Réafficher bienvenue et suggestions
    if (e.suggestions) e.suggestions.style.display = 'flex';
    if (e.welcomeMsg)  e.welcomeMsg.style.display  = 'flex';

    if (e.input) {
        e.input.value = '';
        e.input.style.height = 'auto';
        e.input.dispatchEvent(new Event('input'));
    }
}

// =========================================================================
// SUGGESTION RAPIDE — exposé sur window
// =========================================================================
function scAiSendQuick(text) {
    const e = els();
    if (!e.input) return;
    e.input.value = text;
    e.input.dispatchEvent(new Event('input'));
    if (e.suggestions) e.suggestions.style.display = 'none';
    scAiSend();
}

// =========================================================================
// ENVOYER UN MESSAGE — exposé sur window
// =========================================================================
function scAiSend() {
    const e = els();
    if (!e.input || scAiIsLoading) return;

    const message = e.input.value.trim();
    if (!message) return;

    // Throttle : 1 message / seconde minimum
    const now = Date.now();
    if (now - scAiLastMessageTime < 1000) return;
    scAiLastMessageTime = now;

    const config = window.SC_AI_CONFIG;
    if (!config || !config.chatUrl) {
        appendMessage('assistant', '⚠️ Configuration manquante. Rechargez la page.', true);
        return;
    }

    // Vider l'input
    e.input.value = '';
    e.input.style.height = 'auto';
    if (e.sendBtn)   e.sendBtn.disabled = true;
    if (e.charCount) {
        e.charCount.textContent = '0/1500';
        e.charCount.classList.remove('sc-ai-char-warn');
    }

    if (e.suggestions) e.suggestions.style.display = 'none';

    const timeNow = new Date().toLocaleTimeString('fr-MA', { hour: '2-digit', minute: '2-digit' });
    appendMessage('user', message, false, timeNow);
    setLoading(true);

    const payload = {
        message:      message,
        _token:       config.csrfToken,
        conversationId: scAiConversationId || undefined,
    };

    fetch(config.chatUrl, {
        method:  'POST',
        headers: {
            'Content-Type':     'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN':     config.csrfToken,
        },
        body: JSON.stringify(payload),
    })
    .then(response => {
        if (!response.ok) {
            return response.json()
                .then(err => { throw new Error(err.error || 'Erreur HTTP ' + response.status); })
                .catch(() => { throw new Error('Erreur HTTP ' + response.status); });
        }
        return response.json();
    })
    .then(data => {
        setLoading(false);
        if (data.success) {
            scAiConversationId = data.conversationId;
            appendMessage('assistant', data.reply, false, data.time || timeNow);
        } else {
            appendMessage('assistant', '⚠️ ' + (data.error || 'Une erreur est survenue.'), true);
        }
    })
    .catch(err => {
        setLoading(false);
        const isNetwork = err.message === 'Failed to fetch' || err.message.includes('NetworkError');
        appendMessage('assistant',
            isNetwork ? '📡 Erreur réseau. Vérifiez votre connexion.' : '⚠️ ' + err.message,
            true
        );
    });
}

// =========================================================================
// Ajouter un message dans la zone de chat
// =========================================================================
function appendMessage(role, content, isError, time) {
    const e = els();
    if (!e.messages) return;

    const timeStr = time || new Date().toLocaleTimeString('fr-MA', { hour: '2-digit', minute: '2-digit' });

    const msgDiv = document.createElement('div');
    msgDiv.className = 'sc-ai-msg sc-ai-msg--' + role + (isError ? ' sc-ai-msg--error' : '');

    if (role === 'assistant') {
        const av = document.createElement('div');
        av.className = 'sc-ai-msg-avatar';
        av.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 0 2h-1v1a7 7 0 0 1-7 7H9a7 7 0 0 1-7-7v-1H1a1 1 0 0 1 0-2h1a7 7 0 0 1 7-7h1V5.73A2 2 0 0 1 12 2z" fill="currentColor"/></svg>';
        msgDiv.appendChild(av);
    }

    const body = document.createElement('div');
    body.className = 'sc-ai-msg-body';

    const contentDiv = document.createElement('div');
    contentDiv.className = 'sc-ai-msg-content';
    contentDiv.innerHTML = formatContent(content);

    const timeDiv = document.createElement('div');
    timeDiv.className = 'sc-ai-msg-time';
    timeDiv.textContent = timeStr;

    body.appendChild(contentDiv);
    body.appendChild(timeDiv);
    msgDiv.appendChild(body);
    e.messages.appendChild(msgDiv);

    scrollToBottom();
}

// =========================================================================
// Formatage Markdown basique
// =========================================================================
function formatContent(text) {
    if (!text) return '';
    let h = escHtml(text);
    h = h.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    h = h.replace(/\*(.+?)\*/g, '<em>$1</em>');
    h = h.replace(/(^|\n)(•|-) (.+)/g, '$1<span style="display:block;padding-left:4px">• $3</span>');
    h = h.replace(/\n/g, '<br>');
    return h;
}

function escHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// =========================================================================
// Indicateur de chargement
// =========================================================================
function setLoading(loading) {
    const e = els();
    scAiIsLoading = loading;

    if (e.typing) {
        e.typing.style.display = loading ? 'flex' : 'none';
        e.typing.setAttribute('aria-hidden', loading ? 'false' : 'true');
    }
    if (e.sendBtn)   e.sendBtn.disabled = loading || !(e.input && e.input.value.trim());
    if (e.statusText) e.statusText.textContent = loading ? 'StageConnect AI réfléchit…' : 'En ligne · Prêt à vous aider';
    if (e.statusDot)  e.statusDot.style.background = loading ? '#f59e0b' : '#4ade80';

    scrollToBottom();
}

// =========================================================================
// Scroll automatique
// =========================================================================
function scrollToBottom() {
    const e = els();
    if (e.messages) {
        setTimeout(() => { e.messages.scrollTop = e.messages.scrollHeight; }, 50);
    }
}

// =========================================================================
// Listeners sur le textarea (attachés une seule fois)
// =========================================================================
function attachInputListeners() {
    if (scAiInputListenersAttached) return;
    const e = els();
    if (!e.input) return;

    e.input.addEventListener('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        const len = this.value.length;
        if (e.charCount) {
            e.charCount.textContent = len + '/1500';
            e.charCount.classList.toggle('sc-ai-char-warn', len > 1200);
        }
        if (e.sendBtn) e.sendBtn.disabled = !this.value.trim() || scAiIsLoading;
    });

    e.input.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' && !ev.shiftKey) {
            ev.preventDefault();
            if (e.sendBtn && !e.sendBtn.disabled) scAiSend();
        }
    });

    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && scAiIsOpen) scAiToggle();
    });

    scAiInputListenersAttached = true;
}

// =========================================================================
// INIT — appelé à chaque chargement de page (DOMContentLoaded + turbo:load)
// =========================================================================
function scAiInit() {
    if (!document.getElementById('sc-ai-fab')) return; // widget absent

    // Réinitialiser le flag d'écoute si Turbo recharge la page
    scAiInputListenersAttached = false;
    attachInputListeners();
}

// =========================================================================
// Exposer les fonctions sur window (nécessaire pour onclick="" dans le HTML)
// =========================================================================
window.scAiToggle   = scAiToggle;
window.scAiNewChat  = scAiNewChat;
window.scAiSendQuick = scAiSendQuick;
window.scAiSend     = scAiSend;

// =========================================================================
// Démarrage
// =========================================================================
document.addEventListener('DOMContentLoaded', scAiInit);
document.addEventListener('turbo:load',       scAiInit);

export default class extends Controller {}
