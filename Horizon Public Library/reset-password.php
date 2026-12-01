<?php
session_start();
require_once __DIR__ . '/includes/db.php';
$email = strtolower(trim($_POST['email'] ?? $_GET['email'] ?? ''));
$token = trim($_POST['token'] ?? $_GET['token'] ?? '');
$error = '';
$success = '';
$validToken = false;

if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $token !== '') {
    $tokenHash = hash('sha256', $token);
    $check = mysqli_prepare($conn, 'SELECT id FROM members WHERE email = ? AND reset_token_hash = ? AND reset_expires_at > NOW() LIMIT 1');
    mysqli_stmt_bind_param($check, 'ss', $email, $tokenHash);
    mysqli_stmt_execute($check);
    $result = mysqli_stmt_get_result($check);
    $validToken = mysqli_fetch_assoc($result) !== null;
    mysqli_stmt_close($check);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    if (!$validToken) {
        $error = 'This password reset link is invalid or has expired. Please request a new one.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $update = mysqli_prepare($conn, 'UPDATE members SET password_hash = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE email = ?');
        mysqli_stmt_bind_param($update, 'ss', $passwordHash, $email);
        if (mysqli_stmt_execute($update)) {
            mysqli_stmt_close($update);
            $_SESSION['flash'] = 'Password changed successfully. Please log in with your new password.';
            header('Location: login.php');
            exit;
        }
        mysqli_stmt_close($update);
        $error = 'Password could not be changed. Please try again.';
    }
}
function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>Reset Password</h1>
            <p>Choose a new password for your HPL account.</p>
            <?php if ($error !== ''): ?><div class="form-error"><?= h($error) ?></div><?php endif; ?>
            <?php if ($validToken): ?>
                <form method="post" action="reset-password.php" novalidate>
                    <input type="hidden" name="email" value="<?= h($email) ?>">
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <label class="sr-only" for="newPassword">New Password</label>
                    <input type="password" id="newPassword" name="password" placeholder="New Password (at least 8 characters)" autocomplete="new-password" required minlength="8">
                    <label class="sr-only" for="confirmPassword">Confirm New Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm New Password" autocomplete="new-password" required minlength="8">
                    <button type="submit">Update Password</button>
                </form>
            <?php elseif ($error === ''): ?>
                <div class="form-error">This password reset link is invalid or has expired. Please request a new one.</div>
            <?php endif; ?>
            <p class="auth-links"><a href="forgot-password.php">Request another reset link</a></p>
            <p class="auth-links"><a href="login.php">Back to Login</a></p>
        </div>
    </div>
</body>
</html>
