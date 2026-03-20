(function () {
    // 1. Dapatkan parameter dari script tag yang sedang dieksekusi
    const currentScript = document.currentScript;
    if (!currentScript) return;

    const token = currentScript.getAttribute('data-token');
    if (!token) {
        console.error('[WebChat Widget] No Token provided.');
        return;
    }

    const hostUrl = new URL(currentScript.src).origin;
    const themeColor = currentScript.getAttribute('data-color') || '#4F46E5';
    const position = currentScript.getAttribute('data-position') || 'bottom-right';

    // 2. State & UUID
    let clientId = localStorage.getItem('webchat_client_id');
    if (!clientId) {
        // Generate pseudo-UUID
        clientId = 'wc_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        localStorage.setItem('webchat_client_id', clientId);
    }

    let lastMessageId = 0;
    let isChatOpen = false;

    // 3. Inject Styles (Scoped)
    const styleId = 'webchat-widget-styles';
    if (!document.getElementById(styleId)) {
        const style = document.createElement('style');
        style.id = styleId;
        style.innerHTML = `
            .wc-widget-container {
                position: fixed;
                ${position.includes('bottom') ? 'bottom: 20px;' : 'top: 20px;'}
                ${position.includes('right') ? 'right: 20px;' : 'left: 20px;'}
                z-index: 999999;
                font-family: system-ui, -apple-system, sans-serif;
            }
            .wc-fab {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                background-color: ${themeColor};
                color: white;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transition: transform 0.2s ease;
                border: none;
            }
            .wc-fab:hover { transform: scale(1.05); }
            .wc-panel {
                position: absolute;
                ${position.includes('bottom') ? 'bottom: 80px;' : 'top: 80px;'}
                ${position.includes('right') ? 'right: 0;' : 'left: 0;'}
                width: 350px;
                height: 500px;
                max-height: calc(100vh - 100px);
                background: white;
                border-radius: 12px;
                box-shadow: 0 8px 32px rgba(0,0,0,0.15);
                display: flex;
                flex-direction: column;
                overflow: hidden;
                opacity: 0;
                pointer-events: none;
                transform: translateY(10px);
                transition: all 0.3s ease;
                border: 1px solid #e5e7eb;
            }
            .wc-panel.wc-open {
                opacity: 1;
                pointer-events: auto;
                transform: translateY(0);
            }
            .wc-header {
                background: ${themeColor};
                color: white;
                padding: 16px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .wc-body {
                flex: 1;
                padding: 16px;
                overflow-y: auto;
                display: flex;
                flex-direction: column;
                gap: 12px;
                background: #f9fafb;
            }
            .wc-msg { max-width: 85%; padding: 10px 14px; border-radius: 16px; font-size: 14px; line-height: 1.4; word-wrap: break-word; }
            .wc-msg.wc-in { align-self: flex-start; background: white; border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; color: #1f2937; }
            .wc-msg.wc-out { align-self: flex-end; background: ${themeColor}; color: white; border-bottom-right-radius: 4px; }
            .wc-footer {
                padding: 12px;
                background: white;
                border-top: 1px solid #e5e7eb;
                display: flex;
                gap: 8px;
            }
            .wc-input {
                flex: 1; padding: 10px 14px; border: 1px solid #e5e7eb; border-radius: 20px; outline: none; font-size: 14px; font-family: inherit;
            }
            .wc-input:focus { border-color: ${themeColor}; }
            .wc-btn {
                background: ${themeColor}; color: white; border: none; padding: 8px 16px; border-radius: 20px; font-weight: 600; cursor: pointer;
            }
            .wc-btn:disabled { opacity: 0.5; cursor: not-allowed; }
            @media (max-width: 400px) {
                .wc-panel { width: calc(100vw - 40px); height: calc(100vh - 120px); }
            }
        `;
        document.head.appendChild(style);
    }

    // 4. Create DOM Elements
    const container = document.createElement('div');
    container.className = 'wc-widget-container';

    // FAB Button
    const fabButton = document.createElement('button');
    fabButton.className = 'wc-fab';
    fabButton.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>`;

    // Panel
    const panel = document.createElement('div');
    panel.className = 'wc-panel';

    const header = document.createElement('div');
    header.className = 'wc-header';
    header.innerHTML = `
        <div style="width:32px;height:32px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;">
           <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8V4H8"></path><rect width="16" height="12" x="4" y="8" rx="2"></rect><path d="M2 14h2"></path><path d="M20 14h2"></path><path d="M15 13v2"></path><path d="M9 13v2"></path></svg>
        </div>
        <div>
            <div style="font-size:15px;line-height:1;">AI Assistant</div>
            <div style="font-size:11px;font-weight:400;opacity:0.8;margin-top:4px;">We usually reply in seconds</div>
        </div>
    `;

    const body = document.createElement('div');
    body.className = 'wc-body';

    const footer = document.createElement('div');
    footer.className = 'wc-footer';

    const input = document.createElement('input');
    input.type = 'text';
    input.className = 'wc-input';
    input.placeholder = 'Type your message...';

    const sendBtn = document.createElement('button');
    sendBtn.className = 'wc-btn';
    sendBtn.innerText = 'Send';

    footer.appendChild(input);
    footer.appendChild(sendBtn);

    panel.appendChild(header);
    panel.appendChild(body);
    panel.appendChild(footer);

    container.appendChild(panel);
    container.appendChild(fabButton);
    document.body.appendChild(container);

    // 5. Logic Operations
    const appendMessage = (text, type = 'out') => {
        const msgDiv = document.createElement('div');
        msgDiv.className = 'wc-msg wc-' + type;

        // Convert simple markdown/newlines to HTML
        let htmlText = text.replace(/\n/g, '<br>');
        msgDiv.innerHTML = htmlText;

        body.appendChild(msgDiv);
        body.scrollTop = body.scrollHeight;
    };

    const toggleChat = () => {
        isChatOpen = !isChatOpen;
        if (isChatOpen) {
            panel.classList.add('wc-open');
            fabButton.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
            pollMessages(); // Fetch immediately on open
            input.focus();
        } else {
            panel.classList.remove('wc-open');
            fabButton.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>`;
        }
    };

    const sendMessage = async () => {
        const text = input.value.trim();
        if (!text) return;

        input.value = '';
        input.disabled = true;
        sendBtn.disabled = true;

        // Render optimistic user message
        appendMessage(text, 'out'); // 'out' for the user of the website sending it to server

        try {
            await fetch(`${hostUrl}/api/webchat/${token}/send`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    client_id: clientId,
                    body: text,
                    name: 'Web Visitor'
                })
            });
            pollMessages(); // Trigger faster poll to get bot's typing or instant reply
        } catch (e) {
            console.error('Failed to send message:', e);
            appendMessage('Failed to send message. Please try again.', 'in');
        } finally {
            input.disabled = false;
            sendBtn.disabled = false;
            input.focus();
        }
    };

    // Polling function
    let pollInterval;
    const pollMessages = async () => {
        if (!isChatOpen) return;

        try {
            const res = await fetch(`${hostUrl}/api/webchat/${token}/poll?client_id=${clientId}&last_id=${lastMessageId}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(m => {
                    // if direction is 'out' meant it's from bot/admin to user
                    // so we display it as 'in' from the user's perspective
                    if (m.id > lastMessageId && (m.direction === 'out' || m.sender === 'bot' || m.sender === 'admin')) {
                        appendMessage(m.body, 'in');
                    }
                    lastMessageId = Math.max(lastMessageId, m.id);
                });
            }
        } catch (e) {
            console.error('Polling error:', e);
        }
    };

    // 6. Event Listeners
    fabButton.addEventListener('click', toggleChat);
    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') sendMessage();
    });

    // Start background polling every 5 seconds if open
    setInterval(pollMessages, 5000);

    // Initial Welcome Message
    setTimeout(() => {
        if (body.children.length === 0) {
            appendMessage("Hi! I'm your AI assistant. How can I help you today?", 'in');
        }
    }, 500);

})();
