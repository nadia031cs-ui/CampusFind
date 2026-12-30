<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();

// Own posts, minus the ones an admin removed. Pending posts are shown with a label.
$postsStmt = $pdo->prepare("SELECT id, post_type, description, location, item_date, item_type, image_path, status FROM items WHERE user_id = ? AND status <> 'removed' ORDER BY created_at DESC");
$postsStmt->execute([$me['id']]);
$myPosts = $postsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js?v=2"></script>    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Dashboard</title>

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
           every #id referenced by the script below (profilePic, myPostsContainer,
           navBadge, profileBadge, AllPosts, .deleteBtn) is untouched, and the
           PHP + JS logic below is identical to before.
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

        .logout button:hover { background: var(--cf-danger); color: white; }

        main {
            flex: 1;
            min-width: 0;
            padding: 34px 44px 60px;
            display: flex;
            justify-content: center;
        }

        .search {
            margin-bottom: 25px;
        }

        .search input {
            width: 100%;
            padding: 13px 16px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 15px;
            font-family: inherit;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
            transition: .2s;
        }

        .search input::placeholder { color: var(--cf-text-low); }

        .search input:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        .card {
            background: var(--cf-bg-2);
            color: var(--cf-text-hi);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-lg);
            padding: 35px;
            box-shadow: 0 10px 30px var(--cf-shadow);
            width: 100%;
            max-width: 960px;
        }

        .card h2 {
            font-size: 28px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 8px;
            letter-spacing: -.02em;
        }

        .subtitle {
            color: var(--cf-text-mid);
            font-size: 15px;
            margin-bottom: 30px;
        }

        .profile-section {
            display: flex;
            align-items: flex-start;
            gap: 40px;
            margin-bottom: 35px;
        }

        .profile-image {
            text-align: center;
        }

        .profile-image img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 50%;
            padding: 4px;
            border: 3px solid transparent;
            background: var(--cf-grad) border-box, var(--cf-bg-2) padding-box;
            box-shadow: 0 10px 24px var(--cf-card-hover-shadow);
        }

        .profile-info {
            flex: 1;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid var(--cf-border);
        }

        .info-title {
            width: 180px;
            font-weight: 600;
            color: var(--cf-text-mid);
            font-size: 13px;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        .info-value {
            color: var(--cf-text-hi);
            font-size: 15.5px;
        }

        .edit-btn {
            display: inline-block;
            margin-top: 30px;
            text-decoration: none;
            background: var(--cf-grad);
            color: white;
            padding: 12px 24px;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 14.5px;
            transition: filter .2s ease, transform .15s ease;
        }

        .edit-btn:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        .posts {
            margin-top: 30px;
        }

        .posts h3 {
            color: var(--cf-text-hi);
            margin-bottom: 15px;
        }

        .posts select {
            width: 250px;
            padding: 12px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 14.5px;
            font-family: inherit;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
        }

        .posts select:focus {
            border-color: var(--cf-blue);
        }

        #myPostsContainer {
            margin-top: 20px;
        }

        #myPostsContainer h3 {
            color: var(--cf-text-mid);
            font-weight: 600;
        }

        .postCard {
            background: var(--cf-glass);
            color: var(--cf-text-hi);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-md);
            padding: 18px 20px;
            margin-bottom: 20px;
            transition: border-color .2s, transform .2s;
        }

        .postCard:hover {
            border-color: rgba(79, 125, 250, .35);
            transform: translateY(-2px);
        }

        .postCard h3 {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--cf-blue);
            display: inline-flex;
            background: rgba(79, 125, 250, .12);
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .postCard p {
            color: var(--cf-text-mid);
            line-height: 1.6;
            margin-bottom: 4px;
        }

        .postCard p b {
            color: var(--cf-text-hi);
        }

        .postCard img {
            width: 100%;
            max-height: 300px;
            object-fit: cover;
            border-radius: var(--radius-sm);
            margin: 12px 0;
        }

        .deleteBtn {
            background: rgba(239, 68, 99, .1);
            border: 1px solid rgba(239, 68, 99, .35);
            color: var(--cf-danger);
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-weight: 600;
            font-size: 13.5px;
            font-family: inherit;
            margin-top: 10px;
            transition: .2s;
        }

        .deleteBtn:hover {
            background: var(--cf-danger);
            color: white;
        }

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
            .logout { width: 100%; }

            main {
                padding: 20px;
            }

            .profile-section {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .profile-info {
                width: 100%;
            }

            .info-row {
                flex-direction: column;
                gap: 6px;
                text-align: center;
            }

            .info-title {
                width: auto;
            }

            .posts select {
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
                <a href="Messages.php">Messages <span class="nav-badge" data-badge="messages"></span></a>
               <a href="friends.php">
    Friends
    <span class="nav-badge" id="profileBadge"></span>
</a>
                <a href="profiledashboard.php">Profile</a>

                <a href="Settings.php">Settings</a>
                <a href="Notifications.php">Notifications <span class="nav-badge" id="navBadge">0</span></a>
             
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

       

        <div class="card">

            <h2>Profile Dashboard</h2>

            <p class="subtitle">
                View and manage your profile information.
            </p>

            <div class="profile-section">

                <div class="profile-image">
                    <img id="profilePic" src="<?php echo htmlspecialchars($me['photo'] ?: 'default-profile.png'); ?>" alt="Profile Picture">
                </div>

                <div class="profile-info">

                    <div class="info-row">
                        <div class="info-title">Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($me['full_name']); ?></div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">Campus ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($me['student_id'] ?: 'N/A'); ?></div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">Department</div>
                        <div class="info-value"><?php echo htmlspecialchars($me['department'] ?: 'N/A'); ?></div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">Semester</div>
                        <div class="info-value"><?php echo htmlspecialchars($me['semester'] ?: 'N/A'); ?></div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">Batch</div>
                        <div class="info-value"><?php echo htmlspecialchars($me['batch'] ?: 'N/A'); ?></div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">University Email</div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($me['email']); ?>
                        </div>
                    </div>

                    <div class="info-row">
                        <div class="info-title">Phone Number</div>
                        <div class="info-value">
                            <?php echo htmlspecialchars($me['phone'] ?: 'N/A'); ?>
                        </div>
                    </div>

                    <a href="Edit Profile.php" class="edit-btn">
                        Edit Profile
                    </a>

                </div>

            </div>

            <div id="myPostsContainer">
                <?php if (empty($myPosts)): ?>
                    <h3>No Posts Yet</h3>
                <?php else: foreach ($myPosts as $post): ?>
                    <div class="postCard" data-type="<?php echo htmlspecialchars($post['item_type']); ?>" data-post-type="<?php echo htmlspecialchars($post['post_type']); ?>">
                        <h3><?php echo htmlspecialchars($post['post_type'] . ' · ' . $post['item_type']); ?><?php if ($post['status'] === 'pending'): ?> <small style="color:#f59e0b;font-size:12px;">(Pending approval)</small><?php endif; ?></h3>
                        <p><?php echo htmlspecialchars($post['description']); ?></p>
                        <p><b>Location:</b> <?php echo htmlspecialchars($post['location']); ?></p>
                        <p><b>Date:</b> <?php echo htmlspecialchars($post['item_date']); ?></p>
                        <?php if ($post['image_path']): ?>
                            <img src="<?php echo htmlspecialchars($post['image_path']); ?>">
                        <?php endif; ?>
                        <button class="deleteBtn" data-id="<?php echo (int) $post['id']; ?>">Delete Post</button>
                    </div>
                <?php endforeach; endif; ?>
            </div>

        </div>

    </main>

    <script src="theme.js"></script>
    <script>

    // =====================================================
    // Notification Badge
    // =====================================================
    async function updateNavBadge() {
        // Badges now come from navbadges.js (one lightweight api/badge_counts.php request).
        if (window.refreshNavBadges) await window.refreshNavBadges();
    }


    // =====================================================
    // Friend Request Badge - Profile
    // =====================================================
    async function updateProfileFriendReqBadge() {
        // Badges now come from navbadges.js (one lightweight api/badge_counts.php request).
        if (window.refreshNavBadges) await window.refreshNavBadges();
    }


    document.addEventListener("DOMContentLoaded", function () {

        // =====================================================
        // Active Navigation Link
        // =====================================================
        document.querySelectorAll("nav a").forEach(function (link) {

            const currentPage = window.location.pathname.split("/").pop();
            const linkPage = link.getAttribute("href").split("/").pop();

            if (linkPage === currentPage) {
                link.classList.add("active");
            }

        });


        // =====================================================
        // Initial Badge Updates
        // =====================================================
        updateNavBadge();
        updateProfileFriendReqBadge();


        // =====================================================
        // Real-time Badge Updates
        // Update every 15 seconds
        // =====================================================
        // (no extra polling here: navbadges.js already refreshes every 15s)


        // =====================================================
        // Logout
        // =====================================================
        const logoutBtn = document.querySelector(".logout button");


        // =====================================================
        // Navigation Hover Effect
        // =====================================================
        const navLinks = document.querySelectorAll("nav a");

        navLinks.forEach(function (link) {

            link.addEventListener("mouseenter", function () {
                link.style.transform = "translateX(5px)";
            });

            link.addEventListener("mouseleave", function () {
                link.style.transform = "translateX(0)";
            });

        });


        // =====================================================
        // Search Box Focus Effect
        // =====================================================
        const searchBox = document.querySelector(".search input");

        if (searchBox) {

            searchBox.addEventListener("focus", function () {
                searchBox.style.boxShadow =
                    "0 0 8px var(--color-primary)";
            });

            searchBox.addEventListener("blur", function () {
                searchBox.style.boxShadow = "none";
            });

        }


        // =====================================================
        // My Posts Filter
        // Client-side filtering by Lost / Found (items.post_type)
        // =====================================================
        const postsSelect = document.getElementById("AllPosts");
        const postCards = document.querySelectorAll(".postCard");

        if (postsSelect) {

            postsSelect.addEventListener("change", function () {

                const filter = postsSelect.value;

                postCards.forEach(card => {

                    const postType = card.dataset.postType;

                    if (filter === "All Posts") {
                        card.style.display = "";

                    } else if (filter === "Lost Items") {
                        card.style.display = postType === "Lost" ? "" : "none";

                    } else if (filter === "Found Items") {
                        card.style.display = postType === "Found" ? "" : "none";
                    }

                });

            });

        }


        // =====================================================
        // Delete Post Buttons
        // =====================================================
        document.querySelectorAll(".deleteBtn").forEach(btn => {

            btn.addEventListener("click", async function () {

                if (!confirm("Delete this post?")) return;

                const res = await fetch("api/items_delete.php", {
                    method: "POST",
                    headers: {
                        "Content-Type":
                            "application/x-www-form-urlencoded"
                    },
                    body: "id=" + btn.dataset.id
                });

                const result = await res.json();

                if (result.success) {

                    location.reload();

                } else {

                    alert(
                        result.message ||
                        "Couldn't delete this post."
                    );

                }

            });

        });

    });

    </script>

<script src="navbadges.js"></script>
</body>

</html>
