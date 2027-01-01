<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
$openWith = isset($_GET['with']) ? (int) $_GET['with'] : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js?v=2"></script>    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat System</title>
    <script>
    (function () {
        var t = localStorage.getItem('theme') ||
            (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', t);
    })();
</script>
<link rel="stylesheet" href="theme.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        /* =====================================================================
           Same design tokens / gradient system used on Home_Feed.php, so this
           page's colours follow the site theme. Only presentation changed —
           every #id referenced by the script below (chatList, chatHeader,
           messagesBox, messageInput, fileInput, sendBtn, searchConvo) is
           untouched, and the PHP + JS logic below is identical to before.

           LAYOUT FIX: the header+messages block is now wrapped in a proper
           flex column (.chat-thread) with min-height:0, so the messages
           list scrolls INSIDE its own box while the header stays put on
           top and the message-box (input/send) footer stays pinned at the
           bottom of #right-panel — nothing pushes past the panel's edge
           anymore, same behaviour as before this restyle.
           ===================================================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --cf-blue: #4f7dfa;
            --cf-violet: #8b6df8;
            --cf-grad: linear-gradient(135deg, var(--cf-blue), var(--cf-violet));
            --cf-pink: #f472b6;
            --radius-lg: 22px;
            --radius-md: 16px;
            --radius-sm: 12px;
        }

        html[data-theme="dark"] {
            --cf-bg-0: #05070d;
            --cf-bg-1: #0a0e1c;
            --cf-bg-2: #0d1326;
            --cf-glass: rgba(255, 255, 255, .045);
            --cf-glass-strong: rgba(255, 255, 255, .07);
            --cf-border: rgba(255, 255, 255, .09);
            --cf-text-hi: #f5f7ff;
            --cf-text-mid: #a6aec4;
            --cf-text-low: #6b7590;
            --cf-danger: #ef4463;
            --cf-danger-hover: #d8324f;
            --cf-input-bg: rgba(255, 255, 255, .05);
            --cf-shadow: rgba(0, 0, 0, .45);
            --cf-card-hover-shadow: rgba(79, 125, 250, .18);
        }

        html[data-theme="light"] {
            --cf-bg-0: #eef1fb;
            --cf-bg-1: #ffffff;
            --cf-bg-2: #ffffff;
            --cf-glass: rgba(79, 125, 250, .05);
            --cf-glass-strong: rgba(79, 125, 250, .09);
            --cf-border: rgba(15, 23, 42, .08);
            --cf-text-hi: #0f1629;
            --cf-text-mid: #52597a;
            --cf-text-low: #8991ab;
            --cf-danger: #ef4463;
            --cf-danger-hover: #d8324f;
            --cf-input-bg: rgba(15, 23, 42, .04);
            --cf-shadow: rgba(30, 41, 90, .12);
            --cf-card-hover-shadow: rgba(79, 125, 250, .14);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background:
                radial-gradient(1100px 550px at 88% -8%, rgba(139, 109, 248, .22), transparent 60%),
                radial-gradient(900px 500px at -5% 15%, rgba(79, 125, 250, .16), transparent 55%),
                var(--cf-bg-0);
            color: var(--cf-text-hi);
            display: flex;
            min-height: 100vh;
        }

        h1, h2, h3, h4, .logo { font-family: 'Poppins', 'Inter', sans-serif; }

        /* ---------- Sidebar (matches Home Feed) ---------- */
        aside {
            width: 264px;
            flex-shrink: 0;
            background: linear-gradient(180deg, var(--cf-bg-1), var(--cf-bg-0));
            border-right: 1px solid var(--cf-border);
            padding: 26px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 21px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 22px;
            padding: 0 6px;
        }

        .logo-mark {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
            border-radius: 10px;
            background: var(--cf-grad);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 6px 16px rgba(79, 125, 250, .35);
        }

        .logo-mark svg { width: 19px; height: 19px; stroke: #fff; }

        .logo span.grad {
            background: var(--cf-grad);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .theme-toggle {
            width: 40px;
            height: 40px;
            margin: 0 0 20px 6px;
            border-radius: 10px;
            border: 1px solid var(--cf-border);
            background: var(--cf-glass);
            color: var(--cf-text-hi);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
            cursor: pointer;
            transition: .25s;
        }

        .theme-toggle:hover {
            border-color: var(--cf-blue);
            background: var(--cf-glass-strong);
            transform: translateY(-1px);
        }

        nav {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        nav a {
            text-decoration: none;
            color: var(--cf-text-mid);
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 13px;
            border-radius: 10px;
            font-size: 14.5px;
            font-weight: 500;
            position: relative;
            transition: background-color .2s, color .2s, transform .15s;
        }

        nav a:hover { background: var(--cf-glass); color: var(--cf-text-hi); }
        nav a.active { background: var(--cf-glass-strong); color: var(--cf-text-hi); }
        nav a.active::before {
            content: "";
            position: absolute;
            left: -18px;
            top: 8px;
            bottom: 8px;
            width: 3px;
            border-radius: 3px;
            background: var(--cf-grad);
        }

        .nav-badge {
            margin-left: auto;
            background: var(--cf-grad);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            display: none;
        }

        .logout {
            padding-top: 14px;
            border-top: 1px solid var(--cf-border);
            margin-top: 14px;
        }

        .logout button {
            width: 100%;
            padding: 11px;
            border: 1px solid rgba(239, 68, 99, .35);
            border-radius: 10px;
            background: rgba(239, 68, 99, .1);
            color: var(--cf-danger);
            font-size: 14.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: .2s;
        }

        .logout button:hover { background: var(--cf-danger); color: white; }

        main {
            flex: 1;
            min-width: 0;
            padding: 34px 44px 40px;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        h2 {
            font-size: 30px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 6px;
            letter-spacing: -.02em;
            flex-shrink: 0;
        }

        .subtitle {
            color: var(--cf-text-mid);
            font-size: 15px;
            line-height: 1.5;
            margin-bottom: 25px;
            flex-shrink: 0;
        }

        /* ============================
           Chat layout — same structure/ids, recoloured to the Home Feed
           glass-card system.
           ============================ */
        .chat-container {
            display: flex;
            gap: 22px;
            height: 75vh;
            min-height: 0;
        }

        #left-panel,
        #right-panel {
            background: var(--cf-bg-2);
            color: var(--cf-text-hi);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px var(--cf-shadow);
            border: 1px solid var(--cf-border);
        }

        #left-panel {
            width: 320px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        #left-panel h3 {
            color: var(--cf-text-hi);
            font-size: 19px;
            margin-bottom: 16px;
            flex-shrink: 0;
        }

        #left-panel input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid var(--cf-border);
            background: var(--cf-input-bg);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 14.5px;
            color: var(--cf-text-hi);
            margin-bottom: 20px;
            transition: border-color .2s ease, box-shadow .2s ease;
            flex-shrink: 0;
        }

        #left-panel input::placeholder { color: var(--cf-text-low); }

        #left-panel input:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        #left-panel h4 {
            color: var(--cf-text-mid);
            font-weight: 700;
            margin-bottom: 13px;
            font-size: 12px;
            letter-spacing: .05em;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .chat-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            min-height: 0;
            flex: 1;
        }

        .chat-item {
            padding: 10px 14px;
            background: var(--cf-glass);
            color: var(--cf-text-mid);
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: background .18s ease, color .18s ease, box-shadow .18s ease, border-color .18s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            border: 1px solid var(--cf-border);
            font-size: 14.5px;
            font-weight: 500;
        }

        .chat-item:hover {
            background: var(--cf-glass-strong);
            color: var(--cf-text-hi);
            border-color: rgba(79, 125, 250, .35);
        }

        .chat-item.active {
            background: var(--cf-grad);
            color: white;
            border-color: transparent;
            box-shadow: 0 8px 16px -8px var(--cf-card-hover-shadow);
        }

        .chat-item .nav-badge {
            position: static;
            display: inline-flex;
            transform: none;
            margin-left: auto;
        }

        /* profile icon shown next to the chat name (list + header) */
        .chat-avatar {
            width: 38px;
            height: 38px;
            min-width: 38px;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cf-grad);
            color: white;
            font-weight: bold;
            font-size: 15px;
            flex-shrink: 0;
        }

        .chat-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .chat-item-name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .chat-header-inner {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .chat-header-inner .chat-avatar {
            width: 42px;
            height: 42px;
            min-width: 42px;
            font-size: 16px;
        }

        .chat-list p {
            opacity: .6;
            padding: 22px 8px;
            text-align: center;
            font-size: 13.5px;
            color: var(--cf-text-mid);
        }

        #right-panel {
            flex: 1;
            padding: 24px 26px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            min-height: 0;
            overflow: hidden;
        }

        /* Wraps the header + messages list so it can flex-grow to fill all
           the space above the fixed message-box footer, while itself being
           a bounded flex column that the messages list can scroll inside. */
        .chat-thread {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .chat-header {
            border-bottom: 1px solid var(--cf-border);
            padding-bottom: 16px;
            color: var(--cf-text-hi);
            font-weight: 700;
            font-size: 20px;
            font-family: 'Poppins', 'Inter', sans-serif;
            flex-shrink: 0;
        }

        .messages {
            flex: 1;
            padding: 20px 4px;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .message {
            max-width: 68%;
            width: fit-content;
            padding: 13px 16px;
            border-radius: var(--radius-md);
            margin-bottom: 12px;
            line-height: 1.55;
            font-size: 14.5px;

            /* keep every message strictly inside the bubble / chat column,
               regardless of long words, links, or filenames */
            overflow-wrap: anywhere;
            word-break: break-word;
            white-space: pre-wrap;
        }

        .received {
            background: var(--cf-glass);
            color: var(--cf-text-hi);
            border: 1px solid var(--cf-border);
            border-bottom-left-radius: 4px;
            align-self: flex-start;
        }

        .sent {
            background: var(--cf-grad);
            color: white;
            border-bottom-right-radius: 4px;
            align-self: flex-end;
            margin-left: auto;
            box-shadow: 0 8px 20px -10px var(--cf-card-hover-shadow);
        }

        .message-box {
            display: flex;
            gap: 12px;
            align-items: center;
            border-top: 1px solid var(--cf-border);
            padding-top: 20px;
            flex-shrink: 0;
        }

        .message-box input[type="text"] {
            flex: 1;
            min-width: 0;
            padding: 13px 15px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .message-box input[type="text"]::placeholder { color: var(--cf-text-low); }

        .message-box input[type="text"]:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        .message-box input[type="file"] {
            padding: 9px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            background: var(--cf-input-bg);
            color: var(--cf-text-mid);
            max-width: 170px;
            font-size: 13px;
        }

        .message-box button {
            padding: 13px 26px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--cf-grad);
            color: white;
            font-weight: 700;
            font-size: 14.5px;
            cursor: pointer;
            transition: filter .2s ease, transform .15s ease;
            white-space: nowrap;
        }

        .message-box button:hover { filter: brightness(1.1); }
        .message-box button:active { transform: scale(.97); }

        .message img {
            display: block;
            max-width: 220px;
            max-height: 220px;
            width: 100%;
            border-radius: var(--radius-sm);
            object-fit: cover;
        }

        /* thin themed scrollbars, matching Home Feed */
        .chat-list::-webkit-scrollbar,
        .messages::-webkit-scrollbar {
            width: 7px;
        }

        .chat-list::-webkit-scrollbar-thumb,
        .messages::-webkit-scrollbar-thumb {
            background: var(--cf-border);
            border-radius: 20px;
        }

        .chat-list::-webkit-scrollbar-thumb:hover,
        .messages::-webkit-scrollbar-thumb:hover {
            background: var(--cf-blue);
        }

        .chat-list::-webkit-scrollbar-track,
        .messages::-webkit-scrollbar-track {
            background: transparent;
        }

        @media(max-width:700px) {

            body {
                flex-direction: column;
            }

            aside {
                width: 100%;
                height: auto;
                position: relative;
                flex-direction: row;
                align-items: center;
                flex-wrap: wrap;
                padding: 16px;
            }

            .logo { margin-bottom: 0; }
            nav { flex-direction: row; flex-wrap: wrap; margin-top: 12px; width: 100%; }
            .logout { width: 100%; }

            main { padding: 22px 18px 40px; }

            .chat-container {
                flex-direction: column;
                height: auto;
            }

            #left-panel {
                width: 100%;
                max-height: 320px;
            }

            #right-panel {
                height: 65vh;
            }

            .message {
                max-width: 82%;
            }

            .message-box {
                flex-direction: column;
                align-items: stretch;
            }

            .message-box input,
            .message-box button {
                width: 100%;
            }
        }
    </style>

</head>

<body>

    <aside>

        <div>

            <div class="logo">
                <span class="logo-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><path d="M9 11l1.5 1.5L14 9"></path></svg>
                </span>
                Campus<span class="grad">Find</span>
            </div>

            <button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">🌙</button>

            <nav>
                <a href="Home_Feed.php">Home Feed</a>
                <a href="Create_Post.php">Post an Item</a>
                <a href="University_Map.html">University Map</a>
                <a href="Messages.php" class="active">Messages <span class="nav-badge" data-badge="messages"></span></a>
                <a href="profiledashboard.php">Profile</a>
                <a href="Settings.php">Settings</a>
                <a href="Notifications.php">Notifications <span class="nav-badge" id="navBadge"><?php echo unreadNotificationCount($me['id']); ?></span></a>

            </nav>

        </div>

        <div class="logout">
            <form action="api/logout.php" method="post" onsubmit="return confirm('Are you sure you want to logout?');">
                <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                <button type="submit">Logout</button>
            </form>
        </div>

    </aside>

    <main>

        <h2>Chat System</h2>

        <p class="subtitle">
            Communicate and resolve found or lost items easily.
        </p>

        <div class="chat-container">

            <div id="left-panel">

                <h3>Chats</h3>

                <input type="text" id="searchConvo" placeholder="Search Conversation">

                <h4>Active Conversations</h4>

                <div class="chat-list" id="chatList">
                    <p style="opacity:.6;padding:8px;">Loading...</p>
                </div>

            </div>

            <div id="right-panel">

                <div class="chat-thread">

                    <div class="chat-header" id="chatHeader">
                        Select a friend to start chatting
                    </div>

                    <div class="messages" id="messagesBox"></div>

                </div>

                <div class="message-box">
                    <input type="text" id="messageInput" placeholder="Write a message...">
                    <input type="file" id="fileInput" accept="image/*">
                    <button id="sendBtn">Send</button>
                </div>

            </div>

        </div>

    </main>

    <script src="theme.js"></script>
    <script>
        // Real friends + real messages now (api/messages_list.php, api/messages_thread.php,
        // api/messages_send.php) instead of the old hardcoded chatData object.

        const openWithId = <?php echo json_encode($openWith); ?>;

        const chatList = document.getElementById("chatList");
        const chatHeader = document.getElementById("chatHeader");
        const messagesBox = document.getElementById("messagesBox");
        const messageInput = document.getElementById("messageInput");
        const fileInput = document.getElementById("fileInput");
        const sendButton = document.getElementById("sendBtn");
        const searchInput = document.getElementById("searchConvo");

        let conversations = [];
        let currentFriendId = null;
        let pollTimer = null;
        let shownChat = "";   // what is currently drawn in the message box
        let shownFriendId = null;

        function escapeHtml(str) {
            const div = document.createElement("div");
            div.textContent = str;
            return div.innerHTML;
        }

        // Builds a small profile icon: uses the contact's photo if the API provides
        // one (photo / avatar / image), otherwise falls back to their initial so a
        // profile icon is always visible next to the name.
        function avatarHtml(name, photo) {
            const initial = (name || "?").trim().charAt(0).toUpperCase() || "?";
            if (photo) {
                return `<span class="chat-avatar">
                    <img src="${photo}" alt=""
                         onerror="this.parentElement.textContent='${initial}';">
                </span>`;
            }
            return `<span class="chat-avatar">${initial}</span>`;
        }

        async function loadConversations(selectId) {
            const res = await fetch("api/messages_list.php");
            const data = await res.json();
            if (!data.success) return;
            conversations = data.conversations;
            renderChatList();

            if (selectId && conversations.some(c => c.id === selectId)) {
                openChat(selectId);
            } else if (!currentFriendId && conversations.length > 0) {
                openChat(conversations[0].id);
            } else if (conversations.length === 0) {
                chatHeader.textContent = "Add some friends to start chatting";
            }
        }

        function renderChatList() {
            const keyword = searchInput.value.toLowerCase();
            const filtered = conversations.filter(c => c.name.toLowerCase().includes(keyword));

            if (filtered.length === 0) {
                chatList.innerHTML = '<p style="opacity:.6;padding:8px;">No conversations yet — add friends first.</p>';
                return;
            }

            chatList.innerHTML = filtered.map(c => `
                <div class="chat-item${c.id === currentFriendId ? ' active' : ''}" data-id="${c.id}">
                    ${avatarHtml(c.name, c.photo || c.avatar || c.image)}
                    <span class="chat-item-name">${c.name}</span>
                    ${c.unread > 0 ? `<span class="nav-badge">${c.unread}</span>` : ''}
                </div>
            `).join("");

            chatList.querySelectorAll(".chat-item").forEach(el => {
                el.addEventListener("click", () => openChat(parseInt(el.dataset.id, 10)));
            });
        }

        async function openChat(friendId) {
            currentFriendId = friendId;
            renderChatList();

            const res = await fetch("api/messages_thread.php?with=" + friendId);
            const data = await res.json();
            if (window.refreshNavBadges) window.refreshNavBadges(); // thread open marks messages read
            // The user may have clicked another chat while this one was loading
            if (friendId !== currentFriendId) return;
            if (!data.success) {
                chatHeader.textContent = data.message || "Couldn't load this conversation.";
                messagesBox.innerHTML = "";
                shownChat = "";
                shownFriendId = null;
                return;
            }

            // Nothing new: don't redraw, so the scroll position stays where it is
            const snapshot = JSON.stringify([friendId, data.messages]);
            if (snapshot === shownChat) {
                loadConversations();
                return;
            }

            // Jump to the bottom only for a newly opened chat, or if already near the bottom
            const oldTop = messagesBox.scrollTop;
            const stick = friendId !== shownFriendId ||
                messagesBox.scrollHeight - oldTop - messagesBox.clientHeight < 80;
            shownChat = snapshot;
            shownFriendId = friendId;

            chatHeader.innerHTML = `
                <div class="chat-header-inner">
                    ${avatarHtml(data.with.name, data.with.photo || data.with.avatar || data.with.image)}
                    <span>${data.with.name}</span>
                </div>
            `;
            messagesBox.innerHTML = "";

            data.messages.forEach(m => {
                const div = document.createElement("div");
                div.className = "message " + (m.fromMe ? "sent" : "received");

                if (m.image) {
                    const img = document.createElement("img");
                    if (stick) img.onload = () => { messagesBox.scrollTop = messagesBox.scrollHeight; };
                    img.src = m.image;
                    img.style.maxWidth = "220px";
                    img.style.borderRadius = "10px";
                    img.style.display = "block";
                    div.appendChild(img);
                    if (m.body) {
                        const p = document.createElement("div");
                        p.textContent = m.body;
                        div.appendChild(p);
                    }
                } else {
                    div.textContent = m.body;
                }

                messagesBox.appendChild(div);
            });

            messagesBox.scrollTop = stick ? messagesBox.scrollHeight : oldTop;

            // clear the unread badge for this conversation locally, then refresh from server
            loadConversations();
        }

        async function sendMessage() {
            if (!currentFriendId) {
                alert("Select a friend to message first.");
                return;
            }

            const text = messageInput.value.trim();
            const file = fileInput.files[0];

            if (text === "" && !file) {
                alert("Please write a message or select an image.");
                return;
            }

            const formData = new FormData();
            formData.append("receiver_id", currentFriendId);
            formData.append("body", text);
            if (file) formData.append("image", file);

            const res = await fetch("api/messages_send.php", { method: "POST", body: formData });
            const data = await res.json();

            if (!data.success) {
                alert(data.message || "Couldn't send that message.");
                return;
            }

            messageInput.value = "";
            fileInput.value = "";
            shownFriendId = null;   // after sending, always show the newest message
            openChat(currentFriendId);
        }

        sendButton.addEventListener("click", sendMessage);

        messageInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                sendMessage();
            }
        });

        searchInput.addEventListener("keyup", renderChatList);

        loadConversations(openWithId || null);
        function refreshChat() {
            // A hidden tab must not mark messages as read
            if (document.hidden) return;
            if (currentFriendId) openChat(currentFriendId);
            else loadConversations();
        }
        pollTimer = setInterval(refreshChat, 15000);
        document.addEventListener("visibilitychange", refreshChat);
    </script>

<script src="navbadges.js"></script>
</body>

</html>
