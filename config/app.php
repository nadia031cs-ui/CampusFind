<?php
// config/app.php — site-wide switches

// true  = every new post from a normal user starts as 'pending' and shows in the feed only after an admin approves it
// false = posts go live immediately (admins can still remove them later)
// Admin accounts' own posts are always published immediately.
define('REQUIRE_POST_APPROVAL', true);
