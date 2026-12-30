<?php
// admin.php — CampusFind admin panel (posts, users, feedback). Admin accounts only.
require_once __DIR__ . '/includes/auth.php';
requireAdmin(false);
$me = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - CampusFind</title>

    <script>
        (function () {
            var t = localStorage.getItem('theme') ||
                (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="theme.css">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", Roboto, Arial, sans-serif; }
        body { background: var(--color-bg); color: var(--color-text); min-height: 100vh; }

        .topbar {
            background: var(--color-sidebar-bg); color: #fff; padding: 16px 24px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        }
        .topbar h1 { font-size: 20px; }
        .topbar small { color: var(--color-muted-text); display: block; font-weight: normal; font-size: 13px; margin-top: 2px; }
        .topbar a { color: #fff; text-decoration: none; border: 1px solid rgba(255,255,255,.4); padding: 8px 14px; border-radius: 8px; font-size: 14px; }
        .topbar a:hover { background: rgba(255,255,255,.12); }
        .topbar-links { display: flex; gap: 8px; flex-wrap: wrap; }
        .topbar .nav-badge { margin-left: 6px; background: #ef4463; color: #fff; font-size: 11px; font-weight: 700; padding: 1px 7px; border-radius: 999px; }

        .wrap { max-width: 1150px; margin: 0 auto; padding: 22px 16px 60px; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 22px; }
        .stat { background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; padding: 14px 16px; box-shadow: 0 2px 8px var(--shadow-color); }
        .stat b { display: block; font-size: 26px; color: var(--color-primary); }
        .stat span { font-size: 13px; color: var(--color-text-muted); }
        .stat.alert b { color: var(--color-danger); }

        .tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
        .tab {
            background: var(--color-surface); color: var(--color-text); border: 1px solid var(--color-border);
            padding: 10px 18px; border-radius: 10px; cursor: pointer; font-size: 15px; font-weight: 600;
        }
        .tab.active { background: var(--color-primary); color: #fff; border-color: var(--color-primary); }
        .badge { background: var(--color-danger); color: #fff; border-radius: 10px; font-size: 12px; padding: 1px 7px; margin-left: 6px; }

        .toolbar { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 14px; }
        .toolbar input, .toolbar select {
            padding: 10px 12px; border-radius: 8px; border: 1px solid var(--color-border);
            background: var(--color-surface); color: var(--color-text); font-size: 14px;
        }
        .toolbar input { flex: 1; min-width: 200px; }

        .card { background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 12px; padding: 16px; margin-bottom: 12px; box-shadow: 0 2px 8px var(--shadow-color); }
        .post { display: flex; gap: 14px; }
        .post img { width: 110px; height: 110px; object-fit: cover; border-radius: 8px; flex-shrink: 0; background: var(--color-placeholder-bg); }
        .post .body { flex: 1; min-width: 0; }
        .meta { font-size: 13px; color: var(--color-text-muted); margin: 4px 0 8px; }
        .desc { white-space: pre-wrap; word-wrap: break-word; margin-bottom: 10px; }

        .tag { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 12px; font-weight: 700; margin-right: 6px; }
        .tag.lost { background: #fde2e2; color: #b42318; }
        .tag.found { background: #dcfce7; color: #166534; }
        .tag.pending { background: #fef3c7; color: #92400e; }
        .tag.approved { background: #dcfce7; color: #166534; }
        .tag.removed { background: #e5e7eb; color: #374151; }
        .tag.banned { background: #fde2e2; color: #b42318; }
        .tag.admin { background: var(--color-primary-tint); color: var(--color-primary); }

        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { border: none; border-radius: 8px; padding: 8px 14px; font-size: 14px; font-weight: 600; cursor: pointer; color: #fff; }
        .btn.ok { background: #16a34a; } .btn.ok:hover { background: #15803d; }
        .btn.warn { background: #d97706; } .btn.warn:hover { background: #b45309; }
        .btn.danger { background: var(--color-danger); } .btn.danger:hover { background: var(--color-danger-hover); }
        .btn.plain { background: var(--color-primary); } .btn.plain:hover { background: var(--color-primary-hover); }
        .btn:disabled { opacity: .5; cursor: wait; }

        table { width: 100%; border-collapse: collapse; background: var(--color-surface); border-radius: 12px; overflow: hidden; }
        th, td { text-align: left; padding: 11px 12px; border-bottom: 1px solid var(--color-border); font-size: 14px; vertical-align: middle; }
        th { background: var(--color-primary-tint); color: var(--color-primary); }
        .table-scroll { overflow-x: auto; border-radius: 12px; border: 1px solid var(--color-border); }

        .fb.unread { border-left: 4px solid var(--color-primary); }
        .empty { text-align: center; color: var(--color-text-muted); padding: 40px 10px; }

        #toast {
            position: fixed; bottom: 22px; left: 50%; transform: translateX(-50%);
            background: #111827; color: #fff; padding: 11px 20px; border-radius: 10px; font-size: 14px;
            opacity: 0; pointer-events: none; transition: opacity .25s; z-index: 50;
        }
        #toast.show { opacity: 1; }

        @media (max-width: 640px) { .post { flex-direction: column; } .post img { width: 100%; height: 190px; } }
    </style>
</head>
<body>

<div class="topbar">
    <h1>CampusFind Admin Panel <small>Signed in as <?php echo h($me['full_name']); ?></small></h1>
    <div class="topbar-links">
        <a href="Messages.php">Messages<span class="nav-badge" data-badge="messages"></span></a>
        <a href="Notifications.php">Notifications<span class="nav-badge" data-badge="notifications"></span></a>
        <a href="Home_Feed.php">&larr; Back to Home Feed</a>
    </div>
</div>

<div class="wrap">
    <div class="stats" id="stats"></div>

    <div class="tabs">
        <button class="tab active" data-tab="posts">Posts <span class="badge" id="badgePending" style="display:none"></span></button>
        <button class="tab" data-tab="users">Users</button>
        <button class="tab" data-tab="feedback">Feedback <span class="badge" id="badgeFeedback" style="display:none"></span></button>
    </div>

    <div id="toolbar" class="toolbar"></div>
    <div id="content"><div class="empty">Loading...</div></div>
</div>

<div id="toast"></div>

<script src="js/csrf.js"></script>
<script>
let currentTab = 'posts';
let postStatus = 'pending';
let searchText = '';
let myId = 0;

function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}
function toast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg; t.classList.add('show');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 2600);
}
function fmtDate(s) { return s ? String(s).slice(0, 16).replace('T', ' ') : ''; }

async function api(params) {
    const res = await fetch('api/admin_list.php?' + new URLSearchParams(params), { credentials: 'same-origin' });
    if (res.status === 401 || res.status === 403) { location.href = 'Login.php'; return null; }
    return res.json();
}

async function act(action, id, confirmMsg) {
    if (confirmMsg && !confirm(confirmMsg)) return;
    try {
        const res = await csrfPost('api/admin_action.php', { action: action, id: id });
        const data = await res.json();
        toast(data.message || (data.success ? 'Done.' : 'Failed.'));
        if (data.success) { loadStats(); loadTab(); }
    } catch (e) {
        toast('Something went wrong. Please try again.');
    }
}

async function loadStats() {
    const d = await api({ section: 'stats' });
    if (!d || !d.success) return;
    const s = d.stats;
    document.getElementById('stats').innerHTML =
        '<div class="stat ' + (s.pending_posts ? 'alert' : '') + '"><b>' + s.pending_posts + '</b><span>Posts waiting approval</span></div>' +
        '<div class="stat"><b>' + s.approved_posts + '</b><span>Live posts</span></div>' +
        '<div class="stat"><b>' + s.removed_posts + '</b><span>Removed posts</span></div>' +
        '<div class="stat"><b>' + s.total_users + '</b><span>Users</span></div>' +
        '<div class="stat"><b>' + s.banned_users + '</b><span>Banned users</span></div>' +
        '<div class="stat ' + (s.unread_feedback ? 'alert' : '') + '"><b>' + s.unread_feedback + '</b><span>Unread feedback</span></div>';
    const bp = document.getElementById('badgePending'), bf = document.getElementById('badgeFeedback');
    bp.style.display = s.pending_posts ? 'inline' : 'none'; bp.textContent = s.pending_posts;
    bf.style.display = s.unread_feedback ? 'inline' : 'none'; bf.textContent = s.unread_feedback;
}

function renderToolbar() {
    const tb = document.getElementById('toolbar');
    let html = '';
    if (currentTab === 'posts') {
        html += '<select id="statusSel">' +
            ['pending', 'approved', 'removed', 'all'].map(function (v) {
                return '<option value="' + v + '"' + (v === postStatus ? ' selected' : '') + '>' + (v === 'pending' ? 'Waiting approval' : v.charAt(0).toUpperCase() + v.slice(1)) + '</option>';
            }).join('') + '</select>';
    }
    if (currentTab !== 'feedback') {
        html += '<input id="searchBox" type="search" placeholder="Search..." value="' + esc(searchText) + '">';
    }
    tb.innerHTML = html;
    const sel = document.getElementById('statusSel');
    if (sel) sel.onchange = function () { postStatus = sel.value; loadTab(); };
    const box = document.getElementById('searchBox');
    if (box) {
        let timer;
        box.oninput = function () { clearTimeout(timer); timer = setTimeout(function () { searchText = box.value.trim(); loadTab(); }, 350); };
    }
}

async function loadTab() {
    const c = document.getElementById('content');
    if (currentTab === 'posts') {
        const d = await api({ section: 'posts', status: postStatus, q: searchText });
        if (!d || !d.success) { c.innerHTML = '<div class="empty">Could not load posts.</div>'; return; }
        if (!d.posts.length) { c.innerHTML = '<div class="empty">No posts here.</div>'; return; }
        c.innerHTML = d.posts.map(function (p) {
            let buttons = '';
            if (p.status === 'pending') {
                buttons = '<button class="btn ok" onclick="act(\'item_approve\',' + p.id + ')">Approve</button>' +
                          '<button class="btn warn" onclick="act(\'item_remove\',' + p.id + ',\'Reject this post?\')">Reject</button>';
            } else if (p.status === 'approved') {
                buttons = '<button class="btn warn" onclick="act(\'item_remove\',' + p.id + ',\'Remove this post from the feed?\')">Remove</button>';
            } else {
                buttons = '<button class="btn ok" onclick="act(\'item_restore\',' + p.id + ')">Restore</button>';
            }
            buttons += '<button class="btn danger" onclick="act(\'item_delete\',' + p.id + ',\'Permanently delete this post? This cannot be undone.\')">Delete forever</button>';
            const img = p.image_path ? '<img src="' + esc(p.image_path) + '" alt="Post image">' : '';
            return '<div class="card post">' + img + '<div class="body">' +
                '<div><span class="tag ' + esc(String(p.post_type).toLowerCase()) + '">' + esc(p.post_type) + '</span>' +
                '<span class="tag ' + esc(p.status) + '">' + esc(p.status) + '</span><b>' + esc(p.item_type) + '</b></div>' +
                '<div class="meta">by ' + esc(p.full_name) + ' (' + esc(p.email) + ') &middot; ' + esc(p.location) + ' &middot; item date ' + esc(p.item_date) + ' &middot; posted ' + esc(fmtDate(p.created_at)) + '</div>' +
                '<div class="desc">' + esc(p.description) + '</div>' +
                '<div class="actions">' + buttons + '</div></div></div>';
        }).join('');
    } else if (currentTab === 'users') {
        const d = await api({ section: 'users', q: searchText });
        if (!d || !d.success) { c.innerHTML = '<div class="empty">Could not load users.</div>'; return; }
        myId = d.me;
        if (!d.users.length) { c.innerHTML = '<div class="empty">No users found.</div>'; return; }
        c.innerHTML = '<div class="table-scroll"><table><thead><tr><th>Name</th><th>Email</th><th>Student ID</th><th>Dept.</th><th>Posts</th><th>Joined</th><th>Status</th><th></th></tr></thead><tbody>' +
            d.users.map(function (u) {
                let status = u.role === 'admin' ? '<span class="tag admin">admin</span>' : '';
                if (u.is_banned) status += '<span class="tag banned">banned</span>';
                let btn = '';
                if (u.role !== 'admin' && u.id !== myId) {
                    btn = u.is_banned
                        ? '<button class="btn ok" onclick="act(\'user_unban\',' + u.id + ')">Unban</button>'
                        : '<button class="btn danger" onclick="act(\'user_ban\',' + u.id + ',\'Ban this user? They will be logged out and unable to sign in.\')">Ban</button>';
                }
                return '<tr><td>' + esc(u.full_name) + '</td><td>' + esc(u.email) + '</td><td>' + esc(u.student_id || '-') + '</td><td>' + esc(u.department || '-') +
                    '</td><td>' + u.post_count + '</td><td>' + esc(fmtDate(u.created_at)) + '</td><td>' + (status || 'active') + '</td><td>' + btn + '</td></tr>';
            }).join('') + '</tbody></table></div>';
    } else {
        const d = await api({ section: 'feedback' });
        if (!d || !d.success) { c.innerHTML = '<div class="empty">Could not load feedback.</div>'; return; }
        if (!d.feedback.length) { c.innerHTML = '<div class="empty">No feedback yet.</div>'; return; }
        c.innerHTML = d.feedback.map(function (f) {
            return '<div class="card fb ' + (f.is_read ? '' : 'unread') + '">' +
                '<div><b>' + esc(f.name) + '</b> &lt;' + esc(f.email) + '&gt;' + (f.is_read ? '' : ' <span class="tag pending">new</span>') + '</div>' +
                '<div class="meta">' + esc(fmtDate(f.created_at)) + '</div>' +
                '<div class="desc">' + esc(f.message) + '</div>' +
                '<div class="actions">' +
                (f.is_read
                    ? '<button class="btn plain" onclick="act(\'feedback_unread\',' + f.id + ')">Mark unread</button>'
                    : '<button class="btn ok" onclick="act(\'feedback_read\',' + f.id + ')">Mark read</button>') +
                '<button class="btn danger" onclick="act(\'feedback_delete\',' + f.id + ',\'Delete this feedback?\')">Delete</button>' +
                '</div></div>';
        }).join('');
    }
}

document.querySelectorAll('.tab').forEach(function (b) {
    b.onclick = function () {
        document.querySelectorAll('.tab').forEach(function (x) { x.classList.remove('active'); });
        b.classList.add('active');
        currentTab = b.dataset.tab; searchText = '';
        renderToolbar(); loadTab();
    };
});

renderToolbar(); loadStats(); loadTab();
</script>
<script src="theme.js"></script>
<script src="navbadges.js"></script>
</body>
</html>
