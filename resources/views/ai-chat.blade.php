<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chat Test - Military Grade</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #0f172a;
            color: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        .chat-container {
            width: 100%;
            max-width: 600px;
            background: #1e293b;
            border-radius: 12px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 80vh;
        }
        .chat-header {
            padding: 1.5rem;
            background: #334155;
            border-bottom: 1px solid #475569;
            text-align: center;
        }
        .chat-header h1 {
            margin: 0;
            font-size: 1.25rem;
            color: #38bdf8;
        }
        .chat-messages {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .message {
            max-width: 80%;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-size: 0.95rem;
            line-height: 1.5;
        }
        .message.user {
            align-self: flex-end;
            background: #0ea5e9;
            color: white;
        }
        .message.ai {
            align-self: flex-start;
            background: #334155;
            color: #f1f5f9;
            border: 1px solid #475569;
        }
        .message.error {
            align-self: center;
            background: #ef4444;
            color: white;
            font-weight: 600;
        }
        .chat-input {
            padding: 1.5rem;
            background: #1e293b;
            border-top: 1px solid #475569;
            display: flex;
            gap: 0.75rem;
        }
        input {
            flex: 1;
            background: #0f172a;
            border: 1px solid #475569;
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            outline: none;
        }
        input:focus {
            border-color: #38bdf8;
        }
        button {
            background: #38bdf8;
            color: #0f172a;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover {
            background: #0ea5e9;
        }
        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .typing {
            font-style: italic;
            color: #94a3b8;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <h1>AI Chat Integration Test</h1>
        </div>
        <div id="messages" class="chat-messages">
            <div class="message ai">Hello! I am your AI assistant. How can I help you today?</div>
        </div>
        <div class="chat-input">
            <input type="text" id="userInput" placeholder="Type your message..." autocomplete="off">
            <button id="sendBtn">Send</button>
        </div>
    </div>

    <script>
        const messagesDiv = document.getElementById('messages');
        const userInput = document.getElementById('userInput');
        const sendBtn = document.getElementById('sendBtn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function appendMessage(text, role) {
            const msg = document.createElement('div');
            msg.className = `message ${role}`;
            msg.textContent = text;
            messagesDiv.appendChild(msg);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }

        async function sendMessage() {
            const message = userInput.value.trim();
            if (!message) return;

            appendMessage(message, 'user');
            userInput.value = '';
            
            // Disable UI
            userInput.disabled = true;
            sendBtn.disabled = true;

            const typingIndicator = document.createElement('div');
            typingIndicator.className = 'typing';
            typingIndicator.textContent = 'AI is thinking...';
            messagesDiv.appendChild(typingIndicator);

            try {
                const response = await fetch('/api/ai/chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ message: message })
                });

                const data = await response.json();
                typingIndicator.remove();

                if (data.success) {
                    appendMessage(data.message, 'ai');
                } else {
                    appendMessage('Error: ' + (data.error || 'Unknown error occurred'), 'error');
                }
            } catch (error) {
                typingIndicator.remove();
                appendMessage('Error: Cound not connect to AI service.', 'error');
                console.error(error);
            } finally {
                userInput.disabled = false;
                sendBtn.disabled = false;
                userInput.focus();
            }
        }

        sendBtn.addEventListener('click', sendMessage);
        userInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });
    </script>
</body>
</html>
