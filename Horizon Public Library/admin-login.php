<?php
session_start();
$error = '';
// Classroom demo credentials. Change these before any public deployment.
$adminIdExpected = 'admin';
$adminPasswordExpected = 'hpl2026';
if (!empty($_SESSION['is_admin'])) {
    header('Location: admin.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adminId = trim($_POST['admin_id'] ?? '');
    $adminPassword = $_POST['admin_password'] ?? '';
    if (hash_equals($adminIdExpected, $adminId) && hash_equals($adminPasswordExpected, $adminPassword)) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;

        // Send a notification after a successful administrator sign-in.
        // To choose a separate recipient, set 'admin_email' in config/mail.php.
        // By default, this uses the configured SMTP username (or from_email as a fallback).
        require_once __DIR__ . '/includes/mailer.php';
        $mailConfig = hplMailConfig();
        $adminEmail = trim((string)($mailConfig['admin_email'] ?? ''));
        if ($adminEmail === '') {
            $adminEmail = trim((string)($mailConfig['username'] ?? ''));
        }
        if ($adminEmail === '') {
            $adminEmail = trim((string)($mailConfig['from_email'] ?? ''));
        }
        $adminName = trim((string)($mailConfig['admin_name'] ?? 'Library Administrator'));
        if ($adminName === '') {
            $adminName = 'Library Administrator';
        }
        if ($adminEmail !== '') {
            $loginTime = date('d M Y, h:i A');
            $subject = 'Horizon Public Library — Admin Login Alert';
            $safeName = htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8');
            $safeEmail = htmlspecialchars($adminEmail, ENT_QUOTES, 'UTF-8');
            $safeTime = htmlspecialchars($loginTime, ENT_QUOTES, 'UTF-8');
            $htmlBody = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:24px;color:#243247;line-height:1.6">'
                . '<h2 style="color:#244f77">Administrator sign-in successful</h2>'
                . '<p>Hello ' . $safeName . ',</p>'
                . '<p>Your Horizon Public Library administrator account has successfully signed in.</p>'
                . '<div style="background:#f2f6fa;border-radius:8px;padding:14px 18px">'
                . '<p style="margin:4px 0"><strong>Notification recipient:</strong> ' . $safeEmail . '</p>'
                . '<p style="margin:4px 0"><strong>Sign-in time:</strong> ' . $safeTime . '</p>'
                . '</div>'
                . '<p>If you did not initiate this sign-in, review your administrator credentials and secure the account.</p>'
                . '<p style="margin-top:24px">Regards,<br><strong>Horizon Public Library</strong></p>'
                . '</div>';
            $plainBody = "Administrator sign-in successful\n\n"
                . "Your Horizon Public Library administrator account has successfully signed in.\n"
                . "Notification recipient: {$adminEmail}\n"
                . "Sign-in time: {$loginTime}\n\n"
                . "If you did not initiate this sign-in, review your administrator credentials and secure the account.\n\n"
                . "Horizon Public Library";
            $mailError = null;
            hplSendEmail($adminEmail, $adminName, $subject, $htmlBody, $plainBody, $mailError);
        } else {
            error_log('HPL admin login notification skipped: no admin_email, username, or from_email is configured.');
        }

        header('Location: admin.php');
        exit;
    }
    $error = 'Invalid Admin ID or Password.';
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Admin Login | HPL</title><link rel="stylesheet" href="css/style.css"></head>
<body><div class="auth-container"><div class="auth-box">
<h1>🔐 HPL Admin Login</h1><p>Library Administration Access</p>
<?php if ($error !== ''): ?><div class="form-error"><?= h($error) ?></div><?php endif; ?>
<form method="post" action="admin-login.php" novalidate>
<label class="sr-only" for="adminID">Admin ID</label><input type="text" id="adminID" name="admin_id" placeholder="Admin ID" autocomplete="username" required>
<label class="sr-only" for="adminPassword">Password</label><input type="password" id="adminPassword" name="admin_password" placeholder="Password" autocomplete="current-password" required>
<button type="submit">Login</button></form>
<p class="auth-links"><a href="index.php">Back to Home</a></p>
</div></div></body></html>
