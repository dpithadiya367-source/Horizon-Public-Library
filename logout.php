<?php
session_start();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta http-equiv="refresh" content="1;url=login.php"><title>Logging out | HPL</title></head>
<body><p>You have been logged out. <a href="login.php">Return to login</a>.</p>
<script>localStorage.removeItem('hplLoggedIn'); localStorage.removeItem('hplUser'); window.location.replace('login.php');</script>
</body></html>
