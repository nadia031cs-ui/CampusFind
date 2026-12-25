<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<script src="js/csrf.js"></script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Post</title>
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
* {
margin: 0;
padding: 0;
box-sizing: border-box;
font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* ---------- Same design tokens as Home Feed ---------- */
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
}

body {
background:
radial-gradient(1100px 550px at 88% -8%, rgba(139, 109, 248, .22), transparent 60%),
radial-gradient(900px 500px at -5% 15%, rgba(79, 125, 250, .16), transparent 55%),
var(--cf-bg-0);
display: flex;
justify-content: center;
align-items: center;
min-height: 100vh;
padding: 25px;
}
.container {
width: 700px;
max-width: 100%;
}
h2 {
font-family: 'Poppins', 'Inter', sans-serif;
color: var(--cf-text-hi);
margin-bottom: 15px;
font-size: 28px;
font-weight: 700;
letter-spacing: -.02em;
}
form {
background: var(--cf-bg-2);
color: var(--cf-text-hi);
padding: 40px;
border-radius: 22px;
border: 1px solid var(--cf-border);
box-shadow: 0 10px 30px var(--cf-shadow);
}
label {
display: block;
margin: 12px 0 6px;
font-weight: 600;
font-size: 13px;
letter-spacing: .03em;
text-transform: uppercase;
color: var(--cf-text-mid);
}
textarea,
input,
select {
width: 100%;
padding: 12px 14px;
border: 1px solid var(--cf-border);
border-radius: 10px;
outline: none;
margin-bottom: 15px;
font-size: 15px;
font-family: inherit;
background: var(--cf-input-bg);
color: var(--cf-text-hi);
transition: .2s;
}
textarea::placeholder,
input::placeholder {
color: var(--cf-text-low);
}
textarea {
height: 120px;
resize: vertical;
}
input:focus,
textarea:focus,
select:focus {
border-color: var(--cf-blue);
box-shadow: 0 0 0 4px rgba(79, 125, 250, .15);
background: var(--cf-bg-2);
}
#buttons {
display: flex;
justify-content: space-between;
margin-top: 20px;
gap: 12px;
}
button {
width: 48%;
padding: 12px;
border: none;
border-radius: 10px;
cursor: pointer;
font-size: 15.5px;
font-weight: 700;
font-family: inherit;
transition: filter .2s, transform .15s, opacity .2s;
}
#post {
background: var(--cf-grad);
color: white;
}
#post:hover {
filter: brightness(1.1);
transform: translateY(-1px);
}
#post:disabled {
opacity: .6;
cursor: not-allowed;
transform: none;
}
#Cancel {
background: rgba(239, 68, 99, .1);
border: 1px solid rgba(239, 68, 99, .35);
color: var(--cf-danger);
}
#Cancel:hover {
background: var(--cf-danger);
color: white;
}
@media(max-width:600px) {
form {
padding: 25px;
}
#buttons {
flex-direction: column;
gap: 12px;
}
button {
width: 100%;
}
}
</style>
</head>
<body>
<div class="container">
<h2>Create a Post</h2>
<form id="postForm" enctype="multipart/form-data">
<!-- NEW: Lost / Found selector -->
<label for="postType">Post Type</label>
<select id="postType" name="postType" required>
<option value="">Lost or Found?</option>
<option value="Lost">Lost</option>
<option value="Found">Found</option>
</select>
<label for="description">Description</label>
<textarea id="description" name="description" placeholder="Describe the item" required></textarea>
<label for="image">Upload Image</label>
<input type="file" id="image" name="image" accept="image/*">
<label for="location">Location</label>
<input type="text" id="location" name="location" placeholder="Enter Location" required>
<label for="date">Date</label>
<input type="date" id="date" name="date" required>
<label for="itemType">Item Type</label>
<select id="itemType" name="itemType" required>
<option value="">Select Item Type</option>
<option>Electronics</option>
<option>Documents</option>
<option>Accessories</option>
<option>Books and Study Materials</option>
<option>Personal Items</option>
<option>Others</option>
</select>
<div id="buttons">
<button id="post" type="submit">Post</button>
<button id="Cancel" type="button">Cancel</button>
</div>
</form>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {
const form = document.getElementById("postForm");
const postType = document.getElementById("postType");   // NEW
const description = document.getElementById("description");
const image = document.getElementById("image");
const location = document.getElementById("location");
const date = document.getElementById("date");
const itemType = document.getElementById("itemType");
const cancelBtn = document.getElementById("Cancel");
const postBtn = document.getElementById("post");

const today = new Date();
const todayStr = today.getFullYear() + "-" +
String(today.getMonth() + 1).padStart(2, "0") + "-" +
String(today.getDate()).padStart(2, "0");
date.max = todayStr;

const fields = document.querySelectorAll("textarea, input, select");
fields.forEach(function (field) {
field.addEventListener("focus", function () { field.style.boxShadow = "0 0 8px var(--cf-blue)"; });
field.addEventListener("blur", function () { field.style.boxShadow = "none"; });
});

image.addEventListener("change", function () {
if (this.files.length > 0) {
const file = this.files[0];
const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
alert("Selected Image: " + file.name + " (" + sizeMB + " MB — will be compressed on the server before posting)");
}
});

cancelBtn.addEventListener("click", function () {
if (confirm("Are you sure you want to cancel?")) {
window.location.href = "Home_Feed.php";
}
});

form.addEventListener("submit", async function (e) {
e.preventDefault();

// NEW: validate Lost/Found first
if (postType.value === "") { alert("Please select Lost or Found."); postType.focus(); return; }
if (description.value.trim() === "") { alert("Please enter a description."); description.focus(); return; }
if (location.value.trim() === "") { alert("Please enter the location."); location.focus(); return; }
if (date.value === "") { alert("Please select a date."); date.focus(); return; }
if (date.value > todayStr) { alert("The date can't be in the future. Please select today or an earlier date."); date.focus(); return; }
if (itemType.value === "") { alert("Please select an item type."); itemType.focus(); return; }

postBtn.disabled = true;
postBtn.textContent = "Posting...";

try {
const res = await fetch("api/items_create.php", {
method: "POST",
body: new FormData(form)   // sends postType, description, image, location, date, itemType (names match api/items_create.php)
});
const data = await res.json();

if (!data.success) {
alert(data.message || "Couldn't save your post.");
postBtn.disabled = false;
postBtn.textContent = "Post";
return;
}

alert("Post Created Successfully!");
form.reset();
window.location.href = "Home_Feed.php";
} catch (err) {
console.error("Failed to save post:", err);
alert("Something went wrong. Please try again.");
postBtn.disabled = false;
postBtn.textContent = "Post";
}
});
});
</script>
</body>
</html>
