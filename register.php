<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/mailer.php';

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Please fill in all fields.';
    } elseif (preg_match('/^.{2,100}$/us', $name) !== 1) {
        $error = 'Please enter a valid full name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $check = mysqli_prepare($conn, 'SELECT id FROM members WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        $exists = mysqli_stmt_num_rows($check) > 0;
        mysqli_stmt_close($check);

        if ($exists) {
            $error = 'An account with this email already exists. Please log in.';
        } else {
            // Generate a unique library membership ID.
            do {
                $memberId = 'HPL-' . random_int(10000, 99999);
                $checkId = mysqli_prepare($conn, 'SELECT id FROM members WHERE member_id = ? LIMIT 1');
                mysqli_stmt_bind_param($checkId, 's', $memberId);
                mysqli_stmt_execute($checkId);
                mysqli_stmt_store_result($checkId);
                $idExists = mysqli_stmt_num_rows($checkId) > 0;
                mysqli_stmt_close($checkId);
            } while ($idExists);

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, 'INSERT INTO members (member_id, name, email, password_hash) VALUES (?, ?, ?, ?)');
            mysqli_stmt_bind_param($insert, 'ssss', $memberId, $name, $email, $passwordHash);

            if (mysqli_stmt_execute($insert)) {
                mysqli_stmt_close($insert);

                // Send a welcome email after the account has been saved.
                // Registration remains successful even if SMTP is temporarily unavailable.
                $mailConfig = hplMailConfig();
                $baseUrl = rtrim((string)($mailConfig['base_url'] ?? ''), '/');
                $loginUrl = $baseUrl !== '' ? $baseUrl . '/login.php' : 'http://localhost/Horizon%20Public%20Library/login.php';
                $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
                $safeMemberId = htmlspecialchars($memberId, ENT_QUOTES, 'UTF-8');
                $safeLoginUrl = htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

                $htmlBody = '<!doctype html><html lang="en"><body style="margin:0;padding:24px;background:#f4f7f5;font-family:Arial,sans-serif;color:#26352f;line-height:1.6">'
                    . '<div style="max-width:600px;margin:0 auto;padding:28px;background:#ffffff;border-radius:12px">'
                    . '<h1 style="margin-top:0;color:#245b4a">Welcome to Horizon Public Library!</h1>'
                    . '<p>Hello ' . $safeName . ',</p>'
                    . '<p>Thank you for registering with Horizon Public Library. Your membership has been created successfully.</p>'
                    . '<p style="padding:14px;background:#f0f6f2;border-radius:8px"><strong>Your HPL Membership ID:</strong> ' . $safeMemberId . '</p>'
                    . '<p>You can now sign in and explore our library.</p>'
                    . '<p><a href="' . $safeLoginUrl . '" style="display:inline-block;padding:12px 18px;background:#245b4a;color:#ffffff;text-decoration:none;border-radius:6px">Log in to your account</a></p>'
                    . '<p>If you did not create this account, please contact the library administrator.</p>'
                    . '<p>Happy reading!<br><strong>Horizon Public Library</strong><br>Connecting People Through Knowledge</p>'
                    . '</div></body></html>';
                $plainBody = "Welcome to Horizon Public Library!\n\n"
                    . "Hello {$name},\n\n"
                    . "Thank you for registering. Your membership has been created successfully.\n"
                    . "Your HPL Membership ID: {$memberId}\n\n"
                    . "Log in here: {$loginUrl}\n\n"
                    . "Happy reading!\nHorizon Public Library\nConnecting People Through Knowledge";

                $mailError = null;
                $welcomeEmailSent = hplSendEmail(
                    $email,
                    $name,
                    'Welcome to Horizon Public Library',
                    $htmlBody,
                    $plainBody,
                    $mailError
                );

                if ($welcomeEmailSent) {
                    $_SESSION['flash'] = 'Registration successful! Your HPL Membership ID is ' . $memberId . '. A welcome email has been sent to ' . $email . '. You can now log in.';
                } else {
                    // Do not undo registration if the email service is temporarily unavailable.
                    $_SESSION['flash'] = 'Registration successful! Your HPL Membership ID is ' . $memberId . '. You can now log in, but we could not send the welcome email. Please check your email configuration.';
                }
                header('Location: login.php');
                exit;
            }
            mysqli_stmt_close($insert);
            mysqli_stmt_close($insert);
            $error = 'Registration could not be completed. Please try again.';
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
    <title>Register | HPL</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-box">
            <h1>📚 Join Horizon Public Library</h1>
            <p>Create your membership</p>
            <?php if ($error !== ''): ?><div class="form-error"><?= h($error) ?></div><?php endif; ?>
            <form method="post" action="register.php" novalidate>
                <label class="sr-only" for="regName">Full Name</label>
                <input type="text" id="regName" name="name" placeholder="Full Name" value="<?= h($name) ?>" autocomplete="name" required maxlength="100">
                <label class="sr-only" for="regEmail">Email Address</label>
                <input type="email" id="regEmail" name="email" placeholder="Email Address" value="<?= h($email) ?>" autocomplete="email" required maxlength="190">
                <label class="sr-only" for="regPassword">Create Password</label>
                <input type="password" id="regPassword" name="password" placeholder="Create Password (at least 8 characters)" autocomplete="new-password" required minlength="8">
                <label class="sr-only" for="confirmPassword">Confirm Password</label>
                <input type="password" id="confirmPassword" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password" required minlength="8">
                <button type="submit">Register</button>
            </form>
            <p class="auth-links">Already a member? <a href="login.php">Login</a></p>
            <p class="auth-links"><a href="index.php">Back to Home</a></p>
        </div>
    </div>
</body>
</html>
