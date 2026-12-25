<?php
// includes/mailer.php — sends mail through Gmail SMTP using PHPMailer.

require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

/** True when username + App Password have really been filled in. */
function mailIsConfigured(): bool {
    return MAIL_USERNAME !== ''
        && MAIL_PASSWORD !== ''
        && strpos(MAIL_PASSWORD, 'PASTE_') !== 0
        && MAIL_APP_URL !== ''
        && strpos(MAIL_APP_URL, 'YOUR-') === false;
}

/**
 * Send one email. Returns [bool $ok, string $error].
 */
function sendMail(string $toEmail, string $toName, string $subject, string $html, string $text): array {
    if (!mailIsConfigured()) {
        return [false, 'SMTP is not configured (check MAIL_PASSWORD and MAIL_APP_URL in config/mail.php).'];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = str_replace(' ', '', MAIL_PASSWORD);
        $mail->SMTPSecure = MAIL_SECURE === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;

        $mail->send();
        return [true, ''];
    } catch (MailException $e) {
        return [false, $mail->ErrorInfo ?: $e->getMessage()];
    } catch (Throwable $e) {
        return [false, $e->getMessage()];
    }
}

/** Builds + sends the "reset your password" email. */
function sendPasswordResetEmail(string $toEmail, string $toName, string $link): array {
    $safeName = htmlspecialchars($toName !== '' ? $toName : 'there', ENT_QUOTES, 'UTF-8');
    $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $mins     = (int)RESET_TOKEN_MINUTES;

    $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:480px;margin:0 auto;padding:24px;color:#0f1629">'
          . '<h2 style="margin:0 0 12px">Reset your CampusFind password</h2>'
          . '<p>Hi ' . $safeName . ',</p>'
          . '<p>We received a request to reset your password. Click the button below to choose a new one. '
          . 'This link works for ' . $mins . ' minutes and can be used only once.</p>'
          . '<p style="margin:24px 0"><a href="' . $safeLink . '" style="background:#4f7dfa;color:#fff;'
          . 'padding:12px 22px;border-radius:10px;text-decoration:none;font-weight:bold;display:inline-block">Reset Password</a></p>'
          . '<p style="font-size:13px;color:#52597a">Button not working? Copy this link into your browser:<br>'
          . '<span style="word-break:break-all">' . $safeLink . '</span></p>'
          . '<p style="font-size:13px;color:#52597a">If you did not ask for this, you can ignore this email — your password will not change.</p>'
          . '</div>';

    $text = "Hi " . ($toName !== '' ? $toName : 'there') . ",\n\n"
          . "Reset your CampusFind password using this link (valid for $mins minutes, one use):\n$link\n\n"
          . "If you did not ask for this, ignore this email.";

    return sendMail($toEmail, $toName, 'Reset your CampusFind password', $html, $text);
}
