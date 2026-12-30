
<?php
// config/mail.php — SMTP settings for password-reset emails.
// !! Contains a secret (App Password). NEVER upload this file to GitHub. !!

// --- Gmail SMTP ---
define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_SECURE',   'tls');

define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-gmail-app-password');   // <-- 1) 16 akkhor, space chara

define('MAIL_FROM_EMAIL', MAIL_USERNAME);
define('MAIL_FROM_NAME',  'CampusFind');

// Site-er public URL, shesh-e "/" nai
define('MAIL_APP_URL','https://your-site.example.com');   // <-- 2) jemon https://campusfind.rf.gd

// true = test-er shomoy error dekhabe, live-e false koro
define('MAIL_DEBUG', true);

// Reset link koto minute valid thakbe
define('RESET_TOKEN_MINUTES', 60);
