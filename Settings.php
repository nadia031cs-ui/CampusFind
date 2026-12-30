<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">

<head>
<script src="js/csrf.js?v=2"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>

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
   every #id referenced by the script below (settingsForm, fullName,
   campusId, email, Department, Current Semester, batch, navBadge,
   profileBadge, logout) is untouched, and the PHP + JS logic below is
   identical to before.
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

main {
    flex: 1;
    width: 100%;
    padding: 34px 44px 60px;
    display: flex;
    justify-content: center;
}

main form {
    width: 100%;
    max-width: 640px;
}

main input[type="text"]:first-child{
    width:100%;
    padding:13px 15px;
    border:1px solid var(--cf-border);
    border-radius:var(--radius-sm);
    margin-bottom:25px;
    font-size:15px;
    font-family:inherit;
    outline:none;
    background:var(--cf-input-bg);
    color:var(--cf-text-hi);
}

form{
    background:var(--cf-bg-2);
    color:var(--cf-text-hi);
    border: 1px solid var(--cf-border);
    padding:32px;
    border-radius:var(--radius-lg);
    box-shadow:0 10px 30px var(--cf-shadow);
    margin-bottom:25px;
}

h2{
    font-size: 26px;
    font-weight: 700;
    color:var(--cf-text-hi);
    margin-bottom:8px;
    letter-spacing: -.02em;
}

p{
    color:var(--cf-text-mid);
    font-size: 15px;
    margin-bottom:24px;
}

label{
    display:block;
    margin-top:12px;
    margin-bottom:6px;
    font-weight:600;
    font-size: 12.5px;
    letter-spacing: .03em;
    text-transform: uppercase;
    color:var(--cf-text-mid);
}

form input,
form select{
    width:100%;
    padding:12px 14px;
    border:1px solid var(--cf-border);
    border-radius:var(--radius-sm);
    margin-bottom:15px;
    font-size:14.5px;
    font-family:inherit;
    background:var(--cf-input-bg);
    color:var(--cf-text-hi);
    outline:none;
    transition: border-color .2s ease, box-shadow .2s ease;
}

form input::placeholder { color: var(--cf-text-low); }

form input:focus,
form select:focus {
    border-color: var(--cf-blue);
}

button{
    background:var(--cf-grad);
    color:white;
    border:none;
    padding:13px 22px;
    border-radius:var(--radius-sm);
    cursor:pointer;
    font-size:15px;
    font-weight:700;
    font-family: inherit;
    transition: filter .2s ease, transform .15s ease;
}

button:hover{
    filter: brightness(1.1);
    transform: translateY(-1px);
}

@media(max-width:600px){

    body{
        flex-direction:column;
    }

    aside{
        width:100%;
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

    main{
        padding:20px;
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

        <div id="logout">
            <button>Logout</button>
        </div>

    </aside>

    <main>
         <form id="settingsForm">
        
       <br>
       <h2>Settings</h2>
  <p> Manage your account preferences and application settings.</p>
     <label for="fullName">Full Name</label>
     <input type="text" id="fullName" placeholder="Enter Your Name" value="<?php echo htmlspecialchars($me['full_name']); ?>">
     <br>
     <label for="campusId">Campus ID</label>
     <input type="text" id="campusId" placeholder="Campus ID" value="<?php echo htmlspecialchars($me['student_id'] ?? ''); ?>">
     <br>
     <label for="email">Email Address</label>
     <input type="email" id="email" placeholder="Enter Your Email" value="<?php echo htmlspecialchars($me['email']); ?>">
     <br>
     <label for="Department">Department</label>
     <select  id="Department">
        <option value="CSE">CSE</option>
            <option value="BBA">BBA</option>
            <option value="ENG">ENG</option>
            <option value="LAW">LAW</option>
            <option value="SWE">SWE</option>
            <option value="DS">DS</option>
     </select>
     <br>
     <label for="Current Semester">Current Semester</label>
        <select id="Current Semester">
            <option value="Semester 1">Semester 1</option>
            <option value="Semester 2">Semester 2</option>
            <option value="Semester 3">Semester 3</option>
            <option value="Semester 4">Semester 4</option>
            <option value="Semester 5">Semester 5</option>
            <option value="Semester 6">Semester 6</option>
            <option value="Semester 7">Semester 7</option>
            <option value="Semester 8">Semester 8</option>
            <option value="Semester 9">Semester 9</option>
            <option value="Semester 10">Semester 10</option>
            <option value="Semester 11">Semester 11</option>
            <option value="Semester 12">Semester 12</option>

        </select>
        <br>

        <label for="batch">Batch</label>
        <input type="text" id="batch" placeholder="Batch" value="<?php echo htmlspecialchars($me['batch'] ?? ''); ?>">
        <br>
   <a href="Forget_Password.php" style="
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:20px;
    margin-bottom:20px;
    padding:10px 16px;
    background:var(--cf-grad);
    color:white;
    text-decoration:none;
    border-radius:10px;
    font-weight:bold;
    font-size:14px;
    transition:.3s;
" onmouseover="this.style.filter='brightness(1.1)'" onmouseout="this.style.filter='none'">
    🔒 Change Password
</a>

   <a href="reports.html" style="
    display:inline-flex;
    align-items:center;
    gap:8px;
    margin-top:20px;
    margin-bottom:20px;
    margin-left:10px;
    padding:10px 16px;
    background:var(--cf-grad);
    color:white;
    text-decoration:none;
    border-radius:10px;
    font-weight:bold;
    font-size:14px;
    transition:.3s;
" onmouseover="this.style.filter='brightness(1.1)'" onmouseout="this.style.filter='none'">
    💬 Send Feedback
</a>

        <button type="submit">Save Changes</button>
    </form>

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


    // =====================================================
    // DOM Loaded
    // =====================================================
    document.addEventListener("DOMContentLoaded", function () {


        // =================================================
        // Active Navigation Link
        // =================================================
        document.querySelectorAll("nav a").forEach(function (link) {

            const currentPage =
                window.location.pathname
                    .split("/")
                    .pop();

            const linkPage =
                link.getAttribute("href")
                    .split("/")
                    .pop();

            if (linkPage === currentPage) {
                link.classList.add("active");
            }

        });


        // =================================================
        // Initial Badge Update
        // =================================================
        updateNavBadge();
        updateProfileFriendReqBadge();


        // =================================================
        // Real-Time Badge Update
        // Every 15 Seconds
        // =================================================
        // (no extra polling here: navbadges.js already refreshes every 15s)


        // =================================================
        // Logout
        // =================================================
        const logoutBtn =
            document.querySelector("#logout button");

        if (logoutBtn) {

            logoutBtn.addEventListener("click", function () {

                if (
                    confirm(
                        "Are you sure you want to logout?"
                    )
                ) {
                    cfLogout();
                }

            });

        }


        // =================================================
        // Settings Form
        // =================================================
        const form =
            document.getElementById("settingsForm");

        const search =
            document.querySelector(
                'main input[type="text"]:first-of-type'
            );


        // =================================================
        // Form Fields
        // =================================================
        const fullName =
            document.getElementById("fullName");

        const campusId =
            document.getElementById("campusId");

        const email =
            document.getElementById("email");

        const department =
            document.getElementById("Department");

        const semester =
            document.getElementById("Current Semester");

        const batch =
            document.getElementById("batch");


        // =================================================
        // Set Current User Values
        // =================================================
        department.value =
            <?php echo json_encode(
                $me['department'] ?? 'CSE'
            ); ?>
            || "CSE";

        semester.value =
            <?php echo json_encode(
                $me['semester'] ?? 'Semester 1'
            ); ?>
            || "Semester 1";


        // =================================================
        // Input Focus Effects
        // =================================================
        const inputs =
            document.querySelectorAll("input, select");

        inputs.forEach(function (input) {

            input.addEventListener("focus", function () {

                input.style.boxShadow =
                    "0 0 8px var(--color-primary)";

            });

            input.addEventListener("blur", function () {

                input.style.boxShadow = "none";

            });

        });


        // =================================================
        // Settings Form Submit
        // =================================================
        if (form) {

            form.addEventListener(
                "submit",
                async function (event) {

                    event.preventDefault();


                    // -----------------------------------------
                    // Email Validation
                    // -----------------------------------------
                    const emailPattern =
                        /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


                    // -----------------------------------------
                    // Full Name Validation
                    // -----------------------------------------
                    if (
                        fullName.value.trim() === ""
                    ) {

                        alert(
                            "Please enter your full name."
                        );

                        fullName.focus();

                        return;
                    }


                    // -----------------------------------------
                    // Email Validation
                    // -----------------------------------------
                    if (
                        email.value.trim() !== "" &&
                        !emailPattern.test(
                            email.value.trim()
                        )
                    ) {

                        alert(
                            "Please enter a valid email address."
                        );

                        email.focus();

                        return;
                    }


                    // -----------------------------------------
                    // Form Data
                    // -----------------------------------------
                    const formData =
                        new FormData();

                    formData.append(
                        "full_name",
                        fullName.value.trim()
                    );

                    formData.append(
                        "student_id",
                        campusId.value.trim()
                    );

                    formData.append(
                        "email",
                        email.value.trim()
                    );

                    formData.append(
                        "department",
                        department.value
                    );

                    formData.append(
                        "semester",
                        semester.value
                    );

                    formData.append(
                        "batch",
                        batch.value.trim()
                    );


                    // -----------------------------------------
                    // Update Profile
                    // -----------------------------------------
                    try {

                        const res =
                            await fetch(
                                "api/profile_update.php",
                                {
                                    method: "POST",
                                    body: formData
                                }
                            );

                        const result =
                            await res.json();


                        if (!result.success) {

                            alert(
                                result.message ||
                                "Couldn't save changes."
                            );

                            return;
                        }


                        alert(
                            "Settings updated successfully!"
                        );

                        window.location.href =
                            "profiledashboard.php";

                    } catch (error) {

                        alert(
                            "Something went wrong. Please try again."
                        );

                    }

                }
            );

        }

    });

</script>

<script src="navbadges.js"></script>
</body>
</html>
