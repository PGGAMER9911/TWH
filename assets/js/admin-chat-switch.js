(function () {
    function text(value) {
        return (value || '').toString().trim();
    }

    function initAdminChatSwitch() {
        const shell = document.querySelector('[data-admin-chat-shell]');
        if (!(shell instanceof HTMLElement)) {
            return;
        }

        const searchInput = shell.querySelector('[data-chat-user-search]');
        const chatRoot = shell.querySelector('[data-chat-root]');
        const nameNode = shell.querySelector('[data-chat-user-name]');
        const metaNode = shell.querySelector('[data-chat-user-meta]');
        const backButton = shell.querySelector('[data-chat-back]');

        const items = Array.prototype.slice.call(shell.querySelectorAll('[data-chat-user-item]'));
        if (items.length === 0 || !(chatRoot instanceof HTMLElement)) {
            return;
        }

        function setActive(item, shouldSwitch) {
            if (!(item instanceof HTMLElement)) {
                return;
            }

            items.forEach(function (candidate) {
                candidate.classList.remove('is-active');
            });
            item.classList.add('is-active');

            const userId = text(item.dataset.chatUserId || '');
            const userName = text(item.dataset.chatUserName || 'User');
            const userEmail = text(item.dataset.chatUserEmail || '');

            if (nameNode instanceof HTMLElement) {
                nameNode.textContent = userName === '' ? 'User' : userName;
            }

            if (metaNode instanceof HTMLElement) {
                metaNode.textContent = userEmail;
            }

            if (shouldSwitch === true) {
                chatRoot.dispatchEvent(new CustomEvent('chat:switch-user', {
                    detail: {
                        userId: userId,
                        userName: userName,
                        userEmail: userEmail,
                    }
                }));

                if (window.matchMedia('(max-width: 768px)').matches) {
                    shell.classList.add('is-chat-open');
                }
            }
        }

        items.forEach(function (item) {
            item.addEventListener('click', function () {
                setActive(item, true);
            });
        });

        if (searchInput instanceof HTMLInputElement) {
            const applySearch = function () {
                const term = text(searchInput.value).toLowerCase();
                items.forEach(function (item) {
                    const haystack = text(item.textContent).toLowerCase();
                    const visible = term === '' || haystack.indexOf(term) !== -1;
                    item.style.display = visible ? '' : 'none';
                });
            };

            searchInput.addEventListener('input', applySearch);
            searchInput.addEventListener('search', applySearch);
            applySearch();
        }

        if (backButton instanceof HTMLButtonElement) {
            backButton.addEventListener('click', function () {
                shell.classList.remove('is-chat-open');
            });
        }

        const isMobile = window.matchMedia('(max-width: 768px)').matches;
        if (isMobile) {
            shell.classList.remove('is-chat-open');
        }

        const active = shell.querySelector('[data-chat-user-item].is-active');
        if (active instanceof HTMLElement) {
            setActive(active, !isMobile);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAdminChatSwitch);
    } else {
        initAdminChatSwitch();
    }
})();
