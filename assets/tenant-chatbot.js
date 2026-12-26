(() => {
    const widget = document.querySelector('[data-tenant-chatbot]');
    if (!widget) return;

    const panel = widget.querySelector('[data-chat-panel]');
    const openButton = widget.querySelector('[data-chat-open]');
    const closeButton = widget.querySelector('[data-chat-close]');
    const themeButton = widget.querySelector('[data-chat-theme-toggle]');
    const form = widget.querySelector('[data-chat-form]');
    const input = form.elements.question;
    const log = widget.querySelector('[data-chat-log]');
    const status = widget.querySelector('[data-chat-status]');
    const sendButton = form.querySelector('button[type="submit"]');
    const quickButtons = Array.from(widget.querySelectorAll('[data-chat-quick-question]'));
    let inFlight = false;

    const updateThemeButton = () => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        themeButton.setAttribute('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme');
        themeButton.title = isDark ? 'Switch to light theme' : 'Switch to dark theme';
    };

    const setOpen = isOpen => {
        widget.classList.toggle('is-open', isOpen);
        openButton.setAttribute('aria-expanded', String(isOpen));
        openButton.tabIndex = isOpen ? -1 : 0;
        panel.setAttribute('aria-hidden', String(!isOpen));
        panel.inert = !isOpen;
        if (isOpen) {
            window.setTimeout(() => input.focus(), 180);
        } else {
            openButton.focus();
        }
    };

    const timestamp = () => new Date().toLocaleTimeString([], {
        hour: 'numeric',
        minute: '2-digit',
    });

    const scrollToLatest = () => {
        log.scrollTop = log.scrollHeight;
    };

    const addMessage = (text, type, link = null) => {
        const row = document.createElement('article');
        row.className = `tenant-chatbot-message-row ${type}`;
        if (type === 'assistant') {
            const logo = document.createElement('img');
            logo.className = 'tenant-chatbot-message-logo';
            logo.src = 'assets/system-logo.png';
            logo.alt = '';
            row.append(logo);
        }

        const content = document.createElement('div');
        content.className = 'tenant-chatbot-message-content';
        const message = document.createElement('p');
        message.className = `tenant-chatbot-message ${type}`;
        message.textContent = text;
        content.append(message);

        if (
            link
            && typeof link.href === 'string'
            && link.href.startsWith('?page=')
            && typeof link.label === 'string'
        ) {
            const anchor = document.createElement('a');
            anchor.className = 'tenant-chatbot-link';
            anchor.href = link.href;
            anchor.textContent = link.label;
            content.append(anchor);
        }

        const time = document.createElement('time');
        time.className = 'tenant-chatbot-time';
        time.dateTime = new Date().toISOString();
        time.textContent = timestamp();
        content.append(time);
        row.append(content);
        log.append(row);
        scrollToLatest();
        return row;
    };

    const addTypingIndicator = () => {
        const row = document.createElement('article');
        row.className = 'tenant-chatbot-message-row assistant';
        row.setAttribute('aria-label', 'Assistant is typing');
        row.dataset.chatTyping = '';

        const logo = document.createElement('img');
        logo.className = 'tenant-chatbot-message-logo';
        logo.src = 'assets/system-logo.png';
        logo.alt = '';

        const content = document.createElement('div');
        content.className = 'tenant-chatbot-message-content';
        const indicator = document.createElement('span');
        indicator.className = 'tenant-chatbot-message assistant tenant-chatbot-typing';
        indicator.setAttribute('aria-hidden', 'true');
        indicator.innerHTML = '<span></span><span></span><span></span>';
        content.append(indicator);
        row.append(logo, content);
        log.append(row);
        scrollToLatest();
        return row;
    };

    const sendQuestion = async rawQuestion => {
        const question = rawQuestion.trim();
        if (!question || inFlight) return;

        inFlight = true;
        addMessage(question, 'user');
        const typing = addTypingIndicator();
        input.disabled = true;
        sendButton.disabled = true;
        quickButtons.forEach(button => { button.disabled = true; });
        status.textContent = 'Angelina’s Assistant is responding…';
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 30000);

        try {
            const body = new URLSearchParams({
                csrf: widget.dataset.csrf,
                question,
            });
            const response = await fetch('index.php?tenant_chatbot=1', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body,
                credentials: 'same-origin',
                signal: controller.signal,
            });
            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('The assistant returned an unreadable response. Please try again.');
            }
            if (!response.ok) throw new Error(result.error || 'The assistant could not answer right now.');
            if (typeof result.answer !== 'string' || result.answer === '') {
                throw new Error('The assistant returned no answer. Please try again.');
            }

            addMessage(result.answer, 'assistant', result.link);
            input.value = '';
            status.textContent = '';
        } catch (error) {
            const message = error.name === 'AbortError'
                ? 'The request took too long. Please try again.'
                : error.message === 'Failed to fetch'
                    ? 'The assistant could not be reached. Check your connection and try again.'
                    : error.message || 'The assistant could not answer right now. Please try again.';
            addMessage(message, 'assistant');
            status.textContent = 'Your question was not processed. It remains in the message field so you can retry.';
            input.value = question;
        } finally {
            window.clearTimeout(timeout);
            typing.remove();
            inFlight = false;
            input.disabled = false;
            sendButton.disabled = false;
            quickButtons.forEach(button => { button.disabled = false; });
            if (widget.classList.contains('is-open')) input.focus();
        }
    };

    const welcomeTime = widget.querySelector('[data-chat-time]');
    if (welcomeTime) {
        welcomeTime.dateTime = new Date().toISOString();
        welcomeTime.textContent = timestamp();
    }

    openButton.addEventListener('click', () => setOpen(true));
    closeButton.addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
        }
    });

    themeButton.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = nextTheme;
        window.localStorage.setItem('angelinas-theme', nextTheme);
        document.querySelectorAll('[data-theme-choice]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === nextTheme));
        });
        document.querySelector('meta[name="theme-color"]')
            ?.setAttribute('content', nextTheme === 'dark' ? '#252629' : '#f3f5f2');
        updateThemeButton();
    });

    form.addEventListener('submit', event => {
        event.preventDefault();
        void sendQuestion(input.value);
    });

    quickButtons.forEach(button => {
        button.addEventListener('click', () => {
            void sendQuestion(button.dataset.chatQuickQuestion || '');
        });
    });

    updateThemeButton();
})();
