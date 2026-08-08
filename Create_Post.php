<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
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
color: white;
margin-bottom: 15px;
}
form {
background: var(--color-card-bg);
color: var(--color-card-text);
padding: 40px;
border-radius: 12px;
box-shadow: 0 6px 15px var(--shadow-color);
}
label {
display: block;
margin: 12px 0 6px;
font-weight: bold;
color: var(--color-accent-text);
}
textarea,
input,
select {
width: 100%;
padding: 12px;
border: 1px solid var(--color-placeholder-border);
border-radius: 10px;
outline: none;
margin-bottom: 15px;
font-size: 15px;
background: var(--color-card-bg);
color: var(--color-card-text);
}
textarea {
height: 120px;
resize: vertical;
}
input:focus,
textarea:focus,
select:focus {
border-color: var(--color-app-bg);
box-shadow: 0 0 6px var(--color-primary);
}
#imagePreviewWrap {
display: none;
margin-bottom: 15px;
}
#imagePreview {
max-width: 100%;
max-height: 220px;
border-radius: 10px;
display: block;
}
#imageStatus {
font-size: 13px;
color: var(--color-muted-text, #888);
margin-top: -8px;
margin-bottom: 15px;
}
#buttons {
display: flex;
justify-content: space-between;
margin-top: 20px;
}
button {
width: 48%;
padding: 12px;
border: none;
border-radius: 8px;
cursor: pointer;
font-size: 16px;
font-weight: bold;
}
#post {
background: var(--color-app-bg);
color: white;
}
#post:hover {
background: var(--color-sidebar-item-bg);
}
#post:disabled {
opacity: .6;
cursor: not-allowed;
}
#Cancel {
background: var(--color-danger);
color: white;
}
#Cancel:hover {
background: var(--color-danger-hover);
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
<form id="postForm">
<label for="description">Description</label>
<textarea id="description" name="description" placeholder="What did you lose or find?" required></textarea>
<label for="image">Upload Image</label>
<input type="file" id="image" name="image" accept="image/*">
<div id="imageStatus">No image selected</div>
<div id="imagePreviewWrap">
<img id="imagePreview" alt="Selected image preview">
</div>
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
// Compresses/re-encodes the picked image into a JPEG data URL client-side —
// same pipeline used for profile photos. Sidesteps needing GD/HEIC support
// on the server entirely; the server just stores this string.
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
const form = document.getElementById("postForm");
const description = document.getElementById("description");
const imageInput = document.getElementById("image");
const imageStatus = document.getElementById("imageStatus");
const imagePreviewWrap = document.getElementById("imagePreviewWrap");
const imagePreview = document.getElementById("imagePreview");
const location = document.getElementById("location");
const date = document.getElementById("date");
const itemType = document.getElementById("itemType");
const cancelBtn = document.getElementById("Cancel");
const postBtn = document.getElementById("post");

let selectedImageDataUrl = null;

const today = new Date();
const todayStr = today.getFullYear() + "-" +
String(today.getMonth() + 1).padStart(2, "0") + "-" +
String(today.getDate()).padStart(2, "0");
date.max = todayStr;

const fields = document.querySelectorAll("textarea, input, select");
fields.forEach(function (field) {
field.addEventListener("focus", function () { field.style.boxShadow = "0 0 8px var(--color-primary)"; });
field.addEventListener("blur", function () { field.style.boxShadow = "none"; });
});

imageInput.addEventListener("change", function () {
if (this.files.length === 0) {
selectedImageDataUrl = null;
imageStatus.textContent = "No image selected";
imagePreviewWrap.style.display = "none";
return;
}

const file = this.files[0];
const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
imageStatus.textContent = "Compressing " + file.name + " (" + sizeMB + " MB)...";

compressImage(file, 800, 0.75).then(function (dataUrl) {
selectedImageDataUrl = dataUrl;
imagePreview.src = dataUrl;
imagePreviewWrap.style.display = "block";
imageStatus.textContent = "Ready: " + file.name + " (" + sizeMB + " MB original)";
}).catch(function () {
selectedImageDataUrl = null;
imagePreviewWrap.style.display = "none";
imageStatus.textContent = "Couldn't read that image. Please try a different photo (JPEG, PNG, or WEBP).";
});
});

cancelBtn.addEventListener("click", function () {
if (confirm("Are you sure you want to cancel?")) {
window.location.href = "Home_Feed.php";
}
});

form.addEventListener("submit", async function (e) {
e.preventDefault();

if (description.value.trim() === "") { alert("Please enter a description."); description.focus(); return; }
if (location.value.trim() === "") { alert("Please enter the location."); location.focus(); return; }
if (date.value === "") { alert("Please select a date."); date.focus(); return; }
if (date.value > todayStr) { alert("The date can't be in the future. Please select today or an earlier date."); date.focus(); return; }
if (itemType.value === "") { alert("Please select an item type."); itemType.focus(); return; }

postBtn.disabled = true;
postBtn.textContent = "Posting...";

const params = new URLSearchParams();
params.append("description", description.value.trim());
params.append("location", location.value.trim());
params.append("date", date.value);
params.append("itemType", itemType.value);
if (selectedImageDataUrl) params.append("image", selectedImageDataUrl);

let rawText = "";

try {
const res = await fetch("api/items_create.php", {
method: "POST",
headers: { "Content-Type": "application/x-www-form-urlencoded" },
body: params
});

// Read as text first so a non-JSON response (PHP warning/fatal before
// the JSON) shows up in console instead of failing silently.
rawText = await res.text();

let data;
try {
data = JSON.parse(rawText);
} catch (parseErr) {
console.error("Create post: server did not return valid JSON. Raw response:\n", rawText);
alert("Server error while posting. Check the browser console (F12) for details.");
return;
}

if (!res.ok || !data.success) {
alert(data.message || `Couldn't save your post. (HTTP ${res.status})`);
return;
}

alert("Post Created Successfully!");
form.reset();
window.location.href = "Home_Feed.php";
} catch (err) {
console.error("Failed to save post:", err);
alert("Something went wrong. Please try again.");
} finally {
postBtn.disabled = false;
postBtn.textContent = "Post";
}
});
});
</script>
</body>
</html>