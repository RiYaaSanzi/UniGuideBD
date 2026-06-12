<?php
/*
 * save_action.php — Fixed
 * ?uni=ID    → save (INSERT IGNORE)
 * ?remove=ID → remove by university_id (not save_id, to match how saved.php passes ?remove=$s['id'])
 */
if (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

if (!isLoggedIn()) redirect('login.php');
$uid = (int)$_SESSION['uid'];

/* ── SAVE ── */
if (isset($_GET['uni'])) {
    $xid = (int)$_GET['uni'];
    if ($xid > 0)
        mysqli_query($conn,"INSERT IGNORE INTO saved_universities(user_id,university_id) VALUES($uid,$xid)");
    $ref = $_SERVER['HTTP_REFERER'] ?? 'universities.php';
    $sep = (strpos($ref,'?')===false)?'?':'&';
    redirect($ref.$sep.'saved=1');
}

/* ── REMOVE ── */
if (isset($_GET['remove'])) {
    $xid = (int)$_GET['remove'];
    if ($xid > 0)
        /* saved.php passes university_id (?remove=$s['id'] where $s is from universities join) */
        mysqli_query($conn,"DELETE FROM saved_universities WHERE user_id=$uid AND university_id=$xid");
    redirect('saved.php?removed=1');
}

redirect('universities.php');
?>