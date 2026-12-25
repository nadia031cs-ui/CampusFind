<?php
// Home Feed: a scrollable grid of lost/found posts.
// requireLogin() redirects visitors who are not signed in.
// currentUser() gives the logged-in user so we can tell "my posts" apart.
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();

// CSRF token (one per session). If your project already has a csrf helper
// (e.g. csrfToken()), replace this block with it and keep $csrfToken.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script src="js/csrf.js"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
<title>Home Feed</title>
<script>
// Set the theme before the page paints so it never flashes the wrong theme.
(function () {
    var savedTheme = localStorage.getItem('theme') ||
        (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', savedTheme);
})();
</script>
<link rel="stylesheet" href="theme.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
<style>
/* 1) RESET */
* { margin: 0; padding: 0; box-sizing: border-box; }

/* 2) DESIGN TOKENS */
:root {
--cf-blue: #4f7dfa;
--cf-violet: #8b6df8;
--cf-grad: linear-gradient(135deg, var(--cf-blue), var(--cf-violet));
--cf-pink: #f472b6;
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

/* 3) LAYOUT */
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

/* ---------- Sidebar ---------- */
aside:not(#right) {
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
nav { display: flex; flex-direction: column; gap: 5px; }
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
nav a:hover { background: var(--cf-glass); color: var(--cf-text-hi); transform: translateX(5px); }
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
/* Badge: hidden by default. navbadges.js can either set an inline display
   style, or simply put the count in the text (the :not(:empty) rule shows it). */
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
.nav-badge:not(:empty) { display: inline-block; }
#logout {
padding-top: 14px;
border-top: 1px solid var(--cf-border);
margin-top: 14px;
}
#logout button {
width: 100%;
display: flex;
align-items: center;
justify-content: center;
gap: 8px;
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
#logout button svg { width: 16px; height: 16px; stroke: currentColor; }
#logout button:hover { background: var(--cf-danger); color: white; }

/* ---------- Main / feed ---------- */
main {
flex: 1;
min-width: 0;
padding: 34px 44px 60px;
display: flex;
justify-content: center;
}
.feed-wrap { width: 100%; max-width: 1560px; }
.feed-head { margin-bottom: 24px; }
h2 {
font-size: 30px;
font-weight: 700;
color: var(--cf-text-hi);
margin-bottom: 6px;
letter-spacing: -.02em;
}
.subtitle { color: var(--cf-text-mid); font-size: 15px; line-height: 1.5; }

/* ---------- Search ---------- */
.search-wrap { position: relative; margin-bottom: 28px; }
.search-wrap .search-icon {
position: absolute;
left: 16px;
top: 50%;
transform: translateY(-50%);
width: 18px;
height: 18px;
display: flex;
pointer-events: none;
}
.search-wrap .search-icon svg { width: 18px; height: 18px; stroke: var(--cf-text-low); }
#search {
width: 100%;
padding: 14px 16px 14px 46px;
border: 1px solid var(--cf-border);
border-radius: 12px;
outline: none;
font-size: 15px;
font-family: inherit;
background: var(--cf-input-bg);
color: var(--cf-text-hi);
transition: .2s;
}
#search::placeholder { color: var(--cf-text-low); }
#search:focus {
border-color: var(--cf-blue);
box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
background: var(--cf-bg-2);
}

/* ---------- Filter bar (Lost/Found, category, location) ---------- */
.search-wrap { margin-bottom: 14px; }
.filter-bar {
display: grid;
grid-template-columns: 150px 1fr 1fr auto;
gap: 10px;
margin-bottom: 28px;
}
.filter-bar select,
.filter-bar input {
width: 100%;
padding: 11px 12px;
border: 1px solid var(--cf-border);
border-radius: 10px;
outline: none;
font-size: 14px;
font-family: inherit;
background: var(--cf-input-bg);
color: var(--cf-text-hi);
transition: .2s;
}
.filter-bar select option { background: var(--cf-bg-2); color: var(--cf-text-hi); }
.filter-bar input::placeholder { color: var(--cf-text-low); }
.filter-bar select:focus,
.filter-bar input:focus { border-color: var(--cf-blue); box-shadow: 0 0 0 4px rgba(79, 125, 250, .15); }
.filter-bar .clear-filters {
padding: 0 16px;
border: 1px solid var(--cf-border);
border-radius: 10px;
background: var(--cf-glass);
color: var(--cf-text-mid);
font-family: inherit;
font-size: 13.5px;
font-weight: 600;
cursor: pointer;
transition: .2s;
}
.filter-bar .clear-filters:hover { color: var(--cf-text-hi); border-color: var(--cf-blue); }
.pending-chip {
display: inline-block;
margin-left: 8px;
padding: 2px 9px;
border-radius: 999px;
font-size: 11px;
font-weight: 700;
background: rgba(245, 158, 11, .15);
color: #f59e0b;
border: 1px solid rgba(245, 158, 11, .35);
vertical-align: middle;
}
@media (max-width: 700px) {
.filter-bar { grid-template-columns: 1fr 1fr; }
}

/* ---------- Filter toggle + drawer ---------- */
.filter-toggle-btn {
position: fixed;
top: 26px;
right: 34px;
width: 48px;
height: 48px;
background: var(--cf-grad);
color: white;
border: none;
border-radius: 13px;
display: flex;
justify-content: center;
align-items: center;
cursor: pointer;
box-shadow: 0 10px 24px rgba(79, 125, 250, .35);
z-index: 1001;
transition: transform .2s, box-shadow .2s;
}
.filter-toggle-btn svg { width: 21px; height: 21px; stroke: white; }
.filter-toggle-btn:hover { transform: translateY(-2px) scale(1.04); box-shadow: 0 14px 30px rgba(79, 125, 250, .45); }

#right {
position: fixed;
top: 0;
right: -340px;
width: 320px;
height: 100vh;
overflow-y: auto;
padding: 84px 22px 24px;
z-index: 1000;
background: linear-gradient(180deg, var(--cf-bg-1), var(--cf-bg-0));
border-left: 1px solid var(--cf-border);
box-shadow: -20px 0 40px var(--cf-shadow);
transition: right .35s cubic-bezier(.4, 0, .2, 1);
}
#right.active { right: 0; }
.close-filter-btn {
position: absolute;
top: 22px;
right: 22px;
width: 34px;
height: 34px;
display: flex;
align-items: center;
justify-content: center;
border-radius: 9px;
color: var(--cf-text-mid);
background: var(--cf-glass);
font-size: 22px;
cursor: pointer;
transition: .2s;
}
.close-filter-btn:hover { color: var(--cf-text-hi); background: var(--cf-glass-strong); }
#right h3 {
color: var(--cf-text-hi);
font-size: 13px;
font-weight: 700;
letter-spacing: .05em;
text-transform: uppercase;
margin-bottom: 14px;
}
#tips, #loc { margin-top: 32px; color: var(--cf-text-hi); }
#tips:first-of-type { margin-top: 0; }
#tips p {
margin-bottom: 10px;
line-height: 1.55;
color: var(--cf-text-mid);
font-size: 13.5px;
padding: 10px 12px;
background: var(--cf-glass);
border-radius: 10px;
border: 1px solid var(--cf-border);
}
#loc ul { list-style: none; padding: 0; display: flex; flex-wrap: wrap; gap: 8px; }
#loc li {
color: var(--cf-text-mid);
font-size: 13px;
font-weight: 500;
padding: 7px 13px;
border-radius: 999px;
background: var(--cf-glass);
border: 1px solid var(--cf-border);
cursor: pointer;
transition: .2s;
}
#loc li:hover { border-color: var(--cf-blue); color: var(--cf-text-hi); background: var(--cf-glass-strong); }

/* ---------- Feed grid ---------- */
#feedContainer {
display: grid;
grid-template-columns: repeat(2, 1fr);
gap: 24px;
align-items: start;
}
#feedContainer .empty-state,
#feedContainer .loading-state {
grid-column: 1 / -1;
text-align: center;
color: var(--cf-text-mid);
padding: 60px 20px;
border: 1px dashed var(--cf-border);
border-radius: 16px;
font-size: 14.5px;
}

/* ---------- Post cards ---------- */
@keyframes cardIn {
from { opacity: 0; transform: translateY(10px); }
to { opacity: 1; transform: translateY(0); }
}
.postCard {
position: relative;
background: var(--cf-bg-2);
color: var(--cf-text-hi);
border: 1px solid var(--cf-border);
border-radius: 22px;
overflow: hidden;
box-shadow: 0 10px 30px var(--cf-shadow);
transition: border-color .25s, transform .25s, box-shadow .25s;
animation: cardIn .35s ease both;
display: flex;
flex-direction: column;
height: 480px;
}
.postCard.highlight { border-color: var(--cf-blue); box-shadow: 0 0 0 3px rgba(79, 125, 250, .35); }
.postCard::before {
content: "";
position: absolute;
top: 0; left: 0; right: 0;
height: 3px;
background: var(--cf-grad);
opacity: 0;
transition: opacity .25s;
}
.postCard:hover {
border-color: rgba(79, 125, 250, .4);
transform: translateY(-4px);
box-shadow: 0 18px 42px var(--cf-card-hover-shadow);
}
.postCard:hover::before { opacity: 1; }

.postHeader { display: flex; align-items: center; gap: 13px; padding: 18px 20px 14px; flex-shrink: 0; }
.postHeader .clickable-user {
display: flex;
align-items: center;
gap: 13px;
cursor: pointer;
border-radius: 10px;
padding: 4px 6px;
margin: -4px -6px;
transition: .18s ease;
min-width: 0;
}
.postHeader .clickable-user:hover { background: var(--cf-glass); }
.profilePic-wrap {
width: 48px;
height: 48px;
flex-shrink: 0;
border-radius: 50%;
background: var(--cf-grad);
padding: 2.5px;
display: flex;
}
.profilePic {
width: 100%;
height: 100%;
border-radius: 50%;
object-fit: cover;
border: 2px solid var(--cf-bg-2);
}
.postHeader-meta { min-width: 0; }
.postHeader h3 {
font-size: 14.5px;
font-weight: 600;
white-space: nowrap;
overflow: hidden;
text-overflow: ellipsis;
}
.postHeader small {
color: var(--cf-text-low);
font-size: 12px;
display: flex;
align-items: center;
gap: 5px;
margin-top: 2px;
}
.postHeader small::before {
content: "";
width: 5px;
height: 5px;
border-radius: 50%;
background: var(--cf-text-low);
flex-shrink: 0;
}

.postImage-wrap {
position: relative;
margin: 0 14px;
border-radius: 16px;
overflow: hidden;
height: 200px;
flex-shrink: 0;
}
.postImage {
width: 100%;
height: 100%;
object-fit: cover;
cursor: pointer;
display: block;
transition: transform .4s ease;
}
.postImage-wrap:hover .postImage { transform: scale(1.035); }
.itemTypeTag {
position: absolute;
top: 12px;
left: 12px;
font-size: 11.5px;
font-weight: 700;
letter-spacing: .03em;
text-transform: uppercase;
color: #fff;
background: rgba(10, 14, 28, .55);
backdrop-filter: blur(8px);
-webkit-backdrop-filter: blur(8px);
border: 1px solid rgba(255, 255, 255, .18);
padding: 6px 13px;
border-radius: 999px;
}
.itemTypeTag.type-lost { background: linear-gradient(135deg, rgba(239,68,99,.85), rgba(239,68,99,.65)); border-color: rgba(255,255,255,.25); }
.itemTypeTag.type-found { background: linear-gradient(135deg, rgba(52,199,132,.85), rgba(52,199,132,.65)); border-color: rgba(255,255,255,.25); }

.postBody {
padding: 16px 20px 8px;
color: var(--cf-text-hi);
flex: 1;
min-height: 0;
display: flex;
flex-direction: column;
overflow: hidden;
}
.postBody h4.chipTag {
display: inline-flex;
align-self: flex-start;
font-size: 12px;
font-weight: 700;
letter-spacing: .04em;
text-transform: uppercase;
color: var(--cf-blue);
background: rgba(79, 125, 250, .12);
padding: 4px 10px;
border-radius: 999px;
margin-bottom: 10px;
flex-shrink: 0;
}
.postBody h4.chipTag.type-lost { color: var(--cf-danger); background: rgba(239, 68, 99, .12); }
.postBody h4.chipTag.type-found { color: #1fa971; background: rgba(52, 199, 132, .14); }
.postBody p.desc {
font-size: 14.5px;
line-height: 1.6;
color: var(--cf-text-mid);
margin-bottom: 14px;
display: -webkit-box;
-webkit-line-clamp: 3;
-webkit-box-orient: vertical;
overflow: hidden;
overflow-wrap: anywhere;
}
.meta-chips {
display: flex;
flex-wrap: wrap;
gap: 8px;
margin-bottom: 4px;
margin-top: auto;
}
.meta-chip {
display: inline-flex;
align-items: center;
gap: 6px;
font-size: 12.5px;
font-weight: 500;
color: var(--cf-text-mid);
background: var(--cf-glass);
border: 1px solid var(--cf-border);
padding: 6px 12px;
border-radius: 999px;
}
.meta-chip svg { width: 13px; height: 13px; stroke: var(--cf-blue); flex-shrink: 0; }
.meta-chip b { color: var(--cf-text-hi); font-weight: 600; }

.postFooter {
display: flex;
flex-wrap: wrap;
gap: 6px;
padding: 12px 14px 14px;
margin-top: 6px;
flex-shrink: 0;
border-top: 1px solid var(--cf-border);
}
.postFooter button {
flex: 1;
border: none;
background: var(--cf-glass);
cursor: pointer;
font-size: 13px;
font-weight: 600;
font-family: inherit;
color: var(--cf-text-mid);
display: flex;
align-items: center;
justify-content: center;
gap: 7px;
padding: 10px 8px;
border-radius: 12px;
transition: background-color .2s, color .2s, transform .15s;
white-space: nowrap;
}
.postFooter button svg { width: 15px; height: 15px; stroke: currentColor; flex-shrink: 0; }
.postFooter button:hover:not(:disabled) { background: var(--cf-glass-strong); color: var(--cf-text-hi); transform: translateY(-1px); }
.postFooter button:disabled { opacity: .55; cursor: default; }
.postFooter button.liked { color: var(--cf-pink); background: rgba(244, 114, 182, .12); }
.postFooter button.liked svg { fill: var(--cf-pink); }
.postFooter button.deleteBtn { flex: 0 0 auto; padding: 10px 12px; }
.postFooter button.deleteBtn:hover:not(:disabled) { background: rgba(239, 68, 99, .12); color: var(--cf-danger); }

/* ---------- Comment / Edit modals ---------- */
#commentModal, #editModal {
display: none;
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: rgba(3, 5, 12, .78);
backdrop-filter: blur(4px);
z-index: 2000;
justify-content: center;
align-items: center;
}
#commentModal.active, #editModal.active { display: flex; }
.comment-box {
background: var(--cf-bg-2);
color: var(--cf-text-hi);
width: 90%;
max-width: 460px;
max-height: 80vh;
border-radius: 16px;
display: flex;
flex-direction: column;
overflow: hidden;
border: 1px solid var(--cf-border);
box-shadow: 0 20px 60px rgba(0, 0, 0, .45);
}
.comment-box-header {
display: flex;
justify-content: space-between;
align-items: center;
padding: 16px 20px;
border-bottom: 1px solid var(--cf-border);
}
.comment-box-header h3 { font-size: 15.5px; font-weight: 700; }
.comment-box-header .close-comment-btn {
cursor: pointer;
font-size: 24px;
line-height: 1;
color: var(--cf-text-mid);
transition: .2s;
}
.comment-box-header .close-comment-btn:hover { color: var(--cf-danger); }
.comment-list { padding: 16px 20px; overflow-y: auto; flex: 1; }
.comment-item { display: flex; gap: 10px; margin-bottom: 14px; }
.comment-item img {
width: 32px;
height: 32px;
border-radius: 50%;
object-fit: cover;
flex-shrink: 0;
cursor: pointer;
padding: 1px;
background: var(--cf-grad);
}
.comment-item .comment-bubble {
background: var(--cf-glass);
border: 1px solid var(--cf-border);
color: var(--cf-text-hi);
padding: 9px 13px;
border-radius: 12px;
font-size: 13.5px;
line-height: 1.5;
overflow-wrap: anywhere;
}
.comment-item .comment-bubble b {
display: block;
font-size: 12.5px;
font-weight: 700;
margin-bottom: 2px;
cursor: pointer;
width: fit-content;
color: var(--cf-blue);
}
.comment-item .comment-bubble b:hover { text-decoration: underline; }
.comment-form { display: flex; gap: 10px; padding: 16px 20px; border-top: 1px solid var(--cf-border); }
.comment-form input {
flex: 1;
padding: 11px 13px;
border: 1px solid var(--cf-border);
border-radius: 10px;
background: var(--cf-input-bg);
color: var(--cf-text-hi);
outline: none;
font-size: 13.5px;
font-family: inherit;
}
.comment-form input:focus { border-color: var(--cf-blue); }
.comment-form button {
background: var(--cf-grad);
color: white;
border: none;
padding: 11px 18px;
border-radius: 10px;
cursor: pointer;
font-size: 13.5px;
font-weight: 700;
font-family: inherit;
transition: filter .2s;
}
.comment-form button:hover { filter: brightness(1.1); }

/* Edit modal form */
.edit-form { padding: 16px 20px; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 7px; }
.edit-form label {
color: var(--cf-text-mid);
font-weight: 700;
font-size: 11.5px;
letter-spacing: .04em;
text-transform: uppercase;
margin-top: 8px;
}
.edit-form textarea,
.edit-form input[type="text"],
.edit-form input[type="date"],
.edit-form select,
.edit-form input[type="file"] {
padding: 10px 13px;
border: 1px solid var(--cf-border);
border-radius: 10px;
background: var(--cf-input-bg);
color: var(--cf-text-hi);
outline: none;
font-size: 13.5px;
font-family: inherit;
width: 100%;
}
.edit-form textarea:focus,
.edit-form input[type="text"]:focus,
.edit-form input[type="date"]:focus,
.edit-form select:focus { border-color: var(--cf-blue); }
.edit-form textarea { min-height: 90px; resize: vertical; }
#editImageStatus { font-size: 11.5px; color: var(--cf-text-low); }
#editImagePreview { display: none; max-width: 100%; max-height: 170px; border-radius: 10px; margin-top: 4px; object-fit: cover; }
#editSaveBtn {
margin-top: 10px;
padding: 12px;
border: none;
border-radius: 10px;
background: var(--cf-grad);
color: white;
font-weight: 700;
font-size: 13.5px;
font-family: inherit;
cursor: pointer;
transition: filter .2s;
}
#editSaveBtn:hover:not(:disabled) { filter: brightness(1.1); }
#editSaveBtn:disabled { opacity: .6; cursor: not-allowed; }

/* ---------- Image lightbox ---------- */
#imageModal {
display: none;
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: rgba(3, 5, 12, .88);
backdrop-filter: blur(4px);
z-index: 2000;
justify-content: center;
align-items: center;
}
#imageModal.active { display: flex; }
#imageModal img { max-width: 90%; max-height: 85vh; border-radius: 14px; box-shadow: 0 20px 60px rgba(0, 0, 0, .6); }
.close-modal-btn {
position: absolute;
top: 26px;
right: 34px;
width: 42px;
height: 42px;
display: flex;
align-items: center;
justify-content: center;
border-radius: 50%;
background: rgba(255, 255, 255, .08);
color: white;
font-size: 26px;
font-weight: bold;
cursor: pointer;
line-height: 1;
transition: .2s;
}
.close-modal-btn:hover { background: var(--cf-danger); }

/* ---------- Scrollbars ---------- */
main ::-webkit-scrollbar, #right::-webkit-scrollbar, .comment-list::-webkit-scrollbar, .edit-form::-webkit-scrollbar { width: 7px; }
main ::-webkit-scrollbar-thumb, #right::-webkit-scrollbar-thumb, .comment-list::-webkit-scrollbar-thumb, .edit-form::-webkit-scrollbar-thumb {
background: var(--cf-border);
border-radius: 20px;
}

@media(max-width: 900px) {
.feed-wrap { max-width: none; }
}
@media(max-width: 700px) {
body { flex-direction: column; }
aside:not(#right) {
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
main { padding: 22px 18px 50px; }
.feed-wrap { max-width: 100%; }
.filter-toggle-btn { top: 16px; right: 16px; width: 44px; height: 44px; }
#right { width: 260px; right: -280px; }
#imageModal img { max-width: 95%; }
.comment-box { width: 95%; max-height: 85vh; }
#feedContainer { grid-template-columns: 1fr; }
.postCard { height: 460px; }
.postImage-wrap { height: 170px; }
.postFooter button span.btn-label { display: none; }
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
<a href="friends.php" id="friendsNavLink">Friends <span class="nav-badge" data-badge="friends"></span></a>
<a href="profiledashboard.php">Profile</a>
<a href="Settings.php">Settings</a>
<a href="Notifications.php">Notifications <span class="nav-badge" data-badge="notifications"></span></a>
</nav>
</div>
<div id="logout">
<button type="button">
<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
Logout
</button>
</div>
</aside>
<main>
<div class="feed-wrap">
<div class="feed-head">
<h2>Home Feed</h2>
<p class="subtitle">See the latest lost and found items posted by our university community.</p>
</div>

<div class="search-wrap">
<span class="search-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></span>
<input id="search" type="text" placeholder="Search Anything" autocomplete="off">
</div>

<div class="filter-bar" id="filterBar">
<select id="filterType" aria-label="Lost or Found">
<option value="">Lost &amp; Found</option>
<option value="Lost">Lost</option>
<option value="Found">Found</option>
</select>
<select id="filterCategory" aria-label="Category">
<option value="">All categories</option>
<option value="Electronics">Electronics</option>
<option value="Documents">Documents</option>
<option value="Accessories">Accessories</option>
<option value="Books and Study Materials">Books and Study Materials</option>
<option value="Personal Items">Personal Items</option>
<option value="Others">Others</option>
</select>
<input id="filterLocation" type="text" placeholder="Location (e.g. Library)" autocomplete="off" aria-label="Location">
<button type="button" class="clear-filters" id="clearFilters">Clear</button>
</div>

<div id="feedContainer"><p class="loading-state">Loading...</p></div>
</div>
</main>
<button type="button" class="filter-toggle-btn" id="filterToggleBtn" aria-label="Open tips and locations">
<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"></line><line x1="8" y1="12" x2="20" y2="12"></line><line x1="12" y1="18" x2="20" y2="18"></line><circle cx="6" cy="12" r="1.5" fill="currentColor"></circle><circle cx="10" cy="18" r="1.5" fill="currentColor"></circle></svg>
</button>
<aside id="right">
<span class="close-filter-btn" id="filterCloseBtn">×</span>

<div id="tips">
<h3>Quick Tips</h3>
<p>If you found an item, make sure to post it so the owner can find it easily.</p>
<p>Provide accurate location details to help others locate items quickly.</p>
</div>
<div id="loc">
<h3>Popular Locations</h3>
<ul>
<li>Library</li>
<li>Floor 1</li>
<li>Canteen</li>
<li>Floor 4</li>
<li>Prayer Spot</li>
</ul>
</div>
</aside>

<div id="imageModal">
<span class="close-modal-btn">&times;</span>
<img id="imageModalImg" src="" alt="Full size post image">
</div>

<div id="commentModal">
<div class="comment-box">
<div class="comment-box-header">
<h3>Comments</h3>
<span class="close-comment-btn" id="commentCloseBtn">&times;</span>
</div>
<div class="comment-list" id="commentList"><p style="color:var(--cf-text-mid);">Loading comments...</p></div>
<form class="comment-form" id="commentForm">
<input type="text" id="commentInput" placeholder="Write a comment..." maxlength="500" autocomplete="off">
<button type="submit">Send</button>
</form>
</div>
</div>

<div id="editModal">
<div class="comment-box">
<div class="comment-box-header">
<h3>Edit Post</h3>
<span class="close-comment-btn" id="editCloseBtn">&times;</span>
</div>
<form class="edit-form" id="editForm">
<input type="hidden" id="editItemId">
<label for="editPostType">Post Type</label>
<select id="editPostType">
<option value="">Select Post Type</option>
<option value="Lost">Lost</option>
<option value="Found">Found</option>
</select>
<label for="editDescription">Description</label>
<textarea id="editDescription" required placeholder="What did you lose or find?"></textarea>
<label for="editLocation">Location</label>
<input type="text" id="editLocation" required placeholder="Enter Location">
<label for="editDate">Date</label>
<input type="date" id="editDate" required>
<label for="editItemType">Item Type</label>
<select id="editItemType" required>
<option value="">Select Item Type</option>
<option>Electronics</option>
<option>Documents</option>
<option>Accessories</option>
<option>Books and Study Materials</option>
<option>Personal Items</option>
<option>Others</option>
</select>
<label for="editImage">Replace Image (optional)</label>
<input type="file" id="editImage" accept="image/*">
<div id="editImageStatus">Leave empty to keep current image</div>
<img id="editImagePreview" alt="New image preview">
<button type="submit" id="editSaveBtn">Save Changes</button>
</form>
</div>
</div>

<script src="theme.js"></script>
<script>
/* =====================================================================
   PAGE STATE
   ===================================================================== */
const CURRENT_USER_ID = <?php echo (int) $me['id']; ?>;
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

let activeCommentItemId = null;
let editSelectedImageDataUrl = null;
let hashHandled = false;
// Posts currently shown, keyed by id. Buttons only carry the id, so no post
// data is ever put inside an inline onclick attribute.
const postsById = new Map();

const ICONS = {
heart: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"></path></svg>',
comment: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>',
share: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"></line><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"></line></svg>',
edit: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>',
trash: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>',
pin: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 12-9 12s-9-5-9-12a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>',
calendar: '<svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>'
};

/* =====================================================================
   SECURITY HELPERS
   ===================================================================== */

// Escapes text for safe use in HTML text AND in quoted attributes.
function escapeHtml(value) {
return String(value == null ? "" : value).replace(/[&<>"']/g, function (c) {
return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
});
}

// Blocks javascript:/vbscript: URLs; allows data:image, http(s) and relative paths.
function safeUrl(url) {
const u = String(url == null ? "" : url).trim();
if (/^\s*(javascript|vbscript):/i.test(u)) return "";
if (/^data:/i.test(u) && !/^data:image\//i.test(u)) return "";
return u;
}

// Every state-changing request goes through here: it attaches the CSRF token
// (as both a header and a body field) and safely parses the JSON response.
async function apiPost(url, params) {
const body = params instanceof URLSearchParams ? params : new URLSearchParams(params || {});
body.set("csrf_token", CSRF_TOKEN);
const res = await fetch(url, {
method: "POST",
credentials: "same-origin",
headers: {
"Content-Type": "application/x-www-form-urlencoded",
"X-CSRF-Token": CSRF_TOKEN
},
body: body
});
const raw = await res.text();
let data;
try {
data = JSON.parse(raw);
} catch (e) {
console.error("Server did not return valid JSON from " + url + ". Raw response:\n", raw);
throw new Error("bad-json");
}
return { res: res, data: data };
}

function apiErrorMessage(result, fallback) {
if (result.res.status === 403) return result.data.message || "Security check failed. Please refresh the page and try again.";
if (result.res.status === 401) return "Your session expired. Please log in again.";
return result.data.message || fallback;
}

/* =====================================================================
   SMALL HELPERS
   ===================================================================== */
function typeClass(label) {
const t = (label || "").toLowerCase();
if (t === "lost") return "type-lost";
if (t === "found") return "type-found";
return "";
}

function toggleFilterBar() {
document.getElementById("right").classList.toggle("active");
}

function goToInbox(userId) {
userId = parseInt(userId, 10);
if (!userId || Number.isNaN(userId) || userId === CURRENT_USER_ID) return;
window.location.href = "Messages.php?with=" + encodeURIComponent(userId);
}

/* =====================================================================
   IMAGE LIGHTBOX
   ===================================================================== */
function openImageModal(src) {
const safe = safeUrl(src);
if (!safe) return;
document.getElementById("imageModalImg").src = safe;
document.getElementById("imageModal").classList.add("active");
}
function closeImageModal() {
document.getElementById("imageModal").classList.remove("active");
document.getElementById("imageModalImg").src = "";
}
document.getElementById("imageModal").addEventListener("click", function (event) {
if (event.target.id === "imageModal" || event.target.classList.contains("close-modal-btn")) {
closeImageModal();
}
});

/* =====================================================================
   POST ACTIONS — like, delete, share
   ===================================================================== */
async function likePost(id) {
const btn = document.querySelector('.postFooter button[data-like-item="' + id + '"]');
if (btn) btn.disabled = true;
try {
const result = await apiPost("api/items_like.php", { id: id });
if (!result.res.ok || !result.data.success) {
alert(apiErrorMessage(result, "Couldn't like this post."));
return;
}
if (btn) {
btn.classList.toggle("liked", !!result.data.liked);
const label = btn.querySelector(".btn-label");
if (label) label.textContent = "Like (" + result.data.likes + ")";
}
} catch (e) {
alert("Couldn't reach the server. Please try again.");
} finally {
if (btn) btn.disabled = false;
}
}

async function deletePost(id) {
if (!confirm("Are you sure you want to delete this post?")) return;
try {
const result = await apiPost("api/items_delete.php", { id: id });
if (!result.res.ok || !result.data.success) {
alert(apiErrorMessage(result, "Couldn't delete this post."));
return;
}
alert("Post deleted successfully.");
loadFeed(currentKeyword);
} catch (e) {
alert("Couldn't reach the server. Please try again.");
}
}

async function sharePost(post) {
const shareUrl = window.location.origin + window.location.pathname + "#post-" + post.id;
const label = post.postType || post.itemType || "Item";
const shareText = label + " — " + (post.description || "").slice(0, 100);

if (navigator.share) {
try {
await navigator.share({ title: "CampusFind", text: shareText, url: shareUrl });
} catch (err) { /* user cancelled */ }
return;
}
try {
await navigator.clipboard.writeText(shareUrl);
alert("Link copied to clipboard!");
} catch (err) {
prompt("Copy this link to share:", shareUrl);
}
}

/* =====================================================================
   COMMENTS MODAL
   ===================================================================== */
function openCommentModal(itemId) {
activeCommentItemId = itemId;
document.getElementById("commentModal").classList.add("active");
document.getElementById("commentInput").value = "";
loadComments(itemId);
}
function closeCommentModal() {
document.getElementById("commentModal").classList.remove("active");
activeCommentItemId = null;
}
document.getElementById("commentModal").addEventListener("click", function (event) {
if (event.target.id === "commentModal") closeCommentModal();
});
document.getElementById("commentCloseBtn").addEventListener("click", closeCommentModal);

function renderComments(comments) {
const list = document.getElementById("commentList");
if (comments.length === 0) {
list.innerHTML = '<p style="color:var(--cf-text-mid);">No comments yet. Be the first!</p>';
return;
}
list.innerHTML = comments.map(function (c) {
const avatar = escapeHtml(safeUrl(c.profileImage) || "default-profile.png");
return `
<div class="comment-item">
<img class="comment-user-link" data-user-id="${escapeHtml(c.userId)}" src="${avatar}" alt="">
<div class="comment-bubble">
<b class="comment-user-link" data-user-id="${escapeHtml(c.userId)}">${escapeHtml(c.username)}</b>
${escapeHtml(c.body)}
</div>
</div>`;
}).join("");
list.scrollTop = list.scrollHeight;

list.querySelectorAll(".comment-user-link").forEach(function (el) {
el.addEventListener("click", function () {
goToInbox(el.dataset.userId);
});
});
}

async function loadComments(itemId) {
const list = document.getElementById("commentList");
list.innerHTML = '<p style="color:var(--cf-text-mid);">Loading comments...</p>';
try {
const res = await fetch("api/items_comment_list.php?item_id=" + encodeURIComponent(itemId), { credentials: "same-origin" });
const data = await res.json();
if (!data.success) {
list.innerHTML = '<p style="color:var(--cf-text-mid);">Couldn\'t load comments.</p>';
return;
}
renderComments(data.comments);
} catch (e) {
list.innerHTML = '<p style="color:var(--cf-text-mid);">Couldn\'t load comments.</p>';
}
}

function updateCommentCountOnCard(itemId, count) {
const btn = document.querySelector('.postFooter button[data-comment-item="' + itemId + '"]');
if (btn) {
const label = btn.querySelector(".btn-label");
if (label) label.textContent = "Comment (" + count + ")";
}
}

document.getElementById("commentForm").addEventListener("submit", async function (event) {
event.preventDefault();
if (!activeCommentItemId) return;

const input = document.getElementById("commentInput");
const submitBtn = event.target.querySelector('button[type="submit"]');
const body = input.value.trim();
if (body === "") return;

submitBtn.disabled = true;
try {
const result = await apiPost("api/items_comment_add.php", { item_id: activeCommentItemId, body: body });
if (!result.res.ok || !result.data.success) {
alert(apiErrorMessage(result, "Couldn't post comment. (HTTP " + result.res.status + ")"));
return;
}
input.value = "";
loadComments(activeCommentItemId);
updateCommentCountOnCard(activeCommentItemId, result.data.commentsCount);
} catch (err) {
if (err.message === "bad-json") {
alert("Server error while posting comment. Check the browser console (F12) for the raw response.");
} else {
alert("Couldn't reach the server. Check your connection and try again.");
}
} finally {
submitBtn.disabled = false;
}
});

/* =====================================================================
   EDIT POST
   ===================================================================== */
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

function openEditModal(post) {
document.getElementById("editItemId").value = post.id;
document.getElementById("editPostType").value = post.postType || "";
document.getElementById("editDescription").value = post.description || "";
document.getElementById("editLocation").value = post.location || "";
document.getElementById("editDate").value = post.date || "";
document.getElementById("editItemType").value = post.itemType || "";

editSelectedImageDataUrl = null;
document.getElementById("editImage").value = "";
document.getElementById("editImageStatus").textContent = "Leave empty to keep current image";

const preview = document.getElementById("editImagePreview");
const safe = safeUrl(post.image);
if (safe) {
preview.src = safe;
preview.style.display = "block";
} else {
preview.removeAttribute("src");
preview.style.display = "none";
}
document.getElementById("editModal").classList.add("active");
}
function closeEditModal() {
document.getElementById("editModal").classList.remove("active");
}
document.getElementById("editModal").addEventListener("click", function (event) {
if (event.target.id === "editModal") closeEditModal();
});
document.getElementById("editCloseBtn").addEventListener("click", closeEditModal);

document.getElementById("editImage").addEventListener("change", function () {
const status = document.getElementById("editImageStatus");
const preview = document.getElementById("editImagePreview");

if (this.files.length === 0) {
editSelectedImageDataUrl = null;
status.textContent = "Leave empty to keep current image";
return;
}
const file = this.files[0];
status.textContent = "Compressing " + file.name + "...";

compressImage(file, 800, 0.75).then(function (dataUrl) {
editSelectedImageDataUrl = dataUrl;
preview.src = dataUrl;
preview.style.display = "block";
status.textContent = "Ready: " + file.name;
}).catch(function () {
editSelectedImageDataUrl = null;
status.textContent = "Couldn't read that image. Please try a different photo (JPEG, PNG, or WEBP).";
});
});

document.getElementById("editForm").addEventListener("submit", async function (e) {
e.preventDefault();

const saveBtn = document.getElementById("editSaveBtn");
const id = document.getElementById("editItemId").value;
const postType = document.getElementById("editPostType").value;
const description = document.getElementById("editDescription").value.trim();
const location = document.getElementById("editLocation").value.trim();
const date = document.getElementById("editDate").value;
const itemType = document.getElementById("editItemType").value;

if (!description) { alert("Please enter a description."); return; }
if (!location) { alert("Please enter the location."); return; }
if (!date) { alert("Please select a date."); return; }
if (!itemType) { alert("Please select an item type."); return; }

saveBtn.disabled = true;
saveBtn.textContent = "Saving...";

const params = new URLSearchParams();
params.append("id", id);
params.append("description", description);
params.append("location", location);
params.append("date", date);
params.append("itemType", itemType);
if (postType) params.append("postType", postType);
if (editSelectedImageDataUrl) params.append("image", editSelectedImageDataUrl);

try {
const result = await apiPost("api/items_edit.php", params);
if (!result.res.ok || !result.data.success) {
alert(apiErrorMessage(result, "Couldn't save changes. (HTTP " + result.res.status + ")"));
return;
}
closeEditModal();
if (result.data.pending) alert(result.data.message || "Your changes will be visible after an admin approves them.");
loadFeed(currentKeyword);
} catch (err) {
if (err.message === "bad-json") {
alert("Server error while saving. Check the browser console (F12) for the raw response.");
} else {
alert("Something went wrong. Please try again.");
}
} finally {
saveBtn.disabled = false;
saveBtn.textContent = "Save Changes";
}
});

/* =====================================================================
   RENDERING — every value from the server is escaped before it reaches
   innerHTML. Buttons carry only data-action / data-id; clicks are handled
   by ONE delegated listener on #feedContainer (see below).
   ===================================================================== */
function renderPosts(posts) {
const feedContainer = document.getElementById("feedContainer");
postsById.clear();

if (posts.length === 0) {
feedContainer.innerHTML = hasActiveFilters()
? '<p class="empty-state">No posts match these filters.</p>'
: '<p class="empty-state">No posts yet.</p>';
return;
}

feedContainer.innerHTML = posts.map(function (post) {
postsById.set(String(post.id), post);

const id = escapeHtml(post.id);
// Lost/Found comes from post.postType (new column). Older API responses
// without it fall back to itemType so nothing breaks during migration.
const tagLabel = post.postType || post.itemType || "";
const typeCls = typeClass(post.postType);
const image = escapeHtml(safeUrl(post.image));
const avatar = escapeHtml(safeUrl(post.profileImage) || "default-profile.png");
const commentLabel = "Comment" + (typeof post.commentsCount === "number" ? " (" + post.commentsCount + ")" : "");
const categoryChip = (post.postType && post.itemType)
? '<span class="meta-chip"><b>' + escapeHtml(post.itemType) + '</b></span>' : "";
const isOwner = Number(post.ownerId) === CURRENT_USER_ID;

return `
<div class="postCard" id="post-${id}">
<div class="postHeader">
<div class="clickable-user" data-action="user" data-owner-id="${escapeHtml(post.ownerId)}">
<div class="profilePic-wrap">
<img class="profilePic" src="${avatar}" alt="">
</div>
<div class="postHeader-meta">
<h3>${escapeHtml(post.username)}</h3>
<small>${escapeHtml(post.createdAt)}${post.status === "pending" ? '<span class="pending-chip">Pending approval</span>' : ""}</small>
</div>
</div>
</div>
${image ? `
<div class="postImage-wrap">
<span class="itemTypeTag ${typeCls}">${escapeHtml(tagLabel)}</span>
<img class="postImage" src="${image}" alt="Post image" data-action="image" data-id="${id}">
</div>` : ""}
<div class="postBody ${image ? "" : "no-image"}">
${!image ? `<h4 class="chipTag ${typeCls}">${escapeHtml(tagLabel)}</h4>` : ""}
<p class="desc">${escapeHtml(post.description)}</p>
<div class="meta-chips">
<span class="meta-chip">${ICONS.pin}<b>${escapeHtml(post.location)}</b></span>
<span class="meta-chip">${ICONS.calendar}<b>${escapeHtml(post.date)}</b></span>
${categoryChip}
</div>
</div>
<div class="postFooter">
<button type="button" class="${post.likedByMe ? "liked" : ""}" data-action="like" data-like-item="${id}" data-id="${id}">
${ICONS.heart} <span class="btn-label">Like (${escapeHtml(post.likes)})</span>
</button>
<button type="button" data-action="comment" data-comment-item="${id}" data-id="${id}">
${ICONS.comment} <span class="btn-label">${escapeHtml(commentLabel)}</span>
</button>
<button type="button" data-action="share" data-id="${id}">
${ICONS.share} <span class="btn-label">Share</span>
</button>
${isOwner ? `
<button type="button" data-action="edit" data-id="${id}">
${ICONS.edit} <span class="btn-label">Edit</span>
</button>
<button type="button" class="deleteBtn" data-action="delete" data-id="${id}" aria-label="Delete post">
${ICONS.trash}
</button>` : ""}
</div>
</div>`;
}).join("");
}

// One click listener for every button/image/user area inside the feed.
document.getElementById("feedContainer").addEventListener("click", function (event) {
const el = event.target.closest("[data-action]");
if (!el) return;
const action = el.dataset.action;
const id = el.dataset.id;
const post = postsById.get(String(id));

switch (action) {
case "like": likePost(id); break;
case "comment": openCommentModal(id); break;
case "share": if (post) sharePost(post); break;
case "edit": if (post) openEditModal(post); break;
case "delete": deletePost(id); break;
case "image": if (post) openImageModal(post.image); break;
case "user": goToInbox(el.dataset.ownerId); break;
}
});

// Opens the post that a shared link (#post-123) points to.
function scrollToHashPost() {
if (hashHandled) return;
const m = window.location.hash.match(/^#post-(\d+)$/);
if (!m) { hashHandled = true; return; }
const card = document.getElementById("post-" + m[1]);
hashHandled = true;
if (card) {
card.scrollIntoView({ behavior: "smooth", block: "center" });
card.classList.add("highlight");
setTimeout(function () { card.classList.remove("highlight"); }, 2500);
}
}

let currentKeyword = "";
let feedRequestId = 0;

// Current values of the filter bar (sent to api/items_list.php as type / category / location)
function getFilters() {
return {
type: document.getElementById("filterType").value,
category: document.getElementById("filterCategory").value,
location: document.getElementById("filterLocation").value.trim()
};
}

function hasActiveFilters() {
const f = getFilters();
return !!(currentKeyword || f.type || f.category || f.location);
}

async function loadFeed(keyword) {
currentKeyword = keyword || "";
const feedContainer = document.getElementById("feedContainer");
feedContainer.innerHTML = '<p class="loading-state">Loading...</p>';
const query = new URLSearchParams();
const filters = getFilters();
if (currentKeyword) query.set("q", currentKeyword);
if (filters.type) query.set("type", filters.type);
if (filters.category) query.set("category", filters.category);
if (filters.location) query.set("location", filters.location);
const qs = query.toString();
const url = "api/items_list.php" + (qs ? "?" + qs : "");
const requestId = ++feedRequestId; // ignore stale responses if the user types quickly
try {
const res = await fetch(url, { credentials: "same-origin" });
const data = await res.json();
if (requestId !== feedRequestId) return;
if (!data.success) {
feedContainer.innerHTML = '<p class="empty-state">Couldn\'t load posts.</p>';
return;
}
renderPosts(data.items);
scrollToHashPost();
} catch (e) {
if (requestId !== feedRequestId) return;
feedContainer.innerHTML = '<p class="empty-state">Couldn\'t load posts.</p>';
}
}

/* =====================================================================
   PAGE STARTUP
   ===================================================================== */
document.addEventListener("DOMContentLoaded", function () {
// Highlight the nav link that matches the current page.
const currentPage = window.location.pathname.split("/").pop();
document.querySelectorAll("nav a").forEach(function (link) {
const linkPage = link.getAttribute("href").split("/").pop();
if (linkPage === currentPage) link.classList.add("active");
});

loadFeed();

document.getElementById("filterToggleBtn").addEventListener("click", toggleFilterBar);
document.getElementById("filterCloseBtn").addEventListener("click", toggleFilterBar);

document.querySelector("#logout button").addEventListener("click", function () {
if (confirm("Are you sure you want to logout?")) {
cfLogout();
}
});

// Search: Enter searches immediately; typing searches after a short pause.
const search = document.getElementById("search");
let searchTimer = null;
search.addEventListener("keydown", function (event) {
if (event.key === "Enter") {
event.preventDefault();
clearTimeout(searchTimer);
loadFeed(search.value.trim());
}
});
search.addEventListener("input", function () {
clearTimeout(searchTimer);
searchTimer = setTimeout(function () {
const keyword = search.value.trim();
if (keyword !== currentKeyword) loadFeed(keyword);
}, 400);
});

// Filter bar: Lost/Found + category reload immediately; location after a short pause.
document.getElementById("filterType").addEventListener("change", function () { loadFeed(search.value.trim()); });
document.getElementById("filterCategory").addEventListener("change", function () { loadFeed(search.value.trim()); });
const filterLocation = document.getElementById("filterLocation");
let locationTimer = null;
filterLocation.addEventListener("input", function () {
clearTimeout(locationTimer);
locationTimer = setTimeout(function () { loadFeed(search.value.trim()); }, 400);
});
filterLocation.addEventListener("keydown", function (event) {
if (event.key === "Enter") {
event.preventDefault();
clearTimeout(locationTimer);
loadFeed(search.value.trim());
}
});
document.getElementById("clearFilters").addEventListener("click", function () {
document.getElementById("filterType").value = "";
document.getElementById("filterCategory").value = "";
filterLocation.value = "";
search.value = "";
loadFeed("");
});

// Popular location chips set the location filter.
document.querySelectorAll("#loc li").forEach(function (loc) {
loc.addEventListener("click", function () {
filterLocation.value = loc.textContent.trim();
loadFeed(search.value.trim());
});
});

// Escape closes whichever modal is open.
document.addEventListener("keydown", function (event) {
if (event.key !== "Escape") return;
closeImageModal();
closeCommentModal();
closeEditModal();
});
});
</script>
<script src="navbadges.js"></script>
</body>
</html>
