<?php
// Local-only SMTP test utility. Delete this file after successful testing.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This test page is available only on the local computer.');
}
require_once __DIR__ . '/includes/mailer.php';
$config = hplMailConfig();
$error = null;
$sent = false;
$toEmail = (string)($config['username'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Set a valid Gmail address in config/mail.php first.';
    } else {
        $sent = hplSendEmail(
            $toEmail,
            'HPL Email Configuration Test',
            'Horizon Public Library — SMTP Test',
            '<h2>Horizon Public Library</h2><p>Your SMTP email configuration is working.</p><p>This is a test message sent from your local PHP project.</p>',
            "Horizon Public Library\n\nYour SMTP email configuration is working.\nThis is a test message from your local PHP project.",
            $error
        );
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>HPL SMTP Test</title><link rel="stylesheet" href="css/style.css"></head>
<body><div class="auth-container"><div class="auth-box"><h1>Email Configuration Test</h1><p>This local-only page sends one test email to the Gmail address configured in <code>config/mail.php</code>.</p>
<?php if ($sent): ?><div class="form-success">Test email sent. Check your inbox and spam folder at <?= h($toEmail) ?>.</div><?php elseif ($error !== null): ?><div class="form-error">Email test failed: <?= h($error) ?></div><?php endif; ?>
<form method="post"><button type="submit">Send Test Email</button></form><p class="auth-links"><a href="forgot-password.php">Test Forgot Password next</a></p><p><strong>Security:</strong> Delete <code>test-email.php</code> after testing.</p></div></div></body></html>
