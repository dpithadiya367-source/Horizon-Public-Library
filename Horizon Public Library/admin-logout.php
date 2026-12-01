<?php
session_start();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta http-equiv="refresh" content="1;url=admin-login.php"><title>Admin Logout | HPL</title></head><body>
<p>Admin session ended. <a href="admin-login.php">Return to admin login</a>.</p>
<script>localStorage.removeItem('hplAdminLoggedIn'); window.location.replace('admin-login.php');</script>
</body></html>
