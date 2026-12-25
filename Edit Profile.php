<?php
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
    <title>Edit Profile</title>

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
           every #id referenced by the script below (editProfileForm,
           profilePhoto, previewImage, name, campusId, semester, department,
           email, batch, phone, saveBtn) is untouched, and the PHP + JS logic
           below is identical to before.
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

        h1, h2, h3, h4 { font-family: 'Poppins', 'Inter', sans-serif; }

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
            text-align: center;
            margin-bottom: 20px;
        }

        .logo img {
            border-radius: var(--radius-sm);
        }

        .theme-toggle {
            width: 40px;
            height: 40px;
            margin: 0 0 20px auto;
            display: flex;
            border-radius: 10px;
            border: 1px solid var(--cf-border);
            background: var(--cf-glass);
            color: var(--cf-text-hi);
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

        .profile-link {
            display: block;
            text-decoration: none;
            color: var(--cf-text-hi);
            background: var(--cf-grad);
            padding: 12px;
            border-radius: var(--radius-sm);
            text-align: center;
            margin-bottom: 22px;
            font-size: 14.5px;
            font-weight: 700;
            transition: .2s;
        }

        .profile-link:hover {
            filter: brightness(1.1);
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
            padding: 11px 13px;
            border-radius: 10px;
            transition: background-color .2s, color .2s;
            font-size: 14.5px;
            font-weight: 500;
        }

        nav a:hover {
            background: var(--cf-glass);
            color: var(--cf-text-hi);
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

        /* ---------- Main ---------- */

        main {
            flex: 1;
            min-width: 0;
            padding: 34px 44px 60px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .search,
        .card {
            width: 100%;
            max-width: 760px;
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
            padding: 32px;
            box-shadow: 0 10px 30px var(--cf-shadow);
        }

        h2 {
            font-size: 26px;
            font-weight: 700;
            color: var(--cf-text-hi);
            margin-bottom: 8px;
            letter-spacing: -.02em;
        }

        p {
            color: var(--cf-text-mid);
            font-size: 15px;
            margin-bottom: 25px;
        }

        form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: var(--cf-text-mid);
            font-weight: 600;
            font-size: 12.5px;
            letter-spacing: .03em;
            text-transform: uppercase;
        }

        input,
        select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            outline: none;
            font-size: 14.5px;
            font-family: inherit;
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
            transition: border-color .2s, box-shadow .2s;
        }

        input::placeholder { color: var(--cf-text-low); }

        input:focus,
        select:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
        }

        .full {
            grid-column: 1 / 3;
        }

        .buttons {
            grid-column: 1 / 3;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 10px;
        }

        .cancel {
            background: rgba(239, 68, 99, .1);
            border: 1px solid rgba(239, 68, 99, .35);
            color: var(--cf-danger);
            padding: 12px 22px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 14.5px;
            font-weight: 600;
            font-family: inherit;
            transition: .2s;
        }

        .save {
            background: var(--cf-grad);
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            font-size: 14.5px;
            font-weight: 700;
            font-family: inherit;
            transition: filter .2s, transform .15s;
        }

        .cancel:hover {
            background: var(--cf-danger);
            color: white;
        }

        .save:hover {
            filter: brightness(1.1);
            transform: translateY(-1px);
        }

        .save:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        @media(max-width:600px) {

            body {
                flex-direction: column;
            }

            aside {
                width: 100%;
                height: auto;
                position: relative;
            }

            main {
                padding: 20px;
            }

            form {
                grid-template-columns: 1fr;
            }

            .full,
            .buttons {
                grid-column: auto;
            }

            .buttons {
                flex-direction: column;
            }

            .buttons button {
                width: 100%;
            }
        }

        #profilePhoto {
            padding: 10px;
            background: var(--cf-input-bg);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            cursor: pointer;
        }

        #previewImage {
            display: block;
            margin: 15px auto 0;
            width: 160px;
            height: 160px;
            object-fit: cover;
            border-radius: 50%;
            padding: 3px;
            border: 3px solid transparent;
            background: var(--cf-grad) border-box, var(--cf-bg-2) padding-box;
            box-shadow: 0 10px 24px var(--cf-card-hover-shadow);
        }

        input[type="file"] {
            border: none;
            background: transparent;
            padding: 0;
        }

        input[type="file"]::file-selector-button {
            background: var(--cf-grad);
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: filter .2s;
            font-size: 14.5px;
            font-weight: 600;
            font-family: inherit;
        }

        input[type="file"]::file-selector-button:hover {
            filter: brightness(1.1);
        }
    .nav-badge{margin-left:auto;background:#e11d48;color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px;}
</style>

</head>

<body>

    <aside>

        <div>

            <div class="logo">
                <img src="cmpLOGO.jpeg" alt="" width="180">
            </div>

            <button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">🌙</button>

            <a href="profiledashboard.php" class="profile-link">Your Profile</a>

            <nav>
                <a href="Home_Feed.php">Home Feed</a>
                <a href="Create_Post.php">Post an Item</a>
                <a href="University_Map.html">University Map</a>
                <a href="Messages.php">Messages <span class="nav-badge" data-badge="messages"></span></a>
                <a href="profiledashboard.php">Profile</a>
                <a href="friends.php">Friends <span class="nav-badge" data-badge="friends"></span></a>
                <a href="Settings.php">Settings</a>
                <a href="Notifications.php">Notifications <span class="nav-badge" data-badge="notifications"></span></a>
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

        <div class="search">
            <input type="text" placeholder="Search anything...">
        </div>

        <div class="card">

            <h2>Edit Profile</h2>
            <p>Update your personal and academic information below.</p>

            <form id="editProfileForm">

                <div class="full">
                    <label>Profile Picture</label>

                    <input type="file" id="profilePhoto" name="photo" accept="image/*">

                    <br><br>

                    <img id="previewImage" src="<?php echo htmlspecialchars($me['photo'] ?: 'default-profile.png'); ?>" alt="Profile Preview" width="150" height="150"
                        style="border-radius:50%; object-fit:cover; border:4px solid var(--color-app-bg);">
                </div>

                <div class="full">
                    <label>Name</label>
                    <input type="text" id="name" placeholder="Enter Your Name" value="<?php echo htmlspecialchars($me['full_name']); ?>">
                </div>

                <div>
                    <label>Campus ID</label>
                    <input type="text" id="campusId" placeholder="Enter Your ID" value="<?php echo htmlspecialchars($me['student_id'] ?? ''); ?>">
                </div>

                <div>
                    <label>Current Semester</label>
                    <select id="semester">
                        <option>Semester 1</option>
                        <option>Semester 2</option>
                        <option>Semester 3</option>
                        <option>Semester 4</option>
                        <option>Semester 5</option>
                        <option>Semester 6</option>
                        <option>Semester 7</option>
                        <option>Semester 8</option>
                        <option>Semester 9</option>
                        <option>Semester 10</option>
                        <option>Semester 11</option>
                        <option>Semester 12</option>
                    </select>
                </div>

                <div>
                    <label>Department</label>
                    <select id="department">
                        <option>CSE</option>
                        <option>BBA</option>
                        <option>ENG</option>
                        <option>LAW</option>
                        <option>SWE</option>
                        <option>DS</option>
                    </select>
                </div>

                <div>
                    <label>University Email</label>
                    <input type="email" id="email" placeholder="Enter Your Email" value="<?php echo htmlspecialchars($me['email']); ?>">
                </div>

                <div>
                    <label>Batch</label>
                    <input type="text" id="batch" placeholder="Enter Your Batch" value="<?php echo htmlspecialchars($me['batch'] ?? ''); ?>">
                </div>

                <div class="full">
                    <label>Phone Number</label>
                    <input type="tel" id="phone" placeholder="Enter Your Number" value="<?php echo htmlspecialchars($me['phone'] ?? ''); ?>">
                </div>

                <div class="buttons">
                    <button type="button" class="cancel" onclick="window.location.href='profiledashboard.php'">Cancel</button>
                    <button type="submit" class="save" id="saveBtn">Save Changes</button>
                </div>

            </form>

        </div>

    </main>

    <script src="theme.js"></script>

    <script>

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

        document.addEventListener("DOMContentLoaded", function () {

            const form = document.getElementById("editProfileForm");
            const searchBox = document.querySelector(".search input");
            const profilePhoto = document.getElementById("profilePhoto");
            const previewImage = document.getElementById("previewImage");

            const name = document.getElementById("name");
            const campusId = document.getElementById("campusId");
            const semester = document.getElementById("semester");
            const department = document.getElementById("department");
            const email = document.getElementById("email");
            const batch = document.getElementById("batch");
            const phone = document.getElementById("phone");
            const saveBtn = document.getElementById("saveBtn");

            semester.value = <?php echo json_encode($me['semester'] ?: 'Semester 1'); ?> || "Semester 1";
            department.value = <?php echo json_encode($me['department'] ?: 'CSE'); ?> || "CSE";

            let selectedPhotoDataUrl = null;

            profilePhoto.addEventListener("change", function () {
                const file = profilePhoto.files[0];
                if (!file) return;
                console.log("Photo selected:", file.name, file.type, file.size + " bytes");
                compressImage(file, 400, 0.8).then(function (dataUrl) {
                    selectedPhotoDataUrl = dataUrl;
                    previewImage.src = dataUrl;
                }).catch(function () {
                    alert("Couldn't read that image. Please try a different photo (JPEG, PNG, or WEBP).");
                });
            });

            searchBox.addEventListener("focus", function () { searchBox.style.boxShadow = "0 0 8px var(--color-primary)"; });
            searchBox.addEventListener("blur", function () { searchBox.style.boxShadow = "none"; });

            form.addEventListener("submit", async function (event) {

                event.preventDefault();

                if (name.value.trim() === "") {
                    alert("Please enter your name.");
                    name.focus();
                    return;
                }

                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (email.value.trim() !== "" && !emailPattern.test(email.value.trim())) {
                    alert("Please enter a valid email address.");
                    email.focus();
                    return;
                }

                const formData = new FormData();
                formData.append("full_name", name.value.trim());
                formData.append("student_id", campusId.value.trim());
                formData.append("semester", semester.value);
                formData.append("department", department.value);
                formData.append("email", email.value.trim());
                formData.append("batch", batch.value.trim());
                formData.append("phone", phone.value.trim());
                if (selectedPhotoDataUrl) formData.append("photo", selectedPhotoDataUrl);

                // Debug: confirm exactly what's in the FormData before it's sent
                for (const pair of formData.entries()) {
                    console.log("FormData ->", pair[0], typeof pair[1] === "string" && pair[1].length > 100 ? `[dataURL, ${pair[1].length} chars]` : pair[1]);
                }

                saveBtn.disabled = true;
                saveBtn.textContent = "Saving...";

                let rawText = "";

                try {
                    const res = await fetch("api/profile_update.php", { method: "POST", body: formData });

                    // Read as text FIRST so a non-JSON response (PHP warning/fatal
                    // printed before the JSON) is visible instead of throwing an
                    // uncaught, silent parse error.
                    rawText = await res.text();

                    let result;
                    try {
                        result = JSON.parse(rawText);
                    } catch (parseErr) {
                        console.error("Server did not return valid JSON. Raw response:\n", rawText);
                        alert("Server error while saving. Check the browser console for details, or ask the developer to check the PHP error log.");
                        return;
                    }

                    if (!res.ok || !result.success) {
                        alert(result.message || `Couldn't save changes. (HTTP ${res.status})`);
                        return;
                    }

                    alert("Profile updated successfully!");
                    window.location.href = "profiledashboard.php";

                } catch (networkErr) {
                    console.error("Network/fetch error:", networkErr);
                    alert("Couldn't reach the server. Check your connection and try again.");
                } finally {
                    saveBtn.disabled = false;
                    saveBtn.textContent = "Save Changes";
                }

            });

        });
    </script>

<script src="navbadges.js"></script>
</body>

</html>
