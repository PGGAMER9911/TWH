(function () {
    function text(value) {
        return (value || '').toString();
    }

    function escapeHtml(value) {
        return text(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function nl2br(value) {
        return escapeHtml(value).replace(/\n/g, '<br>');
    }

    function isNearBottom(container) {
        const remaining = container.scrollHeight - container.scrollTop - container.clientHeight;
        return remaining < 120;
    }

    function createMessageHtml(message, currentRole) {
        const senderRole = text(message.sender_role).toLowerCase() === 'admin' ? 'admin' : 'user';
        const isMine = senderRole === currentRole;
        const rowClass = isMine ? 'is-me' : 'is-other';
        const bubbleClass = isMine ? 'wa-bubble-me' : 'wa-bubble-other';

        let attachmentHtml = '';
        const fileUrl = text(message.file_url).trim();
        const fileType = text(message.file_type).trim();

        if (fileUrl !== '' && fileType !== '') {
            const safeUrl = escapeHtml(fileUrl);
            if (fileType === 'image') {
                attachmentHtml = '<a href="' + safeUrl + '" target="_blank" rel="noopener" class="chat-attachment-link">'
                    + '<img src="' + safeUrl + '" alt="Attachment" class="chat-attachment-image">'
                    + '</a>';
            } else if (fileType === 'video') {
                attachmentHtml = '<video class="chat-attachment-video" controls preload="metadata">'
                    + '<source src="' + safeUrl + '">'
                    + 'Your browser does not support video playback.'
                    + '</video>';
            } else if (fileType === 'pdf') {
                attachmentHtml = '<a href="' + safeUrl + '" target="_blank" rel="noopener" class="chat-attachment-link">Open attached PDF</a>';
            } else if (fileType === 'zip') {
                attachmentHtml = '<a href="' + safeUrl + '" target="_blank" rel="noopener" data-zip-download="true" class="chat-attachment-link">Download attached ZIP</a>';
            }
        }

        const safeTime = escapeHtml(text(message.created_at));
        const safeMessage = nl2br(text(message.message));

        return '<div class="wa-msg-row ' + rowClass + ' chat-message-item" data-message-id="' + escapeHtml(text(message.id)) + '">'
            + '<div class="wa-msg-bubble ' + bubbleClass + '">'
            + (safeMessage !== '' ? '<p class="wa-msg-text">' + safeMessage + '</p>' : '')
            + (attachmentHtml !== '' ? '<div class="mt-2">' + attachmentHtml + '</div>' : '')
            + '<p class="wa-msg-time">' + safeTime + '</p>'
            + '</div>'
            + '</div>';
    }

    function emptyMessageHtml(message) {
        return '<p class="wa-chat-empty">' + escapeHtml(text(message || 'No messages yet.')) + '</p>';
    }

    function initChat(root) {
        if (!(root instanceof HTMLElement)) {
            return;
        }

        const list = root.querySelector('[data-chat-list]');
        const form = root.querySelector('form[data-chat-form]');
        const messageInput = form ? form.querySelector('[name="message"]') : null;
        const fileInput = form ? form.querySelector('[name="attachment"]') : null;
        const submitButton = form ? form.querySelector('[data-chat-submit]') : null;

        if (!(list instanceof HTMLElement) || !(form instanceof HTMLFormElement) || !(messageInput instanceof HTMLTextAreaElement)) {
            return;
        }

        const apiUrl = text(root.dataset.chatApiUrl || '').trim();
        let currentUserId = text(root.dataset.chatUserId || '').trim();
        const currentRole = text(root.dataset.chatRole || 'user').toLowerCase() === 'admin' ? 'admin' : 'user';
        const pollInterval = Math.max(2000, Math.min(3000, parseInt(text(root.dataset.chatPollMs || '2500'), 10) || 2500));
        const fetchLimit = Math.max(30, Math.min(300, parseInt(text(root.dataset.chatLimit || '200'), 10) || 200));

        if (apiUrl === '') {
            return;
        }

        let lastId = parseInt(text(root.dataset.chatLastId || '0'), 10) || 0;
        let polling = null;
        let sending = false;

        function setEmpty(message) {
            list.innerHTML = emptyMessageHtml(message);
        }

        function clearEmptyState() {
            const empty = list.querySelector('.wa-chat-empty');
            if (empty) {
                empty.remove();
            }
        }

        function bindZipPopup() {
            const zipLinks = list.querySelectorAll('[data-zip-download="true"]');
            zipLinks.forEach(function (link) {
                if (!(link instanceof HTMLAnchorElement) || link.dataset.zipBound === 'true') {
                    return;
                }

                link.dataset.zipBound = 'true';
                link.addEventListener('click', function () {
                    if (typeof window.showPopup === 'function') {
                        window.showPopup('Preview not available. Download required.', 'info');
                    }
                });
            });
        }

        function appendMessages(messages, forceToBottom) {
            if (!Array.isArray(messages) || messages.length === 0) {
                return;
            }

            clearEmptyState();
            const shouldStickBottom = isNearBottom(list);
            let html = '';
            messages.forEach(function (msg) {
                if (!msg || typeof msg !== 'object') {
                    return;
                }

                const id = parseInt(text(msg.id), 10) || 0;
                if (id > lastId) {
                    lastId = id;
                }
                html += createMessageHtml(msg, currentRole);
            });

            if (html !== '') {
                list.insertAdjacentHTML('beforeend', html);
                bindZipPopup();
                if (forceToBottom === true || shouldStickBottom) {
                    list.scrollTop = list.scrollHeight;
                }
            }
        }

        function fetchMessages(forceReload) {
            if (forceReload === true) {
                lastId = 0;
                list.innerHTML = '';
            }

            const url = new URL(apiUrl, window.location.origin);
            url.searchParams.set('action', 'fetch');
            url.searchParams.set('since_id', String(lastId));
            url.searchParams.set('limit', String(fetchLimit));

            if (currentUserId !== '') {
                url.searchParams.set('user_id', currentUserId);
            }

            return fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json();
            }).then(function (payload) {
                if (!payload || payload.ok !== true) {
                    return;
                }

                const newMessages = payload.messages || [];
                appendMessages(newMessages, forceReload === true);

                if (forceReload === true && (!Array.isArray(newMessages) || newMessages.length === 0)) {
                    setEmpty('No messages yet.');
                }

                if (fileInput instanceof HTMLInputElement && currentRole === 'user' && typeof payload.attachments_allowed === 'boolean') {
                    fileInput.disabled = !payload.attachments_allowed;
                    fileInput.title = payload.attachments_allowed ? '' : 'Attachments are disabled by admin for your account.';
                }
            }).catch(function () {
                // Keep polling quietly if a request fails.
            });
        }

        function sendMessage(event) {
            event.preventDefault();
            if (sending) {
                return;
            }

            const csrfInput = form.querySelector('[name="csrf_token"]');
            if (!(csrfInput instanceof HTMLInputElement)) {
                return;
            }

            const messageValue = text(messageInput.value).trim();
            const hasFile = fileInput instanceof HTMLInputElement && fileInput.files && fileInput.files.length > 0;
            if (messageValue === '' && !hasFile) {
                if (typeof window.showPopup === 'function') {
                    window.showPopup('Message or attachment is required.', 'error');
                }
                return;
            }

            const body = new FormData();
            body.set('action', 'send');
            body.set('csrf_token', csrfInput.value);
            body.set('message', messageValue);
            if (currentUserId !== '') {
                body.set('user_id', currentUserId);
            }

            if (hasFile && fileInput instanceof HTMLInputElement && fileInput.files) {
                body.set('attachment', fileInput.files[0]);
            }

            sending = true;
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = true;
            }

            fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body,
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json();
            }).then(function (payload) {
                if (!payload || payload.ok !== true) {
                    const errorMessage = payload && payload.error ? payload.error : 'Unable to send message.';
                    if (typeof window.showPopup === 'function') {
                        window.showPopup(errorMessage, 'error');
                    }
                    return;
                }

                messageInput.value = '';
                if (fileInput instanceof HTMLInputElement) {
                    fileInput.value = '';
                }

                if (payload.message && typeof payload.message === 'object') {
                    appendMessages([payload.message], true);
                }

                if (typeof window.showPopup === 'function') {
                    window.showPopup('Message sent.', 'success');
                }
            }).catch(function () {
                if (typeof window.showPopup === 'function') {
                    window.showPopup('Unable to send message right now.', 'error');
                }
            }).finally(function () {
                sending = false;
                if (submitButton instanceof HTMLButtonElement) {
                    submitButton.disabled = false;
                }
            });
        }

        form.addEventListener('submit', sendMessage);
        bindZipPopup();
        fetchMessages();

        polling = window.setInterval(fetchMessages, pollInterval);
        root.addEventListener('chat:refresh', fetchMessages);
        root.addEventListener('chat:switch-user', function (event) {
            const detail = event && event.detail ? event.detail : {};
            const nextUserId = text(detail.userId || '').trim();
            currentUserId = nextUserId;
            root.dataset.chatUserId = nextUserId;
            setEmpty('Loading conversation...');
            fetchMessages(true);
        });

        window.addEventListener('beforeunload', function () {
            if (polling !== null) {
                window.clearInterval(polling);
            }
        });
    }

    function initAllChats() {
        const roots = document.querySelectorAll('[data-chat-root]');
        roots.forEach(initChat);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllChats);
    } else {
        initAllChats();
    }
})();
