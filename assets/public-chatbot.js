(() => {
    const root = document.getElementById('dorm-chat');
    if (!root) return;

    const panel = document.getElementById('dorm-chat-panel');
    const launcher = root.querySelector('.tenant-chatbot-launcher');
    const close = root.querySelector('.tenant-chatbot-icon-button');
    const messages = document.getElementById('dorm-chat-messages');
    const questions = document.getElementById('dorm-chat-questions');
    const faq = [
        {
            question: 'How do I create an account?',
            answer: 'Register with your contact details and username. Registration does not reserve or assign a room.',
            link: { label: 'Create an account', href: '?page=register' }
        },
        {
            question: 'How do room assignments work?',
            answer: 'The office assigns rooms and beds after registration. Contact the office about availability.',
            link: { label: 'Contact the office', href: '#contact' }
        },
        {
            question: 'Where can I see my bill?',
            answer: 'Sign in to view your statements and due dates. Register if you do not have an account.',
            link: { label: 'Sign in', href: '?page=login' }
        },
        {
            question: 'How are payments confirmed?',
            answer: 'Staff verifies submitted payments before updating your balance and issuing a receipt. Scanning a QR code does not transfer money.',
            link: { label: 'Sign in to your account', href: '?page=login' }
        },
        {
            question: 'How do I contact the dormitory?',
            answer: 'Use the contact form or email support@angelinasdormitory.com. Never send passwords or payment credentials.',
            link: { label: 'Go to the contact form', href: '#contact' }
        }
    ];
    const questionIcons = [
        '<circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path>',
        '<path d="M3 18V7m0 8h18v4M3 11h18v4M7 11V8h5a3 3 0 0 1 3 3"></path>',
        '<path d="M6 3h9l4 4v14H6zM14 3v5h5m-9 4h6m-6 4h6"></path>',
        '<rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18m-13 5h4"></path>',
        '<circle cx="12" cy="12" r="9"></circle><path d="M9.6 9a2.5 2.5 0 1 1 4.4 1.6c-1.2 1.1-2 1.4-2 3m0 3h.01"></path>'
    ];

    const addMessage = (text, className, link = null) => {
        const row = document.createElement('article');
        row.className = `tenant-chatbot-message-row ${className}`;
        if (className === 'assistant') {
            const logo = document.createElement('img');
            logo.className = 'tenant-chatbot-message-logo';
            logo.src = 'assets/system-logo.png';
            logo.alt = '';
            row.append(logo);
        }

        const content = document.createElement('div');
        content.className = 'tenant-chatbot-message-content';
        const message = document.createElement('p');
        message.className = `tenant-chatbot-message ${className}`;
        message.textContent = text;
        content.append(message);

        if (link) {
            const anchor = document.createElement('a');
            anchor.className = 'tenant-chatbot-link';
            anchor.href = link.href;
            anchor.textContent = link.label;
            content.append(anchor);
        }

        const time = document.createElement('time');
        time.className = 'tenant-chatbot-time';
        time.dateTime = new Date().toISOString();
        time.textContent = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
        content.append(time);
        row.append(content);
        messages.insertBefore(row, questions);
        messages.scrollTop = messages.scrollHeight;
        return row;
    };

    const showQuestions = () => {
        questions.replaceChildren();
        faq.forEach((item, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tenant-chatbot-quick-question';
            const icon = document.createElement('span');
            icon.className = 'tenant-chatbot-quick-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true">${questionIcons[index]}</svg>`;
            const label = document.createElement('span');
            label.textContent = item.question;
            button.append(icon, label);
            button.addEventListener('click', () => {
                addMessage(item.question, 'user');
                addMessage(item.answer, 'assistant', item.link);
                questions.querySelectorAll('button')[index].focus();
            });
            questions.append(button);
        });
    };

    addMessage('Choose a question.', 'assistant');
    showQuestions();

    const setOpen = open => {
        root.classList.toggle('is-open', open);
        launcher.setAttribute('aria-expanded', String(open));
        panel.setAttribute('aria-hidden', String(!open));
        panel.inert = !open;
        if (open) window.setTimeout(() => questions.querySelector('button').focus(), 180);
        else launcher.focus();
    };
    launcher.addEventListener('click', () => setOpen(!root.classList.contains('is-open')));
    close.addEventListener('click', () => setOpen(false));
    panel.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false);
        }
    });
})();
