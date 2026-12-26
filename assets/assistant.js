(() => {
    const root = document.querySelector('[data-admin-chatbot]');
    if (!root) return;

    const panel = root.querySelector('[data-admin-chat-panel]');
    const launcher = root.querySelector('[data-admin-chat-open]');
    const messages = root.querySelector('[data-admin-chat-messages]');
    const form = root.querySelector('[data-admin-chat-form]');
    const input = form.querySelector('input[name="question"]');
    const submit = form.querySelector('button[type="submit"]');
    const error = root.querySelector('[data-admin-chat-error]');
    const suggestions = root.querySelector('[data-admin-chat-suggestions]');

    const scrollToLatest = () => {
        messages.scrollTop = messages.scrollHeight;
    };

    const addMessage = (text, role, payload = null) => {
        const article = document.createElement('article');
        article.className = `admin-chatbot-message ${role}`;
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        article.append(paragraph);

        if (payload?.table?.columns?.length && payload.table.rows?.length) {
            const wrapper = document.createElement('div');
            wrapper.className = 'admin-chatbot-table-wrap';
            const table = document.createElement('table');
            table.className = 'admin-chatbot-table';
            const head = document.createElement('thead');
            const headerRow = document.createElement('tr');
            payload.table.columns.forEach(column => {
                const cell = document.createElement('th');
                cell.scope = 'col';
                cell.textContent = String(column);
                headerRow.append(cell);
            });
            head.append(headerRow);
            const body = document.createElement('tbody');
            payload.table.rows.forEach(row => {
                const tableRow = document.createElement('tr');
                row.forEach(value => {
                    const cell = document.createElement('td');
                    cell.textContent = String(value ?? '');
                    tableRow.append(cell);
                });
                body.append(tableRow);
            });
            table.append(head, body);
            wrapper.append(table);
            article.append(wrapper);
            if (payload.table.truncated) {
                const note = document.createElement('p');
                note.textContent = 'Showing the first 40 results. Refine your question to narrow the list.';
                article.append(note);
            }
        }

        if (payload?.link && /^\?page=[a-z_]+$/.test(payload.link.href)) {
            const link = document.createElement('a');
            link.className = 'admin-chatbot-link';
            link.href = payload.link.href;
            link.textContent = String(payload.link.label || 'Open module');
            article.append(link);
        }

        const time = document.createElement('time');
        time.dateTime = new Date().toISOString();
        time.textContent = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        article.append(time);
        messages.append(article);
        scrollToLatest();
        return article;
    };

    const openPanel = open => {
        root.classList.toggle('is-open', open);
        launcher.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        panel.inert = !open;
        panel.setAttribute('aria-hidden', String(!open));
        if (open) window.setTimeout(() => input.focus(), 0);
        else launcher.focus();
    };

    const send = async question => {
        const cleanQuestion = question.trim();
        if (!cleanQuestion || submit.disabled) return;

        error.hidden = true;
        error.textContent = '';
        addMessage(cleanQuestion, 'user');
        const loading = addMessage('Checking system records…', 'assistant loading');
        submit.disabled = true;

        try {
            const body = new URLSearchParams({
                csrf: form.dataset.csrf,
                question: cleanQuestion
            });
            const response = await fetch('index.php?admin_chatbot=1', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body
            });
            const data = await response.json();
            loading.remove();
            if (!response.ok || data.error) {
                throw new Error(data.error || 'The assistant could not retrieve that information.');
            }
            addMessage(data.answer || 'No answer was returned.', 'assistant', data);
        } catch (requestError) {
            loading.remove();
            error.textContent = requestError instanceof Error
                ? requestError.message
                : 'The assistant could not retrieve that information.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            input.focus();
        }
    };

    const clearConversation = async () => {
        messages.querySelectorAll('.admin-chatbot-message:not([data-admin-chat-welcome])').forEach(node => node.remove());
        error.hidden = true;
        try {
            const response = await fetch('index.php?admin_chatbot=1', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: new URLSearchParams({ csrf: form.dataset.csrf, clear: '1' })
            });
            if (!response.ok) throw new Error('The server did not clear the conversation context.');
        } catch {
            error.textContent = 'Conversation was cleared locally, but server context could not be reset. Reload the page before a new topic.';
            error.hidden = false;
        }
        scrollToLatest();
    };

    launcher.addEventListener('click', () => openPanel(panel.hidden));
    root.querySelector('[data-admin-chat-close]').addEventListener('click', () => openPanel(false));
    root.querySelector('[data-admin-chat-minimize]').addEventListener('click', () => openPanel(false));
    root.querySelector('[data-admin-chat-clear]').addEventListener('click', clearConversation);
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            openPanel(false);
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        event.stopImmediatePropagation();
        const question = input.value;
        input.value = '';
        send(question);
    }, true);
    suggestions?.addEventListener('click', event => {
        const button = event.target.closest('[data-admin-chat-suggestion]');
        if (button) send(button.dataset.adminChatSuggestion || '');
    });
})();
