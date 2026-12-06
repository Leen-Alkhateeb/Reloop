const root = document.querySelector('[data-site-chat]');
if (root) {
    const toggle = root.querySelector('[data-chat-toggle]');
    const panel = root.querySelector('[data-chat-panel]');
    const close = root.querySelector('[data-chat-close]');
    const messagesEl = root.querySelector('[data-chat-messages]');
    const form = root.querySelector('[data-chat-form]');
    const input = root.querySelector('[data-chat-input]');
    const send = root.querySelector('[data-chat-send]');
    const conversation = [];

    const addMessage = (content, role, extraClass = '') => {
        const message = document.createElement('p');
        message.className = `site-chat-message is-${role}${extraClass ? ` ${extraClass}` : ''}`;
        message.textContent = content;
        messagesEl.append(message);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return message;
    };

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            input.focus();
            messagesEl.scrollTop = messagesEl.scrollHeight;
        } else {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    close.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const content = input.value.trim();
        if (!content || send.disabled) return;

        addMessage(content, 'user');
        input.value = '';
        send.disabled = true;
        const typing = document.createElement('p');
        typing.className = 'site-chat-typing';
        typing.textContent = root.dataset.typing;
        typing.setAttribute('role', 'status');
        messagesEl.append(typing);
        messagesEl.scrollTop = messagesEl.scrollHeight;

        const requestMessages = [...conversation.slice(-11), { role: 'user', content }];
        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ messages: requestMessages, page: root.dataset.page }),
            });
            const data = await response.json();
            if (!response.ok || typeof data.reply !== 'string' || !data.reply.trim()) {
                throw new Error(root.dataset.error);
            }

            conversation.push({ role: 'user', content }, { role: 'assistant', content: data.reply });
            conversation.splice(0, Math.max(0, conversation.length - 10));
            addMessage(data.reply, 'assistant');
        } catch (error) {
            addMessage(
                error instanceof TypeError ? root.dataset.connectionError : (error.message || root.dataset.error),
                'assistant',
                'is-error',
            );
        } finally {
            typing.remove();
            send.disabled = false;
            input.focus();
        }
    });
}
