<?php
// logout.php
if (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
else {
    session_start();
    session_destroy();
    header("Location: login.php?logout=1");
    exit();
}

// Clear all session data
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();

header("Location: login.php?logout=1");
exit();
?>