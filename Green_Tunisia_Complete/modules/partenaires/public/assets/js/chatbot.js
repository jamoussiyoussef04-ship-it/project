(function () {
    'use strict';

    var root = document.getElementById('green-ai');
    if (!root) return;

    var form = document.getElementById('green-ai-form');
    var input = document.getElementById('green-ai-input');
    var sendButton = document.getElementById('green-ai-send');
    var messages = document.getElementById('green-ai-messages');
    var welcome = document.getElementById('green-ai-welcome');
    var errorBox = document.getElementById('green-ai-error');
    var newChatButton = document.getElementById('green-ai-new-chat');
    var historyList = document.getElementById('green-ai-history-list');
    var currentConversationId = null;
    var conversationHistory = [];
    var activeRequest = null;
    var historyBusy = false;

    function scrollToLatest() {
        messages.scrollTop = messages.scrollHeight;
    }

    function addMessage(role, text) {
        if (welcome && welcome.isConnected) welcome.remove();

        var row = document.createElement('article');
        row.className = 'green-ai-message green-ai-message-' + role;

        var avatar = document.createElement('span');
        avatar.className = 'green-ai-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        var icon = document.createElement('i');
        icon.className = role === 'user' ? 'bi bi-person-fill' : 'bi bi-leaf-fill';
        avatar.appendChild(icon);

        var bubble = document.createElement('div');
        bubble.className = 'green-ai-bubble';
        bubble.dir = 'auto';
        bubble.textContent = text;

        row.appendChild(avatar);
        row.appendChild(bubble);
        messages.appendChild(row);
        scrollToLatest();
    }

    function showError(message) {
        errorBox.textContent = message;
        errorBox.hidden = false;
    }

    function hideError() {
        errorBox.textContent = '';
        errorBox.hidden = true;
    }

    function setHistoryDisabled(disabled) {
        historyList.querySelectorAll('button').forEach(function (button) {
            button.disabled = disabled;
        });
    }

    function setBusy(busy) {
        sendButton.disabled = busy;
        newChatButton.disabled = busy;
        setHistoryDisabled(busy || historyBusy);
    }

    function resetMessageView() {
        messages.replaceChildren();
        messages.appendChild(welcome);
        welcome.hidden = false;
    }

    function createLoadingMessage() {
        if (welcome && welcome.isConnected) welcome.remove();

        var row = document.createElement('article');
        row.className = 'green-ai-message green-ai-message-assistant';
        row.setAttribute('aria-label', 'GREEN AI prépare une réponse');

        var avatar = document.createElement('span');
        avatar.className = 'green-ai-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        var icon = document.createElement('i');
        icon.className = 'bi bi-leaf-fill';
        avatar.appendChild(icon);

        var bubble = document.createElement('div');
        bubble.className = 'green-ai-bubble';
        var typing = document.createElement('span');
        typing.className = 'green-ai-typing';
        typing.setAttribute('aria-hidden', 'true');
        for (var index = 0; index < 3; index += 1) {
            typing.appendChild(document.createElement('span'));
        }
        bubble.appendChild(typing);

        row.appendChild(avatar);
        row.appendChild(bubble);
        messages.appendChild(row);
        scrollToLatest();
        return row;
    }

    async function request(action, data, signal) {
        var response = await fetch('index.php?page=chatbot_api', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': root.dataset.csrfToken
            },
            body: JSON.stringify(Object.assign({ action: action }, data || {})),
            signal: signal
        });

        var payload;
        try {
            payload = await response.json();
        } catch (error) {
            throw new Error('GREEN AI a renvoyé une réponse invalide.');
        }
        if (!response.ok) {
            var requestError = new Error(typeof payload.error === 'string'
                ? payload.error
                : 'GREEN AI ne peut pas répondre pour le moment.');
            requestError.status = response.status;
            requestError.payload = payload;
            throw requestError;
        }
        return payload;
    }

    function formatDate(value) {
        var parsed = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(parsed.getTime())) return '';
        return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(parsed);
    }

    function renderHistory(conversations) {
        conversationHistory = conversations;
        historyList.replaceChildren();
        if (!conversations.length) {
            var empty = document.createElement('p');
            empty.className = 'green-ai-history-empty';
            empty.textContent = 'Vos conversations apparaîtront ici.';
            historyList.appendChild(empty);
            return;
        }

        conversations.forEach(function (conversation) {
            var id = String(conversation.id);
            var item = document.createElement('div');
            item.className = 'green-ai-history-item';
            if (String(currentConversationId) === id) item.classList.add('active');

            var openButton = document.createElement('button');
            openButton.className = 'green-ai-history-open';
            openButton.type = 'button';
            openButton.setAttribute('data-conversation-id', id);
            openButton.setAttribute('aria-current', String(currentConversationId) === id ? 'true' : 'false');
            openButton.disabled = Boolean(activeRequest) || historyBusy;

            var title = document.createElement('strong');
            title.textContent = conversation.title;
            var date = document.createElement('span');
            date.textContent = formatDate(conversation.updated_at);
            openButton.appendChild(title);
            openButton.appendChild(date);
            openButton.addEventListener('click', function () {
                openConversation(id);
            });

            var deleteButton = document.createElement('button');
            deleteButton.className = 'green-ai-history-delete';
            deleteButton.type = 'button';
            deleteButton.setAttribute('aria-label', 'Supprimer la conversation : ' + conversation.title);
            deleteButton.title = 'Supprimer cette conversation';
            deleteButton.disabled = Boolean(activeRequest) || historyBusy;
            var deleteIcon = document.createElement('i');
            deleteIcon.className = 'bi bi-trash3';
            deleteIcon.setAttribute('aria-hidden', 'true');
            deleteButton.appendChild(deleteIcon);
            deleteButton.addEventListener('click', function () {
                deleteConversation(id, conversation.title);
            });

            item.appendChild(openButton);
            item.appendChild(deleteButton);
            historyList.appendChild(item);
        });
    }

    async function loadHistory() {
        try {
            var payload = await request('list');
            renderHistory(Array.isArray(payload.conversations) ? payload.conversations : []);
        } catch (error) {
            conversationHistory = [];
            historyList.replaceChildren();
            var notice = document.createElement('p');
            notice.className = 'green-ai-history-empty';
            notice.textContent = 'Impossible de charger l’historique. ' + error.message;
            historyList.appendChild(notice);
        }
    }

    async function openConversation(id) {
        if (activeRequest || historyBusy) return;
        historyBusy = true;
        setHistoryDisabled(true);
        hideError();

        try {
            var payload = await request('load', { conversation_id: id });
            currentConversationId = payload.conversation.id;
            messages.replaceChildren();
            payload.messages.forEach(function (message) {
                addMessage(message.sender_role === 'user' ? 'user' : 'assistant', message.content);
            });
            if (!payload.messages.length) resetMessageView();
            await loadHistory();
        } catch (error) {
            showError(error.message);
        } finally {
            historyBusy = false;
            setHistoryDisabled(Boolean(activeRequest));
        }
    }

    async function deleteConversation(id, title) {
        if (activeRequest || historyBusy) return;
        if (!confirm('Supprimer la conversation « ' + title + ' » ?')) return;

        historyBusy = true;
        setHistoryDisabled(true);
        hideError();
        try {
            await request('delete', { conversation_id: id });
            if (String(currentConversationId) === String(id)) {
                currentConversationId = null;
                resetMessageView();
            }
            await loadHistory();
        } catch (error) {
            showError(error.message);
        } finally {
            historyBusy = false;
            setHistoryDisabled(Boolean(activeRequest));
        }
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (activeRequest || historyBusy) return;

        var message = input.value.trim();
        if (!message) {
            input.focus();
            return;
        }
        if (message.length > 2000) {
            showError('Votre message ne peut pas dépasser 2000 caractères.');
            return;
        }

        hideError();
        addMessage('user', message);
        input.value = '';
        input.style.height = '';
        var loadingMessage = createLoadingMessage();
        var requestController = new AbortController();
        activeRequest = requestController;
        setBusy(true);

        try {
            var payload = await request('send', {
                message: message,
                conversation_id: currentConversationId
            }, requestController.signal);
            if (!payload.conversation_id || typeof payload.reply !== 'string') {
                throw new Error('GREEN AI a renvoyé une réponse invalide.');
            }
            currentConversationId = payload.conversation_id;
            loadingMessage.remove();
            addMessage('assistant', payload.reply);
            await loadHistory();
        } catch (error) {
            loadingMessage.remove();
            if (error.payload && error.payload.conversation_id) {
                currentConversationId = error.payload.conversation_id;
            }
            if (error.name !== 'AbortError') {
                showError(error.message || 'Impossible de joindre GREEN AI. Vérifiez votre connexion et réessayez.');
            }
            await loadHistory();
        } finally {
            if (activeRequest === requestController) {
                activeRequest = null;
                setBusy(false);
                input.focus();
            }
        }
    });

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (form.requestSubmit) form.requestSubmit();
        }
    });

    input.addEventListener('input', function () {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 160) + 'px';
        if (input.value.length <= 2000) hideError();
    });

    messages.querySelectorAll('.green-ai-suggestion').forEach(function (suggestion) {
        suggestion.addEventListener('click', function () {
            input.value = suggestion.textContent.trim();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        });
    });

    newChatButton.addEventListener('click', function () {
        if (activeRequest || historyBusy) return;
        currentConversationId = null;
        resetMessageView();
        hideError();
        renderHistory(conversationHistory);
        input.value = '';
        input.style.height = '';
        input.focus();
    });

    loadHistory();
}());
