<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['member_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id, member_id, name, email, password_hash FROM members WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $member = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($member && password_verify($password, $member['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['member_id'] = (int)$member['id'];
            $_SESSION['membership_code'] = $member['member_id'];
            $_SESSION['member_name'] = $member['name'];
            $_SESSION['member_email'] = $member['email'];

            // Send a login email only after the credentials have been verified.
            // If SMTP delivery fails, allow the member to log in and record the failure in the PHP error log.
            require_once __DIR__ . '/includes/mailer.php';
            $safeName = htmlspecialchars((string)$member['name'], ENT_QUOTES, 'UTF-8');
            $safeEmail = htmlspecialchars((string)$member['email'], ENT_QUOTES, 'UTF-8');
            $loginTime = date('d M Y, h:i A');
            $subject = 'Welcome back to Horizon Public Library!';
            $htmlBody = '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:24px;color:#243247;line-height:1.6">'
                . '<h2 style="color:#244f77">Welcome back, ' . $safeName . '!</h2>'
                . '<p>You have successfully signed in to your Horizon Public Library member account.</p>'
                . '<div style="background:#f2f6fa;border-radius:8px;padding:14px 18px">'
                . '<p style="margin:4px 0"><strong>Account:</strong> ' . $safeEmail . '</p>'
                . '<p style="margin:4px 0"><strong>Sign-in time:</strong> ' . htmlspecialchars($loginTime, ENT_QUOTES, 'UTF-8') . '</p>'
                . '</div>'
                . '<p>You can now continue browsing the catalogue and managing your library activity.</p>'
                . '<p>If you did not sign in, please reset your password and contact the library administrator.</p>'
                . '<p style="margin-top:24px">Regards,<br><strong>Horizon Public Library</strong></p>'
                . '</div>';
            $plainBody = "Welcome back, {$member['name']}!\n\n"
                . "You have successfully signed in to your Horizon Public Library member account.\n"
                . "Account: {$member['email']}\n"
                . "Sign-in time: {$loginTime}\n\n"
                . "If you did not sign in, please reset your password and contact the library administrator.\n\n"
                . "Horizon Public Library";
            $mailError = null;
            hplSendEmail((string)$member['email'], (string)$member['name'], $subject, $htmlBody, $plainBody, $mailError);

            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Login | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>📚 HPL Member Login</h1>
            <p>Access your library account</p>
            <?php if ($flash !== ''): ?><div class="form-success"><?= h($flash) ?></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="form-error"><?= h($error) ?></div><?php endif; ?>
            <form method="post" action="login.php" novalidate>
                <label class="sr-only" for="loginEmail">Email</label>
                <input type="email" id="loginEmail" name="email" placeholder="Enter Email" value="<?= h($email) ?>" autocomplete="email" required maxlength="190">
                <label class="sr-only" for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="password" placeholder="Enter Password" autocomplete="current-password" required>
                <button type="submit">Login</button>
            </form>
            <p class="auth-links"><a href="forgot-password.php">Forgot Password?</a></p>
            <p class="auth-links">New member? <a href="register.php">Create Account</a></p>
            <p class="auth-links"><a href="index.php">Back to Home</a></p>
        </div>
    </div>
</body>
</html>
