<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$success = '';
$email = '';
$mailDebugMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Always return a generic success message when the SMTP attempt succeeds (or
        // the address is not registered), so this page does not reveal account status.
        $stmt = mysqli_prepare($conn, 'SELECT id, name, email FROM members WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $member = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($member) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $update = mysqli_prepare($conn, 'UPDATE members SET reset_token_hash = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?');
            mysqli_stmt_bind_param($update, 'si', $tokenHash, $member['id']);
            $tokenSaved = mysqli_stmt_execute($update);
            mysqli_stmt_close($update);

            if ($tokenSaved) {
                $config = hplMailConfig();
                $baseUrl = rtrim((string)($config['base_url'] ?? ''), '/');
                $resetLink = $baseUrl . '/reset-password.php?email=' . rawurlencode($email) . '&token=' . rawurlencode($token);
                $safeName = htmlspecialchars((string)$member['name'], ENT_QUOTES, 'UTF-8');
                $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

                $htmlBody = '<!doctype html><html><body style="font-family:Arial,sans-serif;color:#263238;line-height:1.6">'
                    . '<h2 style="color:#245b4a">Horizon Public Library</h2>'
                    . '<p>Hello ' . $safeName . ',</p>'
                    . '<p>We received a request to reset the password for your Horizon Public Library account.</p>'
                    . '<p><a href="' . $safeLink . '" style="display:inline-block;background:#245b4a;color:#fff;padding:12px 18px;text-decoration:none;border-radius:6px">Reset my password</a></p>'
                    . '<p>This link expires in 30 minutes and can be used once. If you did not request a password reset, you can ignore this email.</p>'
                    . '<p>Regards,<br>Horizon Public Library</p></body></html>';
                $plainBody = "Hello " . (string)$member['name'] . ",\n\n"
                    . "We received a request to reset your Horizon Public Library password.\n"
                    . "Open this link within 30 minutes: " . $resetLink . "\n\n"
                    . "If you did not request this, ignore this email.\n\nHorizon Public Library";

                $mailError = null;
                if (!hplSendEmail($email, (string)$member['name'], 'Reset your Horizon Public Library password', $htmlBody, $plainBody, $mailError)) {
                    // Don't leave an active token in the database if its email wasn't sent.
                    $clear = mysqli_prepare($conn, 'UPDATE members SET reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?');
                    mysqli_stmt_bind_param($clear, 'i', $member['id']);
                    mysqli_stmt_execute($clear);
                    mysqli_stmt_close($clear);

                    $config = hplMailConfig();
                    if (!empty($config['show_smtp_errors'])) {
                        $mailDebugMessage = (string)$mailError;
                    }
                }
            } else {
                $mailError = 'Could not save reset token to the database.';
                error_log('HPL password reset error: ' . $mailError);
                $config = hplMailConfig();
                if (!empty($config['show_smtp_errors'])) {
                    $mailDebugMessage = $mailError;
                }
            }
        }

        if ($mailDebugMessage !== '') {
            $error = 'The reset email could not be sent. Check the email configuration and try again. Details: ' . $mailDebugMessage;
        } else {
            $success = 'If this email belongs to a registered member, a password reset email has been sent. Check your inbox and spam folder.';
        }
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>Forgot Password?</h1>
            <p>Enter your registered email address and we will send you a secure reset link.</p>
            <?php if ($error !== ''): ?><div class="form-error"><?= h($error) ?></div><?php endif; ?>
            <?php if ($success !== ''): ?><div class="form-success"><?= h($success) ?></div><?php endif; ?>
            <form method="post" action="forgot-password.php" novalidate>
                <label class="sr-only" for="forgotEmail">Registered Email</label>
                <input type="email" id="forgotEmail" name="email" placeholder="Registered Email" value="<?= h($email) ?>" autocomplete="email" required maxlength="190">
                <button type="submit">Send Reset Link</button>
            </form>
            <p class="auth-links"><a href="login.php">Back to Login</a></p>
        </div>
    </div>
</body>
</html>
