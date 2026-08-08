<?php
require_once __DIR__ . '/includes/notifications.php';
requireLogin();
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home Feed</title>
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
.theme-toggle {
margin: 0 auto 20px auto;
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
transition: .3s;
font-size: 18px;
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
main {
flex: 1;
padding: 35px;
}
#search {
width: 100%;
padding: 13px;
border: none;
border-radius: 10px;
outline: none;
font-size: 16px;
margin-bottom: 25px;
background: var(--color-card-bg);
color: var(--color-card-text);
}
h2 {
color: white;
margin-bottom: 8px;
}
.subtitle {
color: var(--color-muted-text);
margin-bottom: 25px;
}
.filter-toggle-btn {
position: fixed;
top: 25px;
right: 25px;
width: 50px;
height: 50px;
background: var(--color-sidebar-item-bg);
color: white;
border-radius: 10px;
display: flex;
justify-content: center;
align-items: center;
font-size: 24px;
cursor: pointer;
box-shadow: 0 6px 15px var(--shadow-color);
z-index: 1001;
transition: .3s;
}
.filter-toggle-btn:hover {
transform: scale(1.08);
}
#right {
position: fixed;
top: 0;
right: -320px;
width: 300px;
height: 100vh;
overflow-y: auto;
padding: 80px 20px 20px;
z-index: 1000;
box-shadow: -5px 0 20px var(--shadow-color);
transition: .4s ease;
}
#right.active {
right: 0;
}
.close-filter-btn {
position: absolute;
top: 18px;
right: 20px;
color: white;
font-size: 34px;
cursor: pointer;
}
#right h3 {
color: white;
margin-bottom: 15px;
}
#right select {
width: 100%;
padding: 12px;
border: none;
border-radius: 10px;
margin-bottom: 15px;
outline: none;
background: var(--color-card-bg);
color: var(--color-card-text);
}
#filter {
width: 100%;
padding: 12px;
border: none;
border-radius: 10px;
background: var(--color-card-bg);
color:var(--color-accent-text);
font-weight: bold;
cursor: pointer;
transition: .3s;
}
#filter:hover {
background: var(--color-muted-text);
}
#tips,
#loc {
margin-top: 35px;
color: white;
}
#tips h3,
#loc h3 {
margin-bottom: 12px;
}
#tips p {
margin-bottom: 10px;
line-height: 1.6;
color: var(--color-muted-text);
}
ul {
padding-left: 18px;
}
li {
margin-bottom: 10px;
color: var(--color-muted-text);
}
.postCard {
background: var(--color-card-bg);
color: var(--color-card-text);
border-radius: 12px;
margin-bottom: 25px;
overflow: hidden;
box-shadow: 0 5px 15px var(--shadow-color);
}
.postHeader {
display: flex;
align-items: center;
gap: 15px;
padding: 15px;
}
.postHeader .clickable-user {
display: flex;
align-items: center;
gap: 15px;
cursor: pointer;
border-radius: 8px;
padding: 4px;
transition: .2s;
}
.postHeader .clickable-user:hover {
background: var(--color-sidebar-item-bg);
}
.postHeader .clickable-user:hover h3,
.postHeader .clickable-user:hover small {
color: white;
}
.profilePic {
width: 50px;
height: 50px;
border-radius: 50%;
object-fit: cover;
}
.postImage {
width: 100%;
max-height: 280px;
object-fit: cover;
cursor: pointer;
transition: .3s;
}
.postImage:hover {
opacity: .9;
}
.postBody {
padding: 20px;
color: var(--color-card-text);
}
.postFooter {
display: flex;
justify-content: space-around;
padding: 15px;
border-top: 1px solid var(--color-border);
}
.postFooter button {
border: none;
background: none;
cursor: pointer;
font-size: 16px;
font-weight: bold;
color: var(--color-card-text);
}
/* Comment modal */
#commentModal {
display: none;
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: rgba(0, 0, 0, .6);
z-index: 2000;
justify-content: center;
align-items: center;
}
#commentModal.active {
display: flex;
}
.comment-box {
background: var(--color-card-bg);
color: var(--color-card-text);
width: 90%;
max-width: 480px;
max-height: 80vh;
border-radius: 12px;
display: flex;
flex-direction: column;
overflow: hidden;
}
.comment-box-header {
display: flex;
justify-content: space-between;
align-items: center;
padding: 15px 20px;
border-bottom: 1px solid var(--color-border);
}
.comment-box-header .close-comment-btn {
cursor: pointer;
font-size: 28px;
line-height: 1;
}
.comment-list {
padding: 15px 20px;
overflow-y: auto;
flex: 1;
}
.comment-item {
display: flex;
gap: 10px;
margin-bottom: 14px;
}
.comment-item img {
width: 34px;
height: 34px;
border-radius: 50%;
object-fit: cover;
flex-shrink: 0;
}
.comment-item .comment-bubble {
background: var(--color-sidebar-bg);
color: white;
padding: 8px 12px;
border-radius: 10px;
font-size: 14px;
}
.comment-item .comment-bubble b {
display: block;
font-size: 13px;
margin-bottom: 2px;
}
.comment-form {
display: flex;
gap: 10px;
padding: 15px 20px;
border-top: 1px solid var(--color-border);
}
.comment-form input {
flex: 1;
padding: 10px 12px;
border: 1px solid var(--color-placeholder-border);
border-radius: 8px;
background: var(--color-app-bg);
color: var(--color-card-text);
outline: none;
}
.comment-form button {
background: var(--color-app-bg);
color: white;
border: none;
padding: 10px 16px;
border-radius: 8px;
cursor: pointer;
}
#imageModal {
display: none;
position: fixed;
top: 0;
left: 0;
width: 100%;
height: 100%;
background: rgba(0, 0, 0, .85);
z-index: 2000;
justify-content: center;
align-items: center;
}
#imageModal.active {
display: flex;
}
#imageModal img {
max-width: 90%;
max-height: 85vh;
border-radius: 10px;
box-shadow: 0 10px 30px rgba(0, 0, 0, .5);
}
.close-modal-btn {
position: absolute;
top: 25px;
right: 35px;
color: white;
font-size: 40px;
font-weight: bold;
cursor: pointer;
line-height: 1;
}
.close-modal-btn:hover {
color: var(--color-danger);
}
@media(max-width:600px) {
body {
flex-direction: column;
}
aside:not(#right) {
width: 100%;
}
main {
padding: 20px;
}
#right {
width: 260px;
right: -280px;
}
#imageModal img {
max-width: 95%;
}
.comment-box {
width: 95%;
max-height: 85vh;
}
}
</style>
</head>
<body>
<aside>
<div>
<div class="logo">
CampusFind
</div>
<button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">🌙</button>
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
<div id="logout">
<button>Logout</button>
</div>
</aside>
<main>
<input id="search" type="text" placeholder="Search Anything">
<h2>Home Feed</h2>
<p class="subtitle">
See the latest lost and found items posted by our university community.
</p>
<div id="feedContainer"><p style="color:white;">Loading...</p></div>
</main>
<div class="filter-toggle-btn" onclick="toggleFilterBar()">▤</div>
<aside id="right">
<span class="close-filter-btn" onclick="toggleFilterBar()">×</span>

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

<div id="imageModal" onclick="closeImageModal(event)">
<span class="close-modal-btn" onclick="closeImageModal(event)">&times;</span>
<img id="imageModalImg" src="" alt="Full size post image">
</div>

<div id="commentModal" onclick="closeCommentModalOverlay(event)">
<div class="comment-box" onclick="event.stopPropagation()">
<div class="comment-box-header">
<h3>Comments</h3>
<span class="close-comment-btn" onclick="closeCommentModal()">&times;</span>
</div>
<div class="comment-list" id="commentList"><p style="color:var(--color-muted-text);">Loading comments...</p></div>
<form class="comment-form" id="commentForm">
<input type="text" id="commentInput" placeholder="Write a comment..." maxlength="500" autocomplete="off">
<button type="submit">Send</button>
</form>
</div>
</div>

<script src="theme.js"></script>
<script>
const CURRENT_USER_ID = <?php echo (int) $me['id']; ?>;
let activeCommentItemId = null;

function toggleFilterBar() {
document.getElementById("right").classList.toggle("active");
}

function openImageModal(src) {
const modal = document.getElementById("imageModal");
const modalImg = document.getElementById("imageModalImg");
modalImg.src = src;
modal.classList.add("active");
}
function closeImageModal(event) {
if (event.target.id === "imageModal" || event.target.classList.contains("close-modal-btn")) {
document.getElementById("imageModal").classList.remove("active");
document.getElementById("imageModalImg").src = "";
}
}

function goToInbox(userId) {
if (!userId || Number(userId) === CURRENT_USER_ID) return;
window.location.href = "Messages.php?to=" + encodeURIComponent(userId);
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

async function likePost(id) {
const res = await fetch("api/items_like.php", {
method: "POST",
headers: { "Content-Type": "application/x-www-form-urlencoded" },
body: new URLSearchParams({ id })
});
const data = await res.json();
if (!data.success) {
alert(data.message || "Couldn't like this post.");
return;
}
loadFeed();
}

async function deletePost(id) {
if (!confirm("Are you sure you want to delete this post?")) return;
const res = await fetch("api/items_delete.php", {
method: "POST",
headers: { "Content-Type": "application/x-www-form-urlencoded" },
body: new URLSearchParams({ id })
});
const data = await res.json();
if (!data.success) {
alert(data.message || "Couldn't delete this post.");
return;
}
alert("Post deleted successfully.");
loadFeed();
}

async function sharePost(post) {
const shareUrl = window.location.origin + window.location.pathname + "#post-" + post.id;
const shareText = (post.itemType || "Item") + " — " + (post.description || "").slice(0, 100);

if (navigator.share) {
try {
await navigator.share({ title: "CampusFind", text: shareText, url: shareUrl });
} catch (err) {
// user cancelled the native share sheet — not an error
}
return;
}

try {
await navigator.clipboard.writeText(shareUrl);
alert("Link copied to clipboard!");
} catch (err) {
prompt("Copy this link to share:", shareUrl);
}
}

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

function closeCommentModalOverlay(event) {
if (event.target.id === "commentModal") closeCommentModal();
}

function renderComments(comments) {
const list = document.getElementById("commentList");
if (comments.length === 0) {
list.innerHTML = '<p style="color:var(--color-muted-text);">No comments yet. Be the first!</p>';
return;
}
list.innerHTML = comments.map(function (c) {
return `
<div class="comment-item">
<img src="${c.profileImage || 'default-profile.png'}" alt="">
<div class="comment-bubble">
<b>${c.username}</b>
${c.body}
</div>
</div>
`;
}).join("");
list.scrollTop = list.scrollHeight;
}

async function loadComments(itemId) {
const list = document.getElementById("commentList");
list.innerHTML = '<p style="color:var(--color-muted-text);">Loading comments...</p>';
try {
const res = await fetch("api/items_comment_list.php?item_id=" + encodeURIComponent(itemId));
const data = await res.json();
if (!data.success) {
list.innerHTML = '<p style="color:var(--color-muted-text);">Couldn\'t load comments.</p>';
return;
}
renderComments(data.comments);
} catch (e) {
list.innerHTML = '<p style="color:var(--color-muted-text);">Couldn\'t load comments.</p>';
}
}

function updateCommentCountOnCard(itemId, count) {
const btn = document.querySelector('.postFooter button[data-comment-item="' + itemId + '"]');
if (btn) btn.textContent = "💬 Comment (" + count + ")";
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
const res = await fetch("api/items_comment_add.php", {
method: "POST",
headers: { "Content-Type": "application/x-www-form-urlencoded" },
body: new URLSearchParams({ item_id: activeCommentItemId, body })
});

// Read as text first — if the server printed a PHP warning/fatal before the
// JSON, res.json() would throw silently and nothing would appear to happen.
const rawText = await res.text();

let data;
try {
data = JSON.parse(rawText);
} catch (parseErr) {
console.error("Comment post: server did not return valid JSON. Raw response:\n", rawText);
alert("Server error while posting comment. Check the browser console (F12) for the raw response, or ask the developer to check the PHP error log.");
return;
}

if (!res.ok || !data.success) {
console.error("Comment post failed:", data);
alert(data.message || `Couldn't post comment. (HTTP ${res.status})`);
return;
}

input.value = "";
loadComments(activeCommentItemId);
updateCommentCountOnCard(activeCommentItemId, data.commentsCount);

} catch (networkErr) {
console.error("Comment post: network/fetch error:", networkErr);
alert("Couldn't reach the server. Check your connection and try again.");
} finally {
submitBtn.disabled = false;
}
});

function renderPosts(posts) {
const feedContainer = document.getElementById("feedContainer");
if (posts.length === 0) {
feedContainer.innerHTML = `<h3 style="text-align:center;color:white;">No posts yet.</h3>`;
return;
}
feedContainer.innerHTML = posts.map(function (post) {
const commentLabel = "💬 Comment" + (typeof post.commentsCount === "number" ? " (" + post.commentsCount + ")" : "");
return `
<div class="postCard" id="post-${post.id}">
<div class="postHeader">
<div class="clickable-user" onclick="goToInbox(${post.ownerId})">
<img class="profilePic" src="${post.profileImage || 'default-profile.png'}">
<div>
<h3>${post.username}</h3>
<small>${post.createdAt}</small>
</div>
</div>
</div>
${post.image ? `<img class="postImage" src="${post.image}" onclick="openImageModal('${post.image}')">` : ""}
<div class="postBody">
<h4>${post.itemType}</h4>
<p>${post.description}</p>
<p><b>Location:</b> ${post.location}</p>
<p><b>Date:</b> ${post.date}</p>
</div>
<div class="postFooter">
<button onclick="likePost(${post.id})" ${post.likedByMe ? 'disabled' : ''}>
👍 Like (${post.likes})
</button>
<button data-comment-item="${post.id}" onclick="openCommentModal(${post.id})">${commentLabel}</button>
<button onclick='sharePost(${JSON.stringify(post)})'>📤 Share</button>
${Number(post.ownerId) === CURRENT_USER_ID ? `<button onclick="deletePost(${post.id})">🗑 Delete</button>` : ""}
</div>
</div>
`;
}).join("");
}

async function loadFeed(keyword) {
const feedContainer = document.getElementById("feedContainer");
feedContainer.innerHTML = `<p style="color:white;">Loading...</p>`;
const url = "api/items_list.php" + (keyword ? "?q=" + encodeURIComponent(keyword) : "");
try {
const res = await fetch(url);
const data = await res.json();
if (!data.success) {
feedContainer.innerHTML = `<p style="color:white;">Couldn't load posts.</p>`;
return;
}
renderPosts(data.items);
} catch (e) {
feedContainer.innerHTML = `<p style="color:white;">Couldn't load posts.</p>`;
}
}

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll("nav a").forEach(function (link) {
    const currentPage = window.location.pathname.split("/").pop();
    const linkPage = link.getAttribute("href").split("/").pop();
    if (linkPage === currentPage) {
        link.classList.add("active");
    }
});
console.log("Welcome to CampusFind!");
updateNavBadge();
loadFeed();

const logoutBtn = document.querySelector("#logout button");
logoutBtn.addEventListener("click", function () {
if (confirm("Are you sure you want to logout?")) {
window.location.href = "api/logout.php";
}
});

const navLinks = document.querySelectorAll("nav a");
navLinks.forEach(function (link) {
link.addEventListener("mouseenter", function () { link.style.transform = "translateX(5px)"; });
link.addEventListener("mouseleave", function () { link.style.transform = "translateX(0)"; });
});

const search = document.getElementById("search");
search.addEventListener("keydown", function (event) {
if (event.key === "Enter") {
event.preventDefault();
const keyword = search.value.trim();
if (keyword === "") { loadFeed(); return; }
loadFeed(keyword);
}
});
search.addEventListener("focus", function () { search.style.boxShadow = "0 0 8px white"; });
search.addEventListener("blur", function () { search.style.boxShadow = "none"; });

const filterBtn = document.getElementById("filter");
filterBtn.addEventListener("click", function () {
document.querySelectorAll("#right select").forEach(function (s) { s.selectedIndex = 0; });
alert("Filters have been cleared.");
});

document.querySelectorAll("#loc li").forEach(function (loc) {
loc.style.cursor = "pointer";
loc.addEventListener("click", function () {
search.value = loc.textContent;
loadFeed(loc.textContent);
});
});
});
</script>
</body>
</html>
