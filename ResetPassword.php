<?php
// ResetPassword.php
// Public page opened from the emailed link: ResetPassword.php?token=...
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/password_reset.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');   // keep the token out of Referer headers

if (isLoggedIn()) {
    header('Location: Home_Feed.php');
    exit;
}

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$validToken = false;
try {
    ensurePasswordResetsTable($pdo);
    $validToken = (bool) findValidReset($pdo, $token);
} catch (Throwable $e) {
    error_log('ResetPassword.php error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <meta name="referrer" content="no-referrer">

    <!-- Apply saved/preferred theme BEFORE first paint, to avoid a flash of the wrong theme -->
    <script>
        (function () {
            var t = localStorage.getItem('theme') ||
                (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>

    <script src="js/csrf.js"></script>
    <link rel="stylesheet" href="theme.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        /* Same design tokens used on Home_Feed.php / Notifications.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --cf-blue: #4f7dfa;
            --cf-violet: #8b6df8;
            --cf-grad: linear-gradient(135deg, var(--cf-blue), var(--cf-violet));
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
            --cf-input-bg: rgba(255, 255, 255, .05);
            --cf-shadow: rgba(0, 0, 0, .45);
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
            --cf-input-bg: rgba(15, 23, 42, .04);
            --cf-shadow: rgba(30, 41, 90, .12);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background:
                radial-gradient(1100px 550px at 88% -8%, rgba(139, 109, 248, .22), transparent 60%),
                radial-gradient(900px 500px at -5% 15%, rgba(79, 125, 250, .16), transparent 55%),
                var(--cf-bg-0);
            color: var(--cf-text-hi);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        h1, .logo { font-family: 'Poppins', 'Inter', sans-serif; }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 40px;
            height: 40px;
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

        .container {
            width: 100%;
            max-width: 440px;
            background: var(--cf-bg-2);
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-lg);
            box-shadow: 0 10px 30px var(--cf-shadow);
            padding: 36px 32px;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 21px;
            font-weight: 700;
            margin-bottom: 22px;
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

        h1 {
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 8px;
        }

        .subtitle {
            color: var(--cf-text-mid);
            font-size: 14px;
            text-align: center;
            margin-bottom: 26px;
            line-height: 1.5;
        }

        label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--cf-text-mid);
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--cf-border);
            border-radius: var(--radius-sm);
            background: var(--cf-input-bg);
            color: var(--cf-text-hi);
            font-size: 14.5px;
            font-family: inherit;
            outline: none;
            margin-bottom: 18px;
            transition: .2s;
        }

        input:focus {
            border-color: var(--cf-blue);
            box-shadow: 0 0 0 3px rgba(79, 125, 250, .15);
        }

        button[type="submit"] {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: var(--radius-sm);
            background: var(--cf-grad);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: .2s;
        }

        button[type="submit"]:hover { filter: brightness(1.08); }
        button[type="submit"]:disabled { opacity: .6; cursor: not-allowed; }

        .msg {
            font-size: 13.5px;
            text-align: center;
            margin-bottom: 16px;
            padding: 10px 12px;
            border-radius: var(--radius-sm);
            display: none;
        }

        .msg.error {
            display: block;
            background: rgba(239, 68, 99, .12);
            color: var(--cf-danger);
        }

        .msg.ok {
            display: block;
            background: rgba(52, 199, 132, .12);
            color: #22a06b;
        }

        .back {
            text-align: center;
            margin-top: 20px;
            font-size: 13.5px;
            color: var(--cf-text-mid);
        }

        .back a {
            color: var(--cf-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .back a:hover { text-decoration: underline; }

        #step2 { display: none; }
    </style>

</head>

<body>

    <button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">🌙</button>

    <div class="container">

        <div class="logo">
            <span class="logo-mark">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><path d="M9 11l1.5 1.5L14 9"></path></svg>
            </span>
            Campus<span class="grad">Find</span>
        </div>

        <?php if ($validToken): ?>

        <h1 id="formTitle">Set New Password</h1>
        <p class="subtitle" id="formSubtitle">Choose a new password for your account.</p>

        <div id="formMsg" class="msg"></div>

        <form id="step1">

            <label for="newPassword">New Password</label>
            <input type="password" id="newPassword" placeholder="Enter new password" required>

            <label for="confirmPassword">Confirm New Password</label>
            <input type="password" id="confirmPassword" placeholder="Confirm new password" required>

            <button type="submit">Reset Password</button>

        </form>

        <div class="back">
            <a href="Login.php">Back to Login</a>
        </div>

    </div>

    <script src="theme.js"></script>

    <script>
    (function () {

        const form = document.getElementById("step1");
        const formMsg = document.getElementById("formMsg");
        const token = <?= json_encode($token) ?>;

        function showMsg(text, type) {
            formMsg.textContent = text;
            formMsg.className = "msg " + type;
        }

        form.addEventListener("submit", async function (e) {

            e.preventDefault();
            formMsg.className = "msg";

            const newPassword = document.getElementById("newPassword").value;
            const confirmPassword = document.getElementById("confirmPassword").value;

            if (newPassword.length < 6) {
                showMsg("Password must be at least 6 characters.", "error");
                return;
            }
            if (newPassword !== confirmPassword) {
                showMsg("Passwords do not match.", "error");
                return;
            }

            const btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = "Updating...";

            try {
                const res = await fetch("api/reset_password.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: new URLSearchParams({
                        token: token,
                        newPassword: newPassword,
                        confirmPassword: confirmPassword
                    }).toString()
                });
                const data = await res.json();

                if (!data.success) {
                    showMsg(data.message || "Couldn't reset your password.", "error");
                    btn.disabled = false;
                    btn.textContent = "Reset Password";
                    return;
                }

                showMsg("Password reset! Redirecting to login...", "ok");
                setTimeout(function () { window.location.href = "Login.php"; }, 1500);

            } catch (error) {
                console.error("Reset request failed:", error);
                showMsg("Something went wrong. Please try again.", "error");
                btn.disabled = false;
                btn.textContent = "Reset Password";
            }
        });

    })();
    </script>

<?php else: ?>

        <h1>Link Expired</h1>
        <p class="subtitle">This reset link is invalid or has expired. Please request a new one.</p>

        <form action="ForgetPassword.php" method="get">
            <button type="submit">Request New Link</button>
        </form>

        <div class="back">
            <a href="Login.php">Back to Login</a>
        </div>

    </div>

    <script src="theme.js"></script>

<?php endif; ?>

</body>

</html>
