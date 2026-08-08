<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
$openWith = isset($_GET['with']) ? (int) $_GET['with'] : 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages</title>

    <!-- Apply saved/preferred theme BEFORE first paint, to avoid a flash of the wrong theme -->
    <script>
        (function () {
            var t = localStorage.getItem('theme') ||
                (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>

    <link rel="stylesheet" href="theme.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Cambria, Cochin, Georgia, Times, 'Times New Roman', serif;
        }

        body {
            background: var(--color-app-bg);
            display: flex;
            min-height: 100vh;
        }

        /* ============================
           Sidebar
           ============================ */
        aside {
            width: 250px;
            background: var(--color-sidebar-bg);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo img {
            width: 180px;
        }

        nav {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        nav a {
            text-decoration: none;
            color: white;
            background: var(--color-sidebar-item-bg);
            padding: 12px;
            border-radius: 8px;
            font-size: 18px;
            transition: .3s;
            position: relative;
        }

        nav a:hover {
            background: white;
            color: black;
        }

        nav a.active {
            background: var(--color-icon-btn-bg);
            color: var(--color-app-bg);
            font-weight: bold;
        }

        .nav-badge {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--color-danger);
            color: white;
            font-size: 12px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 999px;
            display: none;
        }

        .logout button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: var(--color-danger);
            color: white;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .logout button:hover {
            background: var(--color-danger-hover);
        }

        /* ============================
           Main content
           ============================ */
        main {
            flex: 1;
            padding: 35px;
        }

        h2 {
            color: white;
            margin-bottom: 8px;
        }

        .subtitle {
            color: var(--color-muted-text);
            margin-bottom: 25px;
            font-size: 14.5px;
        }

        /* ============================
           Chat layout
           ============================ */
        .chat-container {
            display: flex;
            gap: 20px;
            height: 75vh;
        }

        #left-panel,
        #right-panel {
            background: var(--color-card-bg);
            color: var(--color-card-text);
            border-radius: 18px;
            box-shadow: 0 10px 26px var(--shadow-color);
        }

        #left-panel {
            width: 320px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        #left-panel h3 {
            color: var(--color-accent-text);
            font-size: 18px;
            margin-bottom: 14px;
        }

        #left-panel input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--color-placeholder-border);
            background: var(--color-app-bg-soft, var(--color-card-bg));
            border-radius: 10px;
            outline: none;
            font-size: 14.5px;
            color: var(--color-card-text);
            margin-bottom: 16px;
            transition: .2s ease;
        }

        #left-panel input:focus {
            border-color: var(--color-app-bg);
            box-shadow: 0 0 8px var(--color-primary);
        }

        #left-panel h4 {
            color: var(--color-muted-text);
            font-weight: 600;
            margin-bottom: 12px;
            font-size: 12px;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .chat-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            overflow-y: auto;
            min-height: 0;
        }

        .chat-item {
            padding: 12px 14px;
            background: var(--color-list-item-bg);
            color: var(--color-list-item-text);
            border-radius: 10px;
            cursor: pointer;
            transition: .18s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 14.5px;
            font-weight: 500;
        }

        .chat-item:hover {
            background: var(--color-app-bg);
            color: white;
        }

        .chat-item.active {
            background: var(--color-app-bg);
            color: white;
            box-shadow: 0 8px 16px -8px rgba(0, 0, 0, .5);
        }

        .empty-list {
            color: var(--color-muted-text);
            text-align: center;
            padding: 22px;
            font-size: 13.5px;
        }

        /* ============================
           Conversation panel
           ============================ */
        #right-panel {
            flex: 1;
            padding: 22px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
        }

        .chat-header {
            border-bottom: 1px solid var(--color-border);
            padding-bottom: 15px;
            color: var(--color-accent-text);
            font-weight: bold;
            font-size: 19px;
        }

        .messages {
            flex: 1;
            padding: 18px 4px;
            overflow-y: auto;
            overflow-x: hidden;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .message {
            max-width: 68%;
            width: fit-content;
            padding: 12px 15px;
            border-radius: 14px;
            margin-bottom: 12px;
            line-height: 1.5;
            font-size: 14.5px;
            overflow-wrap: anywhere;
            word-break: break-word;
            white-space: pre-wrap;
        }

        .received {
            background: var(--color-list-item-bg);
            color: var(--color-list-item-text);
            border-bottom-left-radius: 4px;
            align-self: flex-start;
        }

        .sent {
            background: var(--color-app-bg);
            color: white;
            border-bottom-right-radius: 4px;
            align-self: flex-end;
            margin-left: auto;
        }

        .message img {
            display: block;
            max-width: 220px;
            max-height: 220px;
            width: 100%;
            border-radius: 10px;
            object-fit: cover;
            margin-bottom: 6px;
        }

        .message-box {
            display: flex;
            gap: 10px;
            align-items: center;
            border-top: 1px solid var(--color-border);
            padding-top: 18px;
        }

        .message-box input[type="text"] {
            flex: 1;
            min-width: 0;
            padding: 12px 15px;
            border: 1px solid var(--color-placeholder-border);
            background: var(--color-card-bg);
            border-radius: 10px;
            outline: none;
            font-size: 14.5px;
            color: var(--color-card-text);
            transition: .2s ease;
        }

        .message-box input[type="text"]:focus {
            border-color: var(--color-app-bg);
            box-shadow: 0 0 8px var(--color-primary);
        }

        .message-box input[type="file"] {
            padding: 9px;
            border: 1px solid var(--color-placeholder-border);
            border-radius: 10px;
            background: var(--color-card-bg);
            color: var(--color-card-text);
            max-width: 160px;
            font-size: 13px;
        }

        .message-box button {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            background: var(--color-app-bg);
            color: white;
            font-weight: bold;
            font-size: 14.5px;
            cursor: pointer;
            transition: .2s ease;
            white-space: nowrap;
        }

        .message-box button:hover {
            background: var(--color-sidebar-item-bg);
        }

        .message-box button:active {
            transform: scale(.97);
        }

        .empty-chat {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--color-muted-text);
            font-size: 15px;
            text-align: center;
            padding: 20px;
        }

        /* ============================
           Scrollbars
           ============================ */
        ::-webkit-scrollbar {
            width: 7px;
        }

        ::-webkit-scrollbar-thumb {
            background: var(--color-placeholder-border);
            border-radius: 20px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--color-app-bg);
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        /* ============================
           Responsive
           ============================ */
        @media(max-width:600px) {
            body {
                flex-direction: column;
            }

            aside {
                width: 100%;
            }

            main {
                padding: 20px;
            }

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

            .message-box input[type="file"] {
                max-width: 100%;
            }
        }
    </style>

</head>

<body>

    <aside>

        <div>

            <div class="logo">
                <img src="cmpLOGO.jpeg" width="180">
            </div>

            <nav>
                <a href="Home_Feed.php">Home Feed</a>
                <a href="Create_Post.php">Post an Item</a>
                <a href="University_Map.html">University Map</a>
                <a href="Messages.php">Messages</a>
                <a href="friends.php">Friends</a>
                <a href="profiledashboard.php">Profile</a>
                <a href="Settings.php">Settings</a>
                <a href="Notifications.php">Notifications <span class="nav-badge" id="navBadge">0</span></a>
            </nav>

        </div>

        <div class="logout">
            <form action="api/logout.php" method="post" onsubmit="return confirm('Are you sure you want to logout?');">
                <button type="submit">Logout</button>
            </form>
        </div>

    </aside>

    <main>

        <h2>Messages</h2>

        <p class="subtitle">
            Chat with your friends about lost and found items.
        </p>

        <div class="chat-container">

            <div id="left-panel">

                <h3>Chats</h3>

                <input type="text" id="searchConvo" placeholder="Search Conversation">

                <h4>Active Conversations</h4>

                <div class="chat-list" id="chatList">
                    <p class="empty-list">Loading...</p>
                </div>

            </div>

            <div id="right-panel">

                <div style="display:flex; flex-direction:column; flex:1; min-height:0;">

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

    <script>
        // Real friends + real messages (api/messages_list.php, api/messages_thread.php,
        // api/messages_send.php).

        // Compresses the picked image into a JPEG data URL client-side — same
        // pipeline used for posts and profile photos. No GD needed server-side.
        function compressImage(file, maxWidth, quality) {
            return new Promise(function (resolve, reject) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = new Image();
                    img.onload = function () {
                        let width = img.width;
                        let height = img.height;
                        if (width > maxWidth) {
                            height = Math.round(height * (maxWidth / width));
                            width = maxWidth;
                        }
                        const canvas = document.createElement("canvas");
                        canvas.width = width;
                        canvas.height = height;
                        canvas.getContext("2d").drawImage(img, 0, 0, width, height);
                        resolve(canvas.toDataURL("image/jpeg", quality));
                    };
                    img.onerror = reject;
                    img.src = e.target.result;
                };
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }

        async function updateNavBadge() {
            try {
                const res = await fetch("api/notifications_list.php");
                const data = await res.json();
                const navBadge = document.getElementById("navBadge");
                if (navBadge && data.success) {
                    navBadge.textContent = data.unreadCount;
                    navBadge.style.display = data.unreadCount === 0 ? "none" : "inline-block";
                }
            } catch (e) { /* non-fatal */ }
        }

        // Highlight the current page's nav link
        document.querySelectorAll("nav a").forEach(function (link) {
            const currentPage = window.location.pathname.split("/").pop();
            const linkPage = link.getAttribute("href").split("/").pop();
            if (linkPage === currentPage) {
                link.classList.add("active");
            }
        });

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

        function escapeHtml(str) {
            const div = document.createElement("div");
            div.textContent = str;
            return div.innerHTML;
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
                messagesBox.innerHTML = `
                    <div class="empty-chat">
                        No conversations yet.<br>
                        Add friends from the Friends page to start chatting.
                    </div>
                `;
            }
        }

        function renderChatList() {
            const keyword = searchInput.value.toLowerCase();
            const filtered = conversations.filter(c => c.name.toLowerCase().includes(keyword));

            if (filtered.length === 0) {
                chatList.innerHTML = '<p class="empty-list">No conversations yet — add friends first.</p>';
                return;
            }

            chatList.innerHTML = filtered.map(c => `
                <div class="chat-item${c.id === currentFriendId ? ' active' : ''}" data-id="${c.id}">
                    <span>${escapeHtml(c.name)}</span>
                    ${c.unread > 0 ? `<span class="nav-badge" style="display:inline-block;position:static;">${c.unread}</span>` : ''}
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
            if (!data.success) {
                chatHeader.textContent = data.message || "Couldn't load this conversation.";
                return;
            }

            chatHeader.textContent = data.with.name;
            messagesBox.innerHTML = "";

            if (data.messages.length === 0) {
                messagesBox.innerHTML = `<div class="empty-chat">No messages yet. Say hi!</div>`;
            }

            data.messages.forEach(m => {
                const div = document.createElement("div");
                div.className = "message " + (m.fromMe ? "sent" : "received");

                if (m.image) {
                    const img = document.createElement("img");
                    img.src = m.image;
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

            messagesBox.scrollTop = messagesBox.scrollHeight;

            // clear the unread badge for this conversation locally, then refresh from server
            loadConversations();
            updateNavBadge();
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

            sendButton.disabled = true;

            try {
                let imageDataUrl = null;
                if (file) {
                    try {
                        imageDataUrl = await compressImage(file, 800, 0.75);
                    } catch (err) {
                        alert("Couldn't read that image. Please try a different photo.");
                        sendButton.disabled = false;
                        return;
                    }
                }

                const params = new URLSearchParams();
                params.append("receiver_id", currentFriendId);
                params.append("body", text);
                if (imageDataUrl) params.append("image", imageDataUrl);

                const res = await fetch("api/messages_send.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: params
                });

                // Read as text first so a non-JSON response (PHP warning/fatal
                // before the JSON) shows up in console instead of failing silently.
                const rawText = await res.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (parseErr) {
                    console.error("Send message: server did not return valid JSON. Raw response:\n", rawText);
                    alert("Server error while sending. Check the browser console (F12) for details.");
                    return;
                }

                if (!res.ok || !data.success) {
                    alert(data.message || `Couldn't send that message. (HTTP ${res.status})`);
                    return;
                }

                messageInput.value = "";
                fileInput.value = "";
                openChat(currentFriendId);
            } catch (networkErr) {
                console.error("Send message: network/fetch error:", networkErr);
                alert("Couldn't reach the server. Check your connection and try again.");
            } finally {
                sendButton.disabled = false;
            }
        }

        sendButton.addEventListener("click", sendMessage);

        messageInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                sendMessage();
            }
        });

        searchInput.addEventListener("keyup", renderChatList);

        updateNavBadge();
        loadConversations(openWithId || null);
        pollTimer = setInterval(() => {
            if (currentFriendId) openChat(currentFriendId);
            else loadConversations();
        }, 15000);
    </script>

</body>

</html>