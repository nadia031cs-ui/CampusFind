<?php
require_once __DIR__ . '/includes/auth.php';
// If already logged in, skip straight to the feed
if (isLoggedIn()) {
    header('Location: Home_Feed.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In</title>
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
/* Same design tokens / gradient system used on Home_Feed.php & ForgetPassword.php */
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
    background-image: url("./Floors/uni.jpeg");
    color: var(--cf-text-hi);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 30px;
}

h2, .logo { font-family: 'Poppins', 'Inter', sans-serif; }

.theme-toggle {
    position: fixed;
    top: 25px;
    right: 25px;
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
    width: 450px;
    max-width: 100%;
    text-align: center;
}

.logo img {
    width: 180px;
    margin-bottom: 20px;
}

h2 {
    color: var(--cf-text-hi);
    margin-bottom: 10px;
    font-size: 30px;
    font-weight: 700;
    letter-spacing: -.02em;
}

.subtitle {
    color: var(--cf-text-mid);
    margin-bottom: 30px;
}

form {
    background: var(--cf-bg-2);
    border: 1px solid var(--cf-border);
    padding: 35px;
    border-radius: var(--radius-lg);
    box-shadow: 0 10px 30px var(--cf-shadow);
    text-align: left;
}

label {
    display: block;
    margin-bottom: 8px;
    color: var(--cf-text-mid);
    font-weight: 600;
    font-size: 13.5px;
}

input[type="text"],
input[type="password"],
input[type="email"] {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid var(--cf-border);
    border-radius: var(--radius-sm);
    outline: none;
    margin-bottom: 18px;
    font-size: 14.5px;
    font-family: inherit;
    background: var(--cf-input-bg);
    color: var(--cf-text-hi);
    transition: .2s;
}

input[type="text"]:focus,
input[type="password"]:focus,
input[type="email"]:focus {
    border-color: var(--cf-blue);
    box-shadow: 0 0 0 3px rgba(79, 125, 250, .15);
}

.options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.forgot-link {
    color: var(--cf-blue);
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
}

.forgot-link:hover {
    text-decoration: underline;
}

.remember {
    display: flex;
    align-items: center;
    gap: 8px;
}

.remember label {
    color: var(--cf-text-mid);
    font-weight: normal;
    margin-bottom: 0;
}

button {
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

button:hover {
    filter: brightness(1.08);
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
}

.signup {
    margin-top: 25px;
    color: var(--cf-text-mid);
    font-size: 14px;
}

.signup a {
    color: var(--cf-blue);
    text-decoration: none;
    font-weight: 600;
}

.signup a:hover {
    text-decoration: underline;
}

@media(max-width:600px) {
    .container {
        width: 100%;
    }
    form {
        padding: 25px;
    }
    .options {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
}
</style>
</head>
<body>
<button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">🌙</button>
<div class="container">
<div class="logo">
<img src="MU.jpeg" alt="CampusFind Logo">
</div>
<h2>CampusFind Login</h2>
<p class="subtitle">
Sign in to access your CampusFind account.
</p>
<form action="api/login.php" method="post">
<label for="email">Email</label>
<input type="text" id="email" name="email" placeholder="Enter Your Email" required>
<label for="password">Password</label>
<input type="password" id="password" name="password" placeholder="Enter Your Password" required>
<div class="options">
<div class="remember">
<input type="checkbox" id="remember">
<label for="remember">Remember Me</label>
</div>
<a href="ForgetPassword.php" class="forgot-link">Forgot password?</a>
</div>
<button type="submit" id="submitBtn">Login</button>
</form>
<div class="signup">
<p>
Don't have an account?
<a href="signup.php">Sign Up</a>
</p>
</div>
</div>
<script src="theme.js"></script>
<script src="js/csrf.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
const form = document.querySelector("form");
const email = document.getElementById("email");
const password = document.getElementById("password");
const remember = document.getElementById("remember");
const submitBtn = document.getElementById("submitBtn");

email.addEventListener("focus", function () { email.style.boxShadow = "0 0 8px var(--color-primary)"; });
email.addEventListener("blur", function () { email.style.boxShadow = "none"; });
password.addEventListener("focus", function () { password.style.boxShadow = "0 0 8px var(--color-primary)"; });
password.addEventListener("blur", function () { password.style.boxShadow = "none"; });

form.addEventListener("submit", async function (event) {
event.preventDefault();

const emailValue = email.value.trim();
const passwordValue = password.value; // not trimmed: spaces may be part of the password
const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

if (emailValue === "") { alert("Please enter your email."); email.focus(); return; }
if (!emailPattern.test(emailValue)) { alert("Please enter a valid email address."); email.focus(); return; }
if (passwordValue === "") { alert("Please enter your password."); password.focus(); return; }

submitBtn.disabled = true;
submitBtn.textContent = "Signing in...";

try {
const res = await csrfPost("api/login.php", {
email: emailValue,
password: passwordValue,
remember: remember.checked ? "true" : "false"
});
const data = await res.json();

if (!data.success) {
alert(data.message || "Login failed.");
submitBtn.disabled = false;
submitBtn.textContent = "Login";
return;
}

// The session was regenerated on login, so use the new token from here on
_csrf = data.csrf || null;

alert("Login Successful!");
window.location.href = "Home_Feed.php";
} catch (err) {
alert("Something went wrong. Please try again.");
submitBtn.disabled = false;
submitBtn.textContent = "Login";
}
});

email.addEventListener("keydown", function (event) {
if (event.key === "Enter") { event.preventDefault(); password.focus(); }
});
password.addEventListener("keydown", function (event) {
if (event.key === "Enter") { event.preventDefault(); form.requestSubmit(); }
});
});
</script>
</body>
</html>
