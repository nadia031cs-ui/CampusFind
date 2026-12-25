<?php
// Old page with the old design: everything now lives in friends.php (site theme)
header('Location: friends.php?tab=requests');
exit;

require_once __DIR__ . '/includes/auth.php';
requireLogin();
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js?v=2"></script>    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friend Requests</title>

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

        /* Sidebar — same structure/classes as Home_Feed.php so all pages share one nav */

        aside {
            width: 250px;
            background: var(--color-sidebar-bg);
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .logo {
            color: white;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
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
            background: var(--color-card-bg);
            color: var(--color-card-text);
        }

        nav a.active {
            background: var(--color-icon-btn-bg);
            color: var(--color-app-bg);
            font-weight: bold;
        }

        nav a .nav-badge {
            position: absolute !important;
            right: 12px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            background: var(--color-danger) !important;
            color: white !important;
            font-size: 12px !important;
            font-weight: bold !important;
            padding: 2px 8px !important;
            border-radius: 999px !important;
            display: none;
            z-index: 5;
        }

        /* Sub-nav: only appears under "Friends" while inside the friends section
           (friends.php / FindFriends.php / Friend_req.php) */
        .sub-nav {
            display: none;
            flex-direction: column;
            gap: 8px;
            margin: -4px 0 0 14px;
        }

        .sub-nav.active {
            display: flex;
        }

        .sub-nav a {
            font-size: 15px;
            padding: 9px 12px;
            opacity: .85;
        }

        .sub-nav a:hover {
            opacity: 1;
        }

        .sub-nav a.active {
            opacity: 1;
        }

        #logout button {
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

        #logout button:hover {
            background: var(--color-danger-hover);
        }

        /* Main */

        main {
            flex: 1;
            padding: 35px;
        }

        /* Search */

        .search-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 25px;
        }

        .search-bar input {
            flex: 1;
            padding: 13px;
            border: none;
            border-radius: 10px;
            outline: none;
            font-size: 16px;
            background: var(--color-card-bg);
            color: var(--color-card-text);
        }

        .search-bar button {
            padding: 13px 25px;
            border: none;
            border-radius: 10px;
            background: var(--color-card-bg);
            color: var(--color-accent-text);
            font-weight: bold;
            cursor: pointer;
            transition: .3s;
        }

        .search-bar button:hover {
            background: var(--color-panel-bg);
        }

        /* Card */

        .card {
            background: var(--color-card-bg);
            color: var(--color-card-text);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 6px 15px var(--shadow-color);
        }

        .card h2 {
            color: var(--color-accent-text);
            margin-bottom: 10px;
        }

        .card p {
            color: var(--color-card-text);
            margin-bottom: 25px;
        }

        /* Table */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--color-app-bg);
            color: white;
            padding: 15px;
            text-align: left;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--color-placeholder-border);
            color: var(--color-card-text);
        }

        tr:hover {
            background: var(--color-panel-bg);
        }

        /* Buttons */

        .action-btn {
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            transition: .3s;
            font-size: 14px;
        }

        .accept-btn {
            background: #28a745;
        }

        .accept-btn:hover {
            background: #218838;
        }

        .delete-btn {
            background: #dc3545;
            margin-left: 8px;
        }

        .delete-btn:hover {
            background: #bb2d3b;
        }

        /* Empty message */

        .empty-message {
            text-align: center;
            color: var(--color-card-text);
            padding: 40px;
            font-size: 17px;
        }

        /* Back */

        .back {
            margin-top: 25px;
            text-align: center;
        }

        .back a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .back a:hover {
            text-decoration: underline;
        }

        /* Responsive */

        @media(max-width:600px){

            body{
                flex-direction: column;
            }

            aside{
                width:100%;
            }

            main{
                padding:20px;
            }

            table{
                display:block;
                overflow-x:auto;
            }

            .search-bar{
                flex-direction:column;
            }

            .search-bar button{
                width:100%;
            }

            .action-btn{
                width:100%;
                margin:5px 0;
            }

            .delete-btn{
                margin-left:0;
            }
        }
    </style>

    <link rel="stylesheet" href="Friend_req.css">
</head>

<body>

    <aside>
        <div>
            <div class="logo">
                CampusFind
            </div>

            <nav>
                <a href="Home_Feed.php">Home Feed</a>
                <a href="Create_Post.php">Post an Item</a>
                <a href="University_Map.html">University Map</a>
                <a href="Messages.php">Messages <span class="nav-badge" data-badge="messages"></span></a>
                <a href="friends.php" id="friendsNavLink">Friends <span class="nav-badge" id="friendsBadge">0</span></a>
                <div class="sub-nav" id="friendsSubNav">
                    <a href="FindFriends.php">Find Friends</a>
                    <a href="Friend_req.php">Friend Requests</a>
                </div>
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

        <div class="search-bar">
            <input type="text" id="searchInput" placeholder="Search friend requests...">
            <button id="searchBtn">Go</button>
        </div>

        <div class="card">

            <h2>Friend Requests</h2>

            <p>Accept or remove incoming friend requests.</p>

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
                </tbody>

            </table>

        </div>

        <div class="back">
            <p>Back to <a href="Home_Feed.php">Home</a></p>
        </div>

    </main>

   <script>
        const CURRENT_USER_ID = <?php echo (int) $me['id']; ?>;

        // Highlight the current page's nav link, and treat friends.php /
        // FindFriends.php / Friend_req.php as one "Friends" section: the
        // Friends link stays active and its two sub-links show up underneath.
        (function () {
            const currentPage = window.location.pathname.split("/").pop();
            const friendsSectionPages = ["friends.php", "FindFriends.php", "Friend_req.php"];

            document.querySelectorAll("nav a").forEach(function (link) {
                const linkPage = link.getAttribute("href").split("/").pop();
                if (linkPage === currentPage) {
                    link.classList.add("active");
                }
            });

            if (friendsSectionPages.includes(currentPage)) {
                document.getElementById("friendsNavLink").classList.add("active");
                document.getElementById("friendsSubNav").classList.add("active");
            }
        })();

        async function updateNavBadge() {
            // Badges now come from navbadges.js (one lightweight api/badge_counts.php request).
            if (window.refreshNavBadges) await window.refreshNavBadges();
        }

        // Same badge pattern as the Notifications nav-badge above, but for
        // pending friend requests, so the "Friends" link always shows a live count.
        function setFriendsBadgeCount(count) {
            const friendsBadge = document.getElementById("friendsBadge");
            if (friendsBadge) {
                friendsBadge.textContent = count;
                friendsBadge.style.display = count === 0 ? "none" : "inline-block";
            }
        }

        updateNavBadge();

        document.querySelector("#logout button").addEventListener("click", function () {
            if (confirm("Are you sure you want to logout?")) {
                cfLogout();
            }
        });

        // Real, DB-backed friend requests now (api/friends_requests_list.php,
        // api/friends_request_accept.php, api/friends_request_decline.php)
        // instead of the old seeded-fake-users localStorage version.

        let requests = [];

        const table = document.getElementById("requestTable");
        const searchInput = document.getElementById("searchInput");
        const searchBtn = document.getElementById("searchBtn");

        function displayRequests(list) {

            table.innerHTML = "";

            if (list.length === 0) {
                table.innerHTML = `
                    <tr>
                        <td colspan="4" class="empty-message">No friend requests available.</td>
                    </tr>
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

                table.appendChild(row);

            });

        }

        function searchRequests() {
            const keyword = searchInput.value.toLowerCase();
            const filtered = requests.filter(function (person) {
                return (
                    person.name.toLowerCase().includes(keyword) ||
                    (person.department || '').toLowerCase().includes(keyword) ||
                    (person.studentId || '').toLowerCase().includes(keyword)
                );
            });
            displayRequests(filtered);
        }

        async function loadRequests() {
            const res = await fetch("api/friends_requests_list.php");
            const data = await res.json();
            if (!data.success) return;
            requests = data.requests;
            setFriendsBadgeCount(requests.length);
            searchRequests();
        }

        searchInput.addEventListener("keyup", searchRequests);
        searchBtn.addEventListener("click", searchRequests);

        // Keep both the notifications badge and the friend-requests badge
        // (and the table itself) live without a manual page refresh —
        // same real-time polling pattern used for notifications.
        window.addEventListener("focus", function () {
            updateNavBadge();
            loadRequests();
        });

        // The request table still refreshes itself; badges come from navbadges.js
        setInterval(loadRequests, 15000);

        loadRequests();
    </script>

<script src="navbadges.js"></script>
</body>

</html>
