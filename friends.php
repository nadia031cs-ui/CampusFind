<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js?v=2"></script>    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friends</title>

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
           every #id/.class referenced by the script below (friendsTable,
           requestTable, findResults, tab-btn, view, friendsBadge, navBadge,
           requestsTabBadge, search inputs, action-btn, etc.) is untouched, and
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
            --cf-success: #34c784;
            --cf-success-hover: #22a06b;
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
            --cf-success: #22a06b;
            --cf-success-hover: #1b8459;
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

        nav a .nav-badge {
            position: static !important;
            right: auto !important;
            top: auto !important;
            transform: none !important;
            margin-left: auto;
            background: var(--cf-grad) !important;
            color: white !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 2px 8px !important;
            border-radius: 999px !important;
            display: none;
            z-index: 5;
        }

        #logout {
            padding-top: 14px;
            border-top: 1px solid var(--cf-border);
            margin-top: 14px;
        }

        #logout button {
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

        #logout button:hover {
            background: var(--cf-danger);
            color: white;
        }

        /* ---------- Main ---------- */

        main {
            flex: 1;
            min-width: 0;
            padding: 34px 44px 60px;
            display: flex;
            flex-direction: column;
        }

        h2 {
            font-size: 30px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 6px;
            letter-spacing: -.02em;
        }

        .subtitle {
            color: var(--cf-text-mid);
            font-size: 15px;
            margin-bottom: 25px;
        }

        /* ---------- Tab switcher ---------- */

        .tab-switcher {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 11px 20px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            background: var(--cf-glass);
            color: var(--cf-text-mid);
            font-size: 14.5px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: .2s;
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .tab-btn:hover {
            background: var(--cf-glass-strong);
            color: var(--cf-text-hi);
        }

        .tab-btn.active {
            background: var(--cf-grad);
            color: white;
            border-color: transparent;
            box-shadow: 0 8px 20px -10px var(--cf-card-hover-shadow);
        }

        /* Small red count badge that sits on the "Friend Requests" tab button,
           right next to the label — same red pill used for the nav badges. */
        .tab-badge {
            display: none;
            background: var(--cf-danger);
            color: white;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            margin-left: 8px;
            vertical-align: middle;
        }

        .view {
            display: none;
        }

        .view.active {
            display: block;
        }

        /* ---------- Search bars ---------- */

        .search-bar,
        .top-search {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
        }

        .search-bar input,
        .top-search input {
            flex: 1;
            padding: 13px 15px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 15px;
            font-family: inherit;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
            transition: border-color .2s, box-shadow .2s;
        }

        .search-bar input::placeholder,
        .top-search input::placeholder { color: var(--cf-text-low); }

        .search-bar input:focus,
        .top-search input:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        .search-bar button,
        .top-search button {
            padding: 13px 25px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--cf-grad);
            color: white;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: filter .2s;
        }

        .search-bar button:hover,
        .top-search button:hover {
            filter: brightness(1.1);
        }

        /* ---------- Card ---------- */

        .card {
            background: var(--cf-bg-2);
            color: var(--cf-text-hi);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: 0 10px 30px var(--cf-shadow);
        }

        .card h3 {
            color: var(--cf-text-hi);
            font-size: 19px;
            margin-bottom: 8px;
        }

        .card > p.desc {
            color: var(--cf-text-mid);
            font-size: 14.5px;
            margin-bottom: 25px;
        }

        /* ---------- Find Friends search form ---------- */

        .search-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .field {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            font-size: 12.5px;
            letter-spacing: .03em;
            text-transform: uppercase;
            color: var(--cf-text-mid);
            margin-bottom: 7px;
        }

        .search-form input,
        .search-form select {
            padding: 12px 14px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 14.5px;
            font-family: inherit;
            transition: .2s;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
        }

        .search-form input:focus,
        .search-form select:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        .results {
            grid-column: 1 / 3;
            margin-top: 20px;
            padding: 20px;
            background: var(--cf-glass);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-md);
            min-height: 250px;
        }

        .results h4 {
            color: var(--cf-text-hi);
            margin-bottom: 15px;
        }

        .user-card {
            background: var(--cf-bg-2);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-md);
            padding: 18px;
            margin-bottom: 15px;
            box-shadow: 0 6px 16px var(--cf-shadow);
            transition: border-color .2s, transform .2s;
        }

        .user-card:hover {
            border-color: rgba(79, 125, 250, .35);
            transform: translateY(-2px);
        }

        .user-card h4 {
            color: var(--cf-text-hi);
            margin-bottom: 10px;
        }

        .user-card p {
            margin: 5px 0;
            color: var(--cf-text-mid);
            font-size: 14px;
        }

        .user-card p strong {
            color: var(--cf-text-hi);
        }

        .user-card button {
            margin-top: 12px;
            background: var(--cf-grad);
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: filter .2s;
        }

        .user-card button:hover:not(:disabled) {
            filter: brightness(1.1);
        }

        .user-card button:disabled {
            background: var(--cf-glass-strong);
            color: var(--cf-text-low);
            cursor: not-allowed;
        }

        /* ---------- Tables (Friends / Friend Requests) ---------- */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--cf-glass);
            color: var(--cf-text-mid);
            padding: 14px 15px;
            text-align: left;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
            border-bottom: 1px solid var(--cf-border);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--cf-border);
            color: var(--cf-text-hi);
            font-size: 14.5px;
        }

        tr:hover td {
            background: var(--cf-glass);
        }

        .action-btn {
            border: none;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            color: white;
            cursor: pointer;
            transition: filter .2s, transform .15s;
            font-size: 13.5px;
            font-weight: 600;
            font-family: inherit;
        }

        .action-btn:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
        }

        .action-btn.message-btn,
        .action-btn.accept-btn {
            background: linear-gradient(135deg, var(--cf-success), var(--cf-success-hover));
        }

        .action-btn.remove-btn,
        .action-btn.delete-btn {
            background: linear-gradient(135deg, var(--cf-danger), var(--cf-danger-hover));
            margin-left: 8px;
        }

        .empty-message {
            text-align: center;
            color: var(--cf-text-mid);
            padding: 40px;
            font-size: 15.5px;
        }

        /* ---------- Responsive ---------- */

        @media (max-width:900px) {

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
            #logout { width: 100%; }

            main {
                padding: 20px;
            }

            .search-form {
                grid-template-columns: 1fr;
            }

            .results {
                grid-column: auto;
            }

            .search-bar,
            .top-search {
                flex-direction: column;
            }

            .search-bar button,
            .top-search button {
                width: 100%;
            }

            table {
                display: block;
                overflow-x: auto;
            }

            .action-btn {
                width: 100%;
                margin: 5px 0;
            }

            .remove-btn,
            .delete-btn {
                margin-left: 0;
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
                <a href="friends.php">Friends <span class="nav-badge" id="friendsBadge">0</span></a>
                <a href="profiledashboard.php">Profile</a>
                <a href="Settings.php">Settings</a>
                <a href="Notifications.php">Notifications <span class="nav-badge" id="navBadge">0</span></a>
            </nav>
        </div>

        <div id="logout">
            <button>Logout</button>
        </div>

    </aside>

    <main>

        <h2>Friends</h2>
        <p class="subtitle">Connect with students and teachers at the university.</p>

        <div class="tab-switcher">
            <button class="tab-btn active" data-view="friendsView">Friends</button>
            <button class="tab-btn" data-view="findFriendsView">Find Friends</button>
            <button class="tab-btn" data-view="requestsView">Friend Requests <span class="tab-badge" id="requestsTabBadge">0</span></button>
        </div>

        <!-- ===== Friends view ===== -->
        <div id="friendsView" class="view active">

            <div class="search-bar">
                <input type="text" id="friendsSearchInput" placeholder="Search your friends...">
                <button id="friendsSearchBtn">Go</button>
            </div>

            <div class="card">
                <h3>Your Friends</h3>
                <p class="desc">Stay updated with the people you're connected to.</p>

                <table>
                    <thead>
                        <tr>
                            <th>Friends</th>
                            <th>Department</th>
                            <th>Campus ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="friendsTable">
                        <tr>
                            <td colspan="4" class="empty-message">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

        <!-- ===== Find Friends view ===== -->
        <div id="findFriendsView" class="view">

            <div class="top-search">
                <input type="text" id="topSearch" placeholder="Search anything...">
                <button id="topSearchBtn">Go</button>
            </div>

            <div class="card">
                <h3>Find Friends</h3>
                <p class="desc">Search for students and teachers at the university and connect with them.</p>

                <div class="search-form">

                    <div class="field">
                        <label>Email Address</label>
                        <input type="email" id="emailInput" placeholder="Search Email">
                    </div>

                    <div class="field">
                        <label>Department</label>
                        <select id="departmentInput">
                            <option value="">All Departments</option>
                            <option value="CSE">CSE</option>
                            <option value="BBA">BBA</option>
                            <option value="ENG">ENG</option>
                            <option value="LAW">LAW</option>
                            <option value="SWE">SWE</option>
                            <option value="DS">DS</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>ID</label>
                        <input type="text" id="idInput" placeholder="Search ID">
                    </div>

                    <div class="field">
                        <label>Name</label>
                        <input type="text" id="nameInput" placeholder="Search Name">
                    </div>

                    <div class="results" id="findResults">
                        <h4>Search Results</h4>
                        <p style="color:var(--cf-text-mid);">Use the search fields above to find students.</p>
                    </div>

                </div>
            </div>

        </div>

        <!-- ===== Friend Requests view ===== -->
        <div id="requestsView" class="view">

            <div class="search-bar">
                <input type="text" id="requestsSearchInput" placeholder="Search friend requests...">
                <button id="requestsSearchBtn">Go</button>
            </div>

            <div class="card">
                <h3>Friend Requests</h3>
                <p class="desc">Accept or remove incoming friend requests.</p>

                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Campus ID</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="requestTable">
                        <tr>
                            <td colspan="4" class="empty-message">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>

    </main>

    <script src="theme.js"></script>

    <script>
        const CURRENT_USER_ID = <?php echo (int) $me['id']; ?>;

        /* ---------- Nav highlight (same page => active) ---------- */
        document.querySelectorAll("nav a").forEach(function (link) {
            const currentPage = window.location.pathname.split("/").pop();
            const linkPage = link.getAttribute("href").split("/").pop();
            if (linkPage === currentPage) {
                link.classList.add("active");
            }
        });

        /* ---------- Notifications badge ---------- */
        async function updateNavBadge() {
            // Badges now come from navbadges.js (one lightweight api/badge_counts.php request).
            if (window.refreshNavBadges) await window.refreshNavBadges();
        }
        updateNavBadge();

        /* ---------- Friend-request badges (nav "Friends" link + the
           "Friend Requests" tab button) — same live-count pattern as the
           notifications badge above, kept in sync from one shared setter. ---------- */
        function setFriendReqBadges(count) {
            const navBadge = document.getElementById("friendsBadge");
            if (navBadge) {
                navBadge.textContent = count;
                navBadge.style.display = count === 0 ? "none" : "inline-block";
            }
            const tabBadge = document.getElementById("requestsTabBadge");
            if (tabBadge) {
                tabBadge.textContent = count;
                tabBadge.style.display = count === 0 ? "none" : "inline-block";
            }
        }

        async function updateFriendReqBadges() {
            // Badges now come from navbadges.js (one lightweight api/badge_counts.php request).
            if (window.refreshNavBadges) await window.refreshNavBadges();
        }
        updateFriendReqBadges();

        /* ---------- Logout ---------- */
        document.querySelector("#logout button").addEventListener("click", function () {
            if (confirm("Are you sure you want to logout?")) {
                cfLogout();
            }
        });

        /* =====================================================
           TAB SWITCHER
        ===================================================== */
        const tabButtons = document.querySelectorAll(".tab-btn");
        const views = {
            friendsView: document.getElementById("friendsView"),
            findFriendsView: document.getElementById("findFriendsView"),
            requestsView: document.getElementById("requestsView"),
        };
        let currentView = "friendsView";

        function switchView(viewId) {
            currentView = viewId;

            // Only the matching view/tab is ever marked active — every other
            // view and tab button is explicitly turned off first, so exactly
            // one of the 3 buttons (Friends / Find Friends / Friend Requests)
            // is ever highlighted at a time.
            Object.keys(views).forEach(function (key) {
                views[key].classList.toggle("active", key === viewId);
            });
            tabButtons.forEach(function (btn) {
                btn.classList.toggle("active", btn.dataset.view === viewId);
            });

            if (viewId === "friendsView") loadFriends();
            if (viewId === "findFriendsView") searchUsers();
            if (viewId === "requestsView") loadRequests();
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener("click", function () {
                switchView(btn.dataset.view);
            });
        });

        /* =====================================================
           FRIENDS VIEW  (api/friends_list.php + api/friends_remove.php)
        ===================================================== */
        let friends = [];
        const friendsTable = document.getElementById("friendsTable");
        const friendsSearchInput = document.getElementById("friendsSearchInput");
        const friendsSearchBtn = document.getElementById("friendsSearchBtn");

        function displayFriends(list) {
            friendsTable.innerHTML = "";

            if (list.length === 0) {
                friendsTable.innerHTML = `
                    <tr><td colspan="4" class="empty-message">No friends to display.</td></tr>
                `;
                return;
            }

            list.forEach(function (friend) {
                const row = document.createElement("tr");
                row.innerHTML = `
                    <td>${friend.name}</td>
                    <td>${friend.department || 'N/A'}</td>
                    <td>${friend.studentId || 'N/A'}</td>
                    <td>
                        <button class="action-btn message-btn">Message</button>
                        <button class="action-btn remove-btn">Unfriend</button>
                    </td>
                `;

                row.querySelector(".message-btn").addEventListener("click", function () {
                    window.location.href = "Messages.php?with=" + friend.id;
                });

                row.querySelector(".remove-btn").addEventListener("click", async function () {
                    if (!confirm("Remove " + friend.name + " from your friends?")) return;
                    await fetch("api/friends_remove.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: "friend_id=" + friend.id
                    });
                    loadFriends();
                });

                friendsTable.appendChild(row);
            });
        }

        function searchFriends() {
            const keyword = friendsSearchInput.value.toLowerCase();
            const filtered = friends.filter(function (friend) {
                return friend.name.toLowerCase().includes(keyword) ||
                    (friend.department || '').toLowerCase().includes(keyword) ||
                    (friend.studentId || '').toLowerCase().includes(keyword);
            });
            displayFriends(filtered);
        }

        async function loadFriends() {
            const res = await fetch("api/friends_list.php");
            const data = await res.json();
            if (!data.success) return;
            friends = data.friends;
            searchFriends();
        }

        friendsSearchInput.addEventListener("keyup", searchFriends);
        friendsSearchBtn.addEventListener("click", searchFriends);

        /* =====================================================
           FIND FRIENDS VIEW  (api/friends_search.php + api/friends_request_send.php)
        ===================================================== */
        const topSearch = document.getElementById("topSearch");
        const topSearchBtn = document.getElementById("topSearchBtn");
        const emailInput = document.getElementById("emailInput");
        const departmentInput = document.getElementById("departmentInput");
        const idInput = document.getElementById("idInput");
        const nameInput = document.getElementById("nameInput");
        const findResults = document.getElementById("findResults");

        async function searchUsers() {
            const params = new URLSearchParams({
                q: topSearch.value.trim(),
                email: emailInput.value.trim(),
                department: departmentInput.value,
                id: idInput.value.trim(),
                name: nameInput.value.trim(),
            });

            const res = await fetch("api/friends_search.php?" + params.toString());
            const data = await res.json();

            findResults.innerHTML = "<h4>Search Results</h4>";

            if (!data.success || data.users.length === 0) {
                findResults.innerHTML += '<p style="color:var(--cf-text-mid);">No users found.</p>';
                return;
            }

            data.users.forEach(function (user) {
                const card = document.createElement("div");
                card.className = "user-card";

                card.innerHTML = `
                    <h4>${user.name}</h4>
                    <p><strong>ID:</strong> ${user.studentId || 'N/A'}</p>
                    <p><strong>Email:</strong> ${user.email}</p>
                    <p><strong>Department:</strong> ${user.department || 'N/A'}</p>
                    <button ${user.requestSent ? "disabled" : ""}>
                        ${user.requestSent ? "Request Sent" : "Add Friend"}
                    </button>
                `;

                const btn = card.querySelector("button");

                btn.addEventListener("click", async function () {
                    const res = await fetch("api/friends_request_send.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: "receiver_id=" + user.id
                    });
                    const result = await res.json();

                    if (!result.success) {
                        alert(result.message || "Couldn't send the request.");
                        return;
                    }

                    btn.textContent = result.status === "friends" ? "Friends" : "Request Sent";
                    btn.disabled = true;
                    alert(result.message);
                });

                findResults.appendChild(card);
            });
        }

        topSearchBtn.addEventListener("click", searchUsers);
        topSearch.addEventListener("keyup", function (e) { if (e.key === "Enter") searchUsers(); });
        emailInput.addEventListener("input", searchUsers);
        departmentInput.addEventListener("change", searchUsers);
        idInput.addEventListener("input", searchUsers);
        nameInput.addEventListener("input", searchUsers);

        /* =====================================================
           FRIEND REQUESTS VIEW
           (api/friends_requests_list.php, api/friends_request_accept.php, api/friends_request_decline.php)
        ===================================================== */
        let requests = [];
        const requestTable = document.getElementById("requestTable");
        const requestsSearchInput = document.getElementById("requestsSearchInput");
        const requestsSearchBtn = document.getElementById("requestsSearchBtn");

        function displayRequests(list) {
            requestTable.innerHTML = "";

            if (list.length === 0) {
                requestTable.innerHTML = `
                    <tr><td colspan="4" class="empty-message">No friend requests available.</td></tr>
                `;
                return;
            }

            list.forEach(function (person) {
                const row = document.createElement("tr");
                row.innerHTML = `
                    <td>${person.name}</td>
                    <td>${person.department || 'N/A'}</td>
                    <td>${person.studentId || 'N/A'}</td>
                    <td>
                        <button class="action-btn accept-btn">Accept</button>
                        <button class="action-btn delete-btn">Delete</button>
                    </td>
                `;

                row.querySelector(".accept-btn").addEventListener("click", async function () {
                    const res = await fetch("api/friends_request_accept.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: "request_id=" + person.requestId
                    });
                    const result = await res.json();
                    if (result.success) {
                        alert(person.name + " is now your friend!");
                        loadRequests();
                    } else {
                        alert(result.message || "Couldn't accept this request.");
                    }
                });

                row.querySelector(".delete-btn").addEventListener("click", async function () {
                    if (!confirm("Delete friend request from " + person.name + "?")) return;
                    await fetch("api/friends_request_decline.php", {
                        method: "POST",
                        headers: { "Content-Type": "application/x-www-form-urlencoded" },
                        body: "request_id=" + person.requestId
                    });
                    loadRequests();
                });

                requestTable.appendChild(row);
            });
        }

        function searchRequests() {
            const keyword = requestsSearchInput.value.toLowerCase();
            const filtered = requests.filter(function (person) {
                return person.name.toLowerCase().includes(keyword) ||
                    (person.department || '').toLowerCase().includes(keyword) ||
                    (person.studentId || '').toLowerCase().includes(keyword);
            });
            displayRequests(filtered);
        }

        async function loadRequests() {
            const res = await fetch("api/friends_requests_list.php");
            const data = await res.json();
            if (!data.success) return;
            requests = data.requests;
            setFriendReqBadges(requests.length);
            searchRequests();
        }

        requestsSearchInput.addEventListener("keyup", searchRequests);
        requestsSearchBtn.addEventListener("click", searchRequests);

        /* ---------- Keep everything live: whichever tab is active refreshes
           on window focus, and the request badges also refresh in the
           background every 15s regardless of which tab is open — same
           real-time polling pattern used for the notifications badge. ---------- */
        window.addEventListener("focus", function () {
            updateNavBadge();
            switchView(currentView);
            if (currentView !== "requestsView") updateFriendReqBadges();
        });

        // Badges come from navbadges.js; only the open requests table refreshes itself here
        setInterval(function () {
            if (currentView === "requestsView") loadRequests();
        }, 15000);

        /* ---------- Initial load ----------
           If we were sent here from a notification (e.g. Notifications.php
           links a friend-request notification to "friends.php?tab=requests"),
           open directly on that tab instead of always defaulting to
           "Friends" — so only the correct tab button ends up active, and
           the sidebar "Friends" nav link (already handled above by the
           pathname match) stays correctly highlighted too. */
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get("tab");

        let initialView = "friendsView";
        if (tabParam === "requests") {
            initialView = "requestsView";
        } else if (tabParam === "find") {
            initialView = "findFriendsView";
        }

        switchView(initialView);
    </script>

<script src="navbadges.js"></script>
</body>

</html>
