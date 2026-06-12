<?php
require_once 'config.php';
$uid = (int)($_GET['uni'] ?? 0);
$p = mysqli_query($conn, "SELECT id,name,degree_type,total_fee FROM programs WHERE university_id=$uid ORDER BY name");
$s = mysqli_query($conn, "SELECT id,session_name,app_deadline FROM admission_sessions WHERE university_id=$uid AND status!='closed'");
$out = ['progs' => [], 'sess' => []];
while ($r = mysqli_fetch_assoc($p)) $out['progs'][] = ['id' => $r['id'], 'name' => $r['name'], 'deg' => $r['degree_type'], 'fee' => number_format($r['total_fee'])];
while ($r = mysqli_fetch_assoc($s)) $out['sess'][] = ['id' => $r['id'], 'name' => $r['session_name'], 'dl' => $r['app_deadline'] ? date('d M Y', strtotime($r['app_deadline'])) : 'TBA'];
header('Content-Type:application/json');
echo json_encode($out);
?>