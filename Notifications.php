<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications</title>

    <!-- Apply saved/preferred theme BEFORE first paint, to avoid a flash of the wrong theme -->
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
           every #id referenced by the script below (notifList, navBadge,
           friendsBadge, filter-btn, markAllBtn, clearAllBtn) is untouched, and
           the PHP + JS logic below is identical to before.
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
            --cf-unread-bg: rgba(79, 125, 250, .08);
            --cf-unread-hover-bg: rgba(79, 125, 250, .14);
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
            --cf-unread-bg: rgba(79, 125, 250, .06);
            --cf-unread-hover-bg: rgba(79, 125, 250, .1);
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
            text-align: left;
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

        nav a.active {
            background: var(--cf-glass-strong);
            color: var(--cf-text-hi);
            font-weight: 600;
        }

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
            position: static;
            margin-left: auto;
            transform: none;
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

        .logout button:hover {
            background: var(--cf-danger);
            color: white;
        }

        main {
            flex: 1;
            min-width: 0;
            padding: 34px 44px 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        main > h2,
        main > .subtitle {
            width: 100%;
            max-width: 820px;
        }

        .panel {
            width: 100%;
            max-width: 820px;
            background: var(--cf-bg-2);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px var(--cf-shadow);
            overflow: hidden;
        }

        h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 6px;
            letter-spacing: -.02em;
            max-width: 820px;
            width: 100%;
        }

        .subtitle {
            color: var(--cf-text-mid);
            font-size: 15px;
            margin-bottom: 25px;
            max-width: 820px;
            width: 100%;
        }

        .badge-summary {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 16px 25px 4px;
        }

        .badge-summary[hidden] {
            display: none;
        }

        .badge-summary a {
            padding: 8px 14px;
            border-radius: 999px;
            background: var(--cf-unread-bg);
            border: 1px solid rgba(79, 125, 250, .35);
            color: inherit;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
        }

        .badge-summary a:hover {
            background: var(--cf-unread-hover-bg);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 25px;
            border-bottom: 1px solid var(--cf-border);
            flex-wrap: wrap;
            gap: 12px;
        }

        .panel-header h3 {
            color: var(--cf-text-hi);
        }

        .filters {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-btn {
            border: 1px solid var(--cf-border);
            background: var(--cf-glass);
            color: var(--cf-text-mid);
            padding: 8px 16px;
            border-radius: 999px;
            font-size: 13.5px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            transition: .2s;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background: var(--cf-grad);
            color: white;
            border-color: transparent;
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .header-actions button {
            border: 1px solid var(--cf-border);
            background: var(--cf-glass);
            color: var(--cf-text-hi);
            padding: 8px 14px;
            border-radius: var(--radius-sm);
            font-size: 13.5px;
            font-family: inherit;
            cursor: pointer;
            font-weight: 600;
            transition: .2s;
        }

        .header-actions button:hover {
            background: var(--cf-grad);
            color: white;
            border-color: transparent;
        }

        .notif-list {
            display: flex;
            flex-direction: column;
            max-height: 70vh;
            overflow-y: auto;
        }

        .notif-item {
            display: flex;
            gap: 15px;
            padding: 18px 25px;
            border-bottom: 1px solid var(--cf-border);
            cursor: pointer;
            transition: .2s;
            position: relative;
        }

        .notif-item:hover {
            background: var(--cf-glass);
        }

        .notif-item.unread {
            background: var(--cf-unread-bg);
        }

        .notif-item.unread:hover {
            background: var(--cf-unread-hover-bg);
        }

        .notif-icon {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }

        .icon-message { background: linear-gradient(135deg, #6d5ad6, #4f7dfa); }
        .icon-item { background: linear-gradient(135deg, #34c784, #22a06b); }
        .icon-friend { background: linear-gradient(135deg, #f6b93b, #e6961e); }
        .icon-admin { background: linear-gradient(135deg, #ef4463, #d8324f); }
        .icon-post { background: linear-gradient(135deg, #4f7dfa, #8b6df8); }
        .icon-like { background: linear-gradient(135deg, #f472b6, #e13c82); }
        .icon-settings { background: linear-gradient(135deg, #8991ab, #6b7590); }

        .notif-body {
            flex: 1;
        }

        .notif-text {
            color: var(--cf-text-hi);
            margin-bottom: 4px;
            font-size: 14.5px;
        }

        .notif-time {
            color: var(--cf-text-low);
            font-size: 12.5px;
        }

        .unread-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--cf-grad);
            align-self: center;
        }

        .delete-btn {
            background: none;
            border: none;
            color: var(--cf-text-low);
            font-size: 18px;
            cursor: pointer;
            align-self: center;
            padding: 4px 8px;
            border-radius: 6px;
            transition: .2s;
        }

        .delete-btn:hover {
            color: var(--cf-danger);
            background: rgba(239, 68, 99, .12);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--cf-text-mid);
        }

        /* thin themed scrollbar, matching Home Feed */
        .notif-list::-webkit-scrollbar { width: 7px; }
        .notif-list::-webkit-scrollbar-thumb { background: var(--cf-border); border-radius: 20px; }
        .notif-list::-webkit-scrollbar-thumb:hover { background: var(--cf-blue); }
        .notif-list::-webkit-scrollbar-track { background: transparent; }

        @media(max-width:500px) {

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

            main { padding: 22px 18px 50px; }

            .panel-header {
                flex-direction: column;
                align-items: flex-start;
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
                <a href="Messages.php">Messages <span class="nav-badge" data-badge="messages"></span></a>
                <a href="friends.php" id="friendsNavLink">
    Friends
    <span class="nav-badge" id="friendsBadge">0</span>
</a>
                <a href="profiledashboard.php">Profile</a>
                <a href="Settings.php">Settings</a>
                <a href="Notifications.php" class="active">Notifications <span class="nav-badge" id="navBadge"><?php echo unreadNotificationCount($me['id']); ?></span>
                </a>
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

        <h2>Notifications</h2>

        <p class="subtitle">
            Stay updated on messages, feed activity, likes, and account changes.
        </p>

        <div class="panel">

            <div class="panel-header">

                <div class="filters">
                    <button class="filter-btn active" data-filter="all">All</button>
                    <button class="filter-btn" data-filter="unread">Unread</button>
                    <button class="filter-btn" data-filter="message">Messages</button>
                    <button class="filter-btn" data-filter="friend">Friend Requests</button>
                    <button class="filter-btn" data-filter="post">Feed Posts</button>
                    <button class="filter-btn" data-filter="like">Likes</button>
                </div>

                <div class="header-actions">
                    <button id="markAllBtn">Mark all as read</button>
                    <button id="clearAllBtn">Clear all</button>
                </div>

            </div>

            <div class="badge-summary" id="badgeSummary" hidden></div>

            <div class="notif-list" id="notifList"></div>

        </div>

    </main>

    <script src="theme.js"></script>

    <!-- ============================================================
         Notification script wrapped in an IIFE (function(){ ... })()
         so its top-level const/let declarations (notifList, navBadge,
         notifications, etc.) can't collide with theme.js or any other
         script on the page.

         TIMEZONE FIX: formatTimeAgo() below now expects `time` to
         already be a proper UTC ISO-8601 string with a trailing "Z"
         (e.g. "2026-08-28T04:12:00Z"), as emitted by the fixed
         api/notifications_list.php. Passing that directly to
         `new Date(...)` lets the browser correctly convert it to the
         viewer's local time. Previously the raw MySQL "Y-m-d H:i:s"
         string was naively turned into an ISO-looking string with no
         "Z", so the browser parsed it as LOCAL time even though it
         was actually UTC — producing the wrong "X hours ago" values.

         NOTE: formatTimeAgo() is kept as-is (unused values simply are
         no longer rendered in the notif item markup below), so nothing
         about its logic changed — only the "X ago" line under each
         notification's text was removed from the rendered card.
         ============================================================ -->
    <script>
    (function () {

        const notifList = document.getElementById("notifList");
        const navBadge = document.getElementById("navBadge");
        let lastUnreadCount = null;   // unread count from the last full list load
        const friendsBadge = document.getElementById("friendsBadge");
        const filterBtns = document.querySelectorAll(".filter-btn");
        const markAllBtn = document.getElementById("markAllBtn");
        const clearAllBtn = document.getElementById("clearAllBtn");

        let notifications = [];
        let currentFilter = "all";

        const icons = {
            message: "💬",
            item: "📦",
            friend: "👥",
            admin: "🛡️",
            post: "📝",
            like: "❤️",
            settings: "⚙️"
        };

        function formatTimeAgo(isoTime) {

            if (!isoTime) return "";

            // FIX: isoTime now arrives already as a proper UTC ISO string
            // (e.g. "2026-08-28T04:12:00Z") from the fixed
            // notifications_list.php, so we pass it to Date() directly —
            // no more manual "T" replacement, which used to strip away
            // timezone info and cause browsers to treat the UTC
            // timestamp as if it were local time.
            const timestamp = new Date(isoTime).getTime();

            if (isNaN(timestamp)) return "";

            const seconds = Math.floor(
                (Date.now() - timestamp) / 1000
            );

            if (seconds < 60) {
                return "Just now";
            }

            const minutes = Math.floor(seconds / 60);

            if (minutes < 60) {
                return minutes +
                    (minutes === 1
                        ? " minute ago"
                        : " minutes ago");
            }

            const hours = Math.floor(minutes / 60);

            if (hours < 24) {
                return hours +
                    (hours === 1
                        ? " hour ago"
                        : " hours ago");
            }

            const days = Math.floor(hours / 24);

            if (days < 7) {
                return days +
                    (days === 1
                        ? " day ago"
                        : " days ago");
            }

            const weeks = Math.floor(days / 7);

            if (weeks < 4) {
                return weeks +
                    (weeks === 1
                        ? " week ago"
                        : " weeks ago");
            }

            const months = Math.floor(days / 30);

            if (months < 12) {
                return months +
                    (months === 1
                        ? " month ago"
                        : " months ago");
            }

            const years = Math.floor(days / 365);

            return years +
                (years === 1
                    ? " year ago"
                    : " years ago");
        }

        // Navbar badges come from navbadges.js, which polls the lightweight
        // api/badge_counts.php. These wrappers just ask it to refresh now.
        // Navbar badges come from navbadges.js, which polls the lightweight
        // api/badge_counts.php. These wrappers just ask it to refresh now.
        async function updateNavBadge() {
            if (window.refreshNavBadges) await window.refreshNavBadges();
        }

        async function updateFriendsBadge() {
            if (window.refreshNavBadges) await window.refreshNavBadges();
        }

        // Unread messages / pending friend requests summary at the top of the panel,
        // fed by the same badge_counts.php data (see the "badges:updated" listener).
        function renderBadgeSummary(d) {
            const box = document.getElementById("badgeSummary");
            if (!box) return;
            const parts = [];
            const msgs = Number(d.messages) || 0;
            const reqs = Number(d.friends) || 0;
            if (msgs > 0) {
                parts.push('<a href="Messages.php">💬 ' + msgs + ' unread message' + (msgs === 1 ? '' : 's') + '</a>');
            }
            if (reqs > 0) {
                parts.push('<a href="friends.php?tab=requests">👥 ' + reqs + ' pending friend request' + (reqs === 1 ? '' : 's') + '</a>');
            }
            box.innerHTML = parts.join("");
            box.hidden = parts.length === 0;
        }

        function updateBadge(unreadCount) {

            if (!navBadge) return;

            unreadCount =
                Number(unreadCount) || 0;

            navBadge.textContent =
                unreadCount;

            navBadge.style.display =
                unreadCount === 0
                    ? "none"
                    : "inline-block";
        }

        async function loadNotifications() {

            try {

                const res = await fetch(
                    "api/notifications_list.php",
                    {
                        cache: "no-store"
                    }
                );

                if (!res.ok) {
                    throw new Error(
                        "HTTP error: " + res.status
                    );
                }

                const data = await res.json();

                if (!data.success) {
                    return;
                }

                notifications =
                    Array.isArray(data.notifications)
                        ? data.notifications
                        : [];

                updateBadge(data.unreadCount);
                lastUnreadCount = Number(data.unreadCount) || 0;

                renderNotifications();

                // keep the navbar (and other badges) in step with what was just read/cleared
                if (window.refreshNavBadges) window.refreshNavBadges();

            } catch (error) {

                console.error(
                    "Failed to load notifications:",
                    error
                );
            }
        }

        function renderNotifications() {

            if (!notifList) return;

            notifList.innerHTML = "";

            let filtered = notifications;

            if (currentFilter === "unread") {

                filtered =
                    notifications.filter(
                        n => !n.read
                    );

            } else if (
                currentFilter !== "all"
            ) {

                filtered =
                    notifications.filter(
                        n => n.type === currentFilter
                    );
            }

            if (filtered.length === 0) {

                notifList.innerHTML = `
                    <div class="empty-state">
                        No notifications here.
                    </div>
                `;

                return;
            }

            filtered.forEach(n => {

                const item =
                    document.createElement("div");

                item.className =
                    "notif-item" +
                    (n.read ? "" : " unread");

                item.innerHTML = `
                    <div class="notif-icon icon-${n.type}">
                        ${icons[n.type] || "🔔"}
                    </div>

                    <div class="notif-body">

                        <div class="notif-text">
                            ${n.text}
                        </div>

                    </div>

                    ${
                        !n.read
                            ? '<div class="unread-dot"></div>'
                            : ""
                    }

                    <button
                        class="delete-btn"
                        title="Delete"
                        type="button"
                    >
                        &times;
                    </button>
                `;

                item.addEventListener(
                    "click",
                    async function (e) {

                        if (
                            e.target.classList.contains(
                                "delete-btn"
                            )
                        ) {
                            return;
                        }

                        if (!n.read) {

                            try {

                                await fetch(
                                    "api/notifications_read.php",
                                    {
                                        method: "POST",

                                        headers: {
                                            "Content-Type":
                                                "application/x-www-form-urlencoded"
                                        },

                                        body:
                                            "id=" +
                                            encodeURIComponent(n.id)
                                    }
                                );

                            } catch (error) {

                                console.error(
                                    "Failed to mark notification as read:",
                                    error
                                );
                            }
                        }

                        if (n.type === "friend") {

                            window.location.href =
                                "friends.php?tab=requests";

                        } else if (n.link) {

                            window.location.href =
                                n.link;

                        } else {

                            await loadNotifications();
                        }
                    }
                );

                const deleteBtn =
                    item.querySelector(".delete-btn");

                deleteBtn.addEventListener(
                    "click",
                    async function (e) {

                        e.stopPropagation();

                        try {

                            await fetch(
                                "api/notifications_delete.php",
                                {
                                    method: "POST",

                                    headers: {
                                        "Content-Type":
                                            "application/x-www-form-urlencoded"
                                    },

                                    body:
                                        "id=" +
                                        encodeURIComponent(n.id)
                                }
                            );

                            await loadNotifications();

                        } catch (error) {

                            console.error(
                                "Failed to delete notification:",
                                error
                            );
                        }
                    }
                );

                notifList.appendChild(item);

            });
        }

        filterBtns.forEach(btn => {

            btn.addEventListener(
                "click",
                function () {

                    filterBtns.forEach(
                        b => b.classList.remove("active")
                    );

                    btn.classList.add("active");

                    currentFilter =
                        btn.dataset.filter;

                    renderNotifications();
                }
            );

        });

        if (markAllBtn) {

            markAllBtn.addEventListener(
                "click",
                async function () {

                    try {

                        await fetch(
                            "api/notifications_read.php",
                            {
                                method: "POST"
                            }
                        );

                        await loadNotifications();

                    } catch (error) {

                        console.error(
                            "Failed to mark all notifications as read:",
                            error
                        );
                    }
                }
            );
        }

        if (clearAllBtn) {

            clearAllBtn.addEventListener(
                "click",
                async function () {

                    if (
                        !confirm(
                            "Clear all notifications?"
                        )
                    ) {
                        return;
                    }

                    try {

                        await fetch(
                            "api/notifications_delete.php",
                            {
                                method: "POST"
                            }
                        );

                        await loadNotifications();

                    } catch (error) {

                        console.error(
                            "Failed to clear notifications:",
                            error
                        );
                    }
                }
            );
        }

        document
            .querySelectorAll("nav a")
            .forEach(function (link) {

                const currentPage =
                    window.location.pathname
                        .split("/")
                        .pop()
                        .toLowerCase();

                const linkPage =
                    link.getAttribute("href")
                        .split("/")
                        .pop()
                        .toLowerCase();

                if (
                    linkPage === currentPage
                ) {

                    link.classList.add("active");
                }
            });

        loadNotifications();

        // navbadges.js polls api/badge_counts.php (every 15s + when the tab regains focus)
        // and fires "badges:updated". The full list is reloaded only when the unread
        // notification count actually changes, instead of polling the heavy list endpoints.
        window.addEventListener("badges:updated", function (e) {
            const d = e.detail || {};
            renderBadgeSummary(d);
            const unread = Number(d.notifications) || 0;
            if (lastUnreadCount !== null && unread !== lastUnreadCount) {
                loadNotifications();
            }
        });

    })();
    </script>

<script src="navbadges.js"></script>
</body>

</html>
