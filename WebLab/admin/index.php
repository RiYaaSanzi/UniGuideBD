<?php
// admin/index.php
require_once '../config.php';
if (!isAdmin()) redirect('../login.php');

if (!function_exists('sanitizeInput')) {
    function sanitizeInput($v) { global $conn; return mysqli_real_escape_string($conn, trim($v)); }
}
if (!function_exists('escapeHtml')) {
    function escapeHtml($t) { return htmlspecialchars($t, ENT_QUOTES, 'UTF-8'); }
}

$page = isset($_GET['page']) ? sanitizeInput($_GET['page']) : 'dashboard';
$allowed = ['dashboard','users','universities','programs','scholarships','sessions','applications'];
if (!in_array($page, $allowed)) $page = 'dashboard';

/* ── ACTION HANDLERS ── */
if (isset($_GET['approve_user'])) { $id=(int)$_GET['approve_user']; mysqli_query($conn,"UPDATE users SET status='approved' WHERE id=$id AND role='student'"); redirect('?page=users&done=approved'); }
if (isset($_GET['reject_user']))  { $id=(int)$_GET['reject_user'];  mysqli_query($conn,"UPDATE users SET status='rejected' WHERE id=$id AND role='student'"); redirect('?page=users&done=rejected'); }
if (isset($_GET['approve_app'])) { $id=(int)$_GET['approve_app']; mysqli_query($conn,"UPDATE applications SET admin_approved=1,status='eligible' WHERE id=$id"); redirect('?page=applications&done=app_approved'); }
if (isset($_GET['reject_app']))  { $id=(int)$_GET['reject_app'];  mysqli_query($conn,"UPDATE applications SET admin_approved=0,status='ineligible' WHERE id=$id"); redirect('?page=applications&done=app_rejected'); }
if (isset($_GET['delete_uni']))  { $id=(int)$_GET['delete_uni'];  mysqli_query($conn,"DELETE FROM universities WHERE id=$id"); redirect('?page=universities'); }
if (isset($_GET['delete_sess'])) { $id=(int)$_GET['delete_sess']; mysqli_query($conn,"DELETE FROM admission_sessions WHERE id=$id"); redirect('?page=sessions'); }

/* ── FORM SUBMISSIONS ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['save_uni'])) {
        $id=$id=(int)$_POST['id']; $name=sanitizeInput($_POST['name']); $sn=sanitizeInput($_POST['short_name']);
        $dist=sanitizeInput($_POST['district']); $loc=sanitizeInput($_POST['location']);
        $ph=sanitizeInput($_POST['phone']); $em=sanitizeInput($_POST['email']);
        $web=sanitizeInput($_POST['website']??''); $est=(int)($_POST['established']??0);
        $desc=sanitizeInput($_POST['description']??'');
        $ugc=isset($_POST['ugc_approved'])?1:0; $feat=isset($_POST['is_featured'])?1:0;
        if ($id) mysqli_query($conn,"UPDATE universities SET name='$name',short_name='$sn',district='$dist',location='$loc',phone='$ph',email='$em',website='$web',established=$est,description='$desc',ugc_approved=$ugc,is_featured=$feat WHERE id=$id");
        else     mysqli_query($conn,"INSERT INTO universities(name,short_name,district,location,address,phone,email,website,established,description,ugc_approved,is_featured) VALUES('$name','$sn','$dist','$loc','$loc','$ph','$em','$web',$est,'$desc',$ugc,$feat)");
        redirect('?page=universities&saved=1');
    }

    if (isset($_POST['save_prog'])) {
        $id=(int)$_POST['id']; $uid=(int)$_POST['university_id'];
        $name=sanitizeInput($_POST['name']); $code=sanitizeInput($_POST['short_code']??'');
        $deg=sanitizeInput($_POST['degree_type']); $dur=(int)($_POST['duration']??4);
        $cr=(int)($_POST['total_credits']??0); $sem=(int)($_POST['semesters']??8);
        $tf=(float)($_POST['total_fee']??0); $psf=(float)($_POST['per_sem_fee']??0);
        $af=(float)($_POST['admission_fee']??0); $ma=(float)($_POST['min_aggregate']??0);
        $ms=(float)($_POST['min_ssc']??0); $mh=(float)($_POST['min_hsc']??0);
        $seats=(int)($_POST['seats']??0);
        if ($id) mysqli_query($conn,"UPDATE programs SET university_id=$uid,name='$name',short_code='$code',degree_type='$deg',duration=$dur,total_credits=$cr,semesters=$sem,total_fee=$tf,per_sem_fee=$psf,admission_fee=$af,min_aggregate=$ma,min_ssc=$ms,min_hsc=$mh,seats=$seats WHERE id=$id");
        else     mysqli_query($conn,"INSERT INTO programs(university_id,name,short_code,degree_type,duration,total_credits,semesters,total_fee,per_sem_fee,admission_fee,min_aggregate,min_ssc,min_hsc,seats) VALUES($uid,'$name','$code','$deg',$dur,$cr,$sem,$tf,$psf,$af,$ma,$ms,$mh,$seats)");
        redirect('?page=programs&saved=1');
    }

    if (isset($_POST['save_sch'])) {
        $id=(int)$_POST['id']; $uid=(int)$_POST['university_id'];
        $t=sanitizeInput($_POST['title']); $d=sanitizeInput($_POST['description']??'');
        $ms=(float)($_POST['min_ssc']??0); $mh=(float)($_POST['min_hsc']??0);
        $wp=(int)($_POST['waiver_pct']??0); $app=sanitizeInput($_POST['applies_to']??'ALL');
        if ($id) mysqli_query($conn,"UPDATE scholarships SET university_id=$uid,title='$t',description='$d',min_ssc=$ms,min_hsc=$mh,waiver_pct=$wp,applies_to='$app' WHERE id=$id");
        else     mysqli_query($conn,"INSERT INTO scholarships(university_id,title,description,min_ssc,min_hsc,waiver_pct,applies_to) VALUES($uid,'$t','$d',$ms,$mh,$wp,'$app')");
        redirect('?page=scholarships&saved=1');
    }

    if (isset($_POST['save_sess'])) {
        $id=(int)$_POST['id']; $uid=(int)$_POST['university_id'];
        $sn=sanitizeInput($_POST['session_name']); $sem=sanitizeInput($_POST['semester']??'');
        $as=sanitizeInput($_POST['app_start']??''); $ad=sanitizeInput($_POST['app_deadline']??'');
        $ed=sanitizeInput($_POST['exam_date']??''); $rd=sanitizeInput($_POST['result_date']??'');
        $st=sanitizeInput($_POST['status']??'upcoming');
        $asv=$as?"'$as'":'NULL'; $adv=$ad?"'$ad'":'NULL'; $edv=$ed?"'$ed'":'NULL'; $rdv=$rd?"'$rd'":'NULL';
        if ($id) mysqli_query($conn,"UPDATE admission_sessions SET university_id=$uid,session_name='$sn',app_start=$asv,app_deadline=$adv,exam_date=$edv,result_date=$rdv,semester='$sem',status='$st' WHERE id=$id");
        else     mysqli_query($conn,"INSERT INTO admission_sessions(university_id,session_name,app_start,app_deadline,exam_date,result_date,semester,status) VALUES($uid,'$sn',$asv,$adv,$edv,$rdv,'$sem','$st')");
        redirect('?page=sessions&saved=1');
    }

    if (isset($_POST['update_app'])) {
        $aid=(int)$_POST['app_id']; $status=sanitizeInput($_POST['status']);
        $appr=(int)($_POST['admin_approved']??0);
        $ec=sanitizeInput($_POST['exam_center']??''); $er=sanitizeInput($_POST['exam_roll']??'');
        $ed=!empty($_POST['exam_date'])?"'".sanitizeInput($_POST['exam_date'])."'":'NULL';
        $om=(float)($_POST['obtained_marks']??0); $tm=(float)($_POST['total_marks']??100);
        $rs=sanitizeInput($_POST['result_status']??'pending'); $notes=sanitizeInput($_POST['notes']??'');
        mysqli_query($conn,"UPDATE applications SET status='$status',admin_approved=$appr,exam_center='$ec',exam_roll='$er',exam_date=$ed,obtained_marks=$om,total_marks=$tm,result_status='$rs',notes='$notes' WHERE id=$aid");
        redirect('?page=applications&done=updated');
    }
}

/* ── STATS ── */
$stats=[
    'unis'    =>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM universities"))['c'],
    'students'=>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='student'"))['c'],
    'pending' =>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE role='student' AND status='pending'"))['c'],
    'apps'    =>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM applications"))['c'],
    'pend_app'=>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM applications WHERE admin_approved=0 AND status='submitted'"))['c'],
    'progs'   =>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM programs"))['c'],
    'sessions'=>(int)mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM admission_sessions"))['c'],
];

$eu =isset($_GET['eu']) ?mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM universities      WHERE id=".(int)$_GET['eu'])):null;
$ep =isset($_GET['ep']) ?mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM programs          WHERE id=".(int)$_GET['ep'])):null;
$es =isset($_GET['es']) ?mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM scholarships      WHERE id=".(int)$_GET['es'])):null;
$ess=isset($_GET['ess'])?mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM admission_sessions WHERE id=".(int)$_GET['ess'])):null;
$ea =isset($_GET['ea']) ?mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM applications      WHERE id=".(int)$_GET['ea'])):null;

$au_r=mysqli_query($conn,"SELECT id,name FROM universities ORDER BY name");
$au_arr=[]; while($r=mysqli_fetch_assoc($au_r)) $au_arr[]=$r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Panel — AdmissionMatrix BD</title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;900&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root{--amb:#f5c518;--ambd:#d4a80e;--ink:#1a1a1a;--ink3:#888;--bg:#f4f4f0;--bdr:#e5e3dc;--ok:#16a34a;--no:#dc2626;--fh:'Barlow Condensed',sans-serif;--fb:'Barlow',sans-serif;}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:var(--fb);background:var(--bg);color:var(--ink);display:flex;min-height:100vh;}
::-webkit-scrollbar{width:4px;} ::-webkit-scrollbar-thumb{background:var(--amb);}
.sb{width:230px;background:var(--ink);min-height:100vh;position:sticky;top:0;height:100vh;overflow-y:auto;padding:18px 12px;display:flex;flex-direction:column;flex-shrink:0;border-right:2px solid var(--amb);}
.sb-logo{font-family:var(--fh);font-size:1.05rem;font-weight:900;color:white;padding:0 10px;margin-bottom:18px;text-transform:uppercase;letter-spacing:1px;display:flex;align-items:center;gap:6px;}
.sb-logo span{color:var(--amb);}
.sb-dot{width:8px;height:8px;background:var(--amb);border-radius:50%;flex-shrink:0;}
.sb-lbl{font-size:.56rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;color:#444;padding:0 10px;margin-top:12px;margin-bottom:4px;}
.sb-link{display:flex;align-items:center;gap:8px;padding:9px 11px;text-decoration:none;color:#666;font-size:.75rem;font-weight:700;transition:all .15s;margin-bottom:1px;text-transform:uppercase;letter-spacing:.3px;border-left:2px solid transparent;}
.sb-link:hover{background:rgba(245,197,24,.07);color:white;border-left-color:var(--amb);}
.sb-link.active{background:rgba(245,197,24,.1);color:var(--amb);border-left-color:var(--amb);}
.sb-link .ic{width:15px;text-align:center;font-size:.75rem;}
.sb-badge{margin-left:auto;background:var(--no);color:white;font-size:.56rem;font-weight:900;padding:1px 6px;}
.sb-foot{margin-top:auto;padding-top:12px;border-top:1px solid rgba(255,255,255,.07);}
.main{flex:1;overflow-x:hidden;}
.topbar{background:var(--ink);border-bottom:2px solid var(--amb);padding:0 24px;height:52px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;}
.tb-title{font-family:var(--fh);font-size:.95rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:1px;}
.body{padding:20px;}
.stats-row{display:grid;grid-template-columns:repeat(7,1fr);gap:10px;margin-bottom:18px;}
.sc{background:white;padding:13px 14px;border:1px solid var(--bdr);border-bottom:3px solid var(--amb);}
.sc .ic{width:32px;height:32px;background:rgba(245,197,24,.1);display:flex;align-items:center;justify-content:center;font-size:.88rem;color:var(--amb);margin-bottom:7px;}
.sc .val{font-family:var(--fh);font-size:1.4rem;font-weight:900;margin-bottom:1px;}
.sc .lbl{font-size:.58rem;color:var(--ink3);font-weight:700;text-transform:uppercase;letter-spacing:.5px;}
.card{background:white;border:1px solid var(--bdr);overflow:hidden;margin-bottom:16px;}
.ch{padding:11px 18px;border-bottom:2px solid var(--amb);display:flex;justify-content:space-between;align-items:center;background:var(--ink);}
.ch h3{font-family:var(--fh);font-size:.8rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:.8px;}
.ch h3 span{color:var(--amb);}
.cb{padding:16px;}
.btn{padding:7px 14px;font-family:var(--fb);font-size:.73rem;font-weight:800;cursor:pointer;border:none;transition:all .15s;text-decoration:none;display:inline-flex;align-items:center;gap:6px;text-transform:uppercase;letter-spacing:.3px;}
.btn-a{background:var(--amb);color:var(--ink);} .btn-a:hover{background:var(--ambd);}
.btn-d{background:var(--ink);color:white;}
.btn-ok{background:var(--ok);color:white;}
.btn-no{background:var(--no);color:white;}
.btn-gh{background:var(--bg);color:#555;border:1px solid var(--bdr);} .btn-gh:hover{background:var(--bdr);}
.btn-sm{padding:5px 10px;font-size:.7rem;}
.tbl{width:100%;border-collapse:collapse;font-size:.78rem;}
.tbl th{padding:8px 11px;text-align:left;font-size:.6rem;font-weight:900;text-transform:uppercase;letter-spacing:.8px;color:var(--ink3);border-bottom:2px solid var(--bdr);background:var(--bg);}
.tbl td{padding:10px 11px;border-bottom:1px solid var(--bdr);vertical-align:middle;}
.tbl tr:hover td{background:#fffdf5;}
.tbl tr:last-child td{border-bottom:none;}
.pend-row td{border-left:3px solid var(--amb) !important;}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:11px;}
.fg label{font-size:.66rem;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:#666;}
.fg input,.fg select,.fg textarea{padding:9px 11px;border:2px solid var(--bdr);font-family:var(--fb);font-size:.83rem;color:var(--ink);background:white;outline:none;transition:border-color .15s;}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--amb);}
.frow{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
.frow3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;}
.alert{padding:10px 13px;font-size:.8rem;font-weight:700;margin-bottom:12px;display:flex;align-items:center;gap:8px;border-left:3px solid;}
.alert-s{background:#d1e7dd;color:#0f5132;border-color:var(--ok);}
.alert-w{background:#fff3cd;color:#664d03;border-color:var(--amb);}
.vi-box{background:#fffbe6;border:1px solid rgba(245,197,24,.3);padding:13px 15px;margin-bottom:13px;}
.vi-title{font-size:.62rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;color:#7c5e0a;margin-bottom:9px;}
.vi-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:7px;}
.vi-item{background:white;padding:7px 9px;}
.vi-lbl{font-size:.58rem;font-weight:900;text-transform:uppercase;color:#bbb;margin-bottom:2px;}
.vi-val{font-weight:800;font-size:.82rem;color:var(--ink);}
@media(max-width:1300px){.stats-row{grid-template-columns:repeat(4,1fr);}}
@media(max-width:900px){.stats-row{grid-template-columns:repeat(3,1fr);}}
</style>
</head>
<body>

<aside class="sb">
  <div class="sb-logo"><div class="sb-dot"></div>UniGuide<span>BD</span></div>
  <div style="font-size:.55rem;color:#444;padding:0 10px;margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">Admin Panel</div>

  <div class="sb-lbl">Overview</div>
  <a href="?page=dashboard" class="sb-link <?php if($page==='dashboard')echo'active';?>"><span class="ic"><i class="fas fa-chart-pie"></i></span>Dashboard</a>

  <div class="sb-lbl">Users</div>
  <a href="?page=users" class="sb-link <?php if($page==='users')echo'active';?>">
    <span class="ic"><i class="fas fa-users"></i></span>Students
    <?php if($stats['pending']>0):?><span class="sb-badge"><?php echo $stats['pending'];?></span><?php endif;?>
  </a>

  <div class="sb-lbl">Applications</div>
  <a href="?page=applications" class="sb-link <?php if($page==='applications')echo'active';?>">
    <span class="ic"><i class="fas fa-file-alt"></i></span>Applications
    <?php if($stats['pend_app']>0):?><span class="sb-badge"><?php echo $stats['pend_app'];?></span><?php endif;?>
  </a>

  <div class="sb-lbl">University Data</div>
  <a href="?page=universities"  class="sb-link <?php if($page==='universities')echo'active';?>"><span class="ic"><i class="fas fa-university"></i></span>Universities</a>
  <a href="?page=programs"      class="sb-link <?php if($page==='programs')echo'active';?>"><span class="ic"><i class="fas fa-book-open"></i></span>Programs</a>
  <a href="?page=scholarships"  class="sb-link <?php if($page==='scholarships')echo'active';?>"><span class="ic"><i class="fas fa-award"></i></span>Scholarships</a>
  <a href="?page=sessions"      class="sb-link <?php if($page==='sessions')echo'active';?>"><span class="ic"><i class="fas fa-calendar-alt"></i></span>Admn. Sessions</a>

  <div class="sb-foot">
    <a href="../index.php" class="sb-link" target="_blank"><span class="ic"><i class="fas fa-external-link-alt"></i></span>View Site</a>
    <a href="../logout.php" class="sb-link" style="color:#f87171;"><span class="ic"><i class="fas fa-sign-out-alt"></i></span>Logout</a>
  </div>
</aside>

<div class="main">
  <div class="topbar">
    <div class="tb-title"><?php
      $tt=['dashboard'=>'Dashboard','users'=>'Student Management','applications'=>'Applications',
           'universities'=>'Universities','programs'=>'Programs','scholarships'=>'Scholarships',
           'sessions'=>'Admission Sessions'];
      echo $tt[$page]??'Admin';
    ?></div>
    <div style="display:flex;align-items:center;gap:10px;">
      <span style="font-size:.72rem;color:#555;"><?php echo date('d M Y');?></span>
      <span style="background:var(--amb);color:var(--ink);padding:3px 11px;font-size:.66rem;font-weight:900;text-transform:uppercase;">Admin</span>
    </div>
  </div>

  <div class="body">

  <?php $msgs=['saved'=>'Saved!','approved'=>'User approved!','rejected'=>'User rejected!','app_approved'=>'Application approved — student can download Admit Card.','app_rejected'=>'Application rejected.','updated'=>'Updated!'];
  if(isset($_GET['done'])): ?><div class="alert alert-s"><i class="fas fa-check-circle"></i> <?php echo $msgs[$_GET['done']]??'Done!';?></div><?php endif;?>
  <?php if(isset($_GET['saved'])): ?><div class="alert alert-s"><i class="fas fa-check-circle"></i> Saved successfully!</div><?php endif;?>

  <?php /* ── DASHBOARD ── */ if($page==='dashboard'): ?>
  <div class="stats-row">
    <div class="sc"><div class="ic"><i class="fas fa-university"></i></div><div class="val"><?php echo $stats['unis'];?></div><div class="lbl">Universities</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-users"></i></div><div class="val"><?php echo $stats['students'];?></div><div class="lbl">Students</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-clock"></i></div><div class="val" style="color:var(--no);"><?php echo $stats['pending'];?></div><div class="lbl">Pending Accts</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-file-alt"></i></div><div class="val"><?php echo $stats['apps'];?></div><div class="lbl">Applications</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-eye"></i></div><div class="val" style="color:var(--no);"><?php echo $stats['pend_app'];?></div><div class="lbl">Needs Verify</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-book-open"></i></div><div class="val"><?php echo $stats['progs'];?></div><div class="lbl">Programs</div></div>
    <div class="sc"><div class="ic"><i class="fas fa-calendar-alt"></i></div><div class="val"><?php echo $stats['sessions'];?></div><div class="lbl">Sessions</div></div>
  </div>

  <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px;">
    <div class="card">
      <div class="ch"><h3>Applications Needing <span>Verification</span></h3><a href="?page=applications&filter=pending" class="btn btn-a" style="padding:4px 10px;font-size:.66rem;">View All</a></div>
      <div style="overflow-x:auto;"><table class="tbl">
        <thead><tr><th>App No.</th><th>Student</th><th>University</th><th>SSC Roll</th><th>HSC Roll</th><th>SSC GPA</th><th>HSC GPA</th><th>Action</th></tr></thead>
        <tbody>
        <?php $pa=mysqli_query($conn,"SELECT a.*,u.name un,p.name pn,us.full_name sn FROM applications a JOIN universities u ON u.id=a.university_id JOIN programs p ON p.id=a.program_id JOIN users us ON us.id=a.user_id WHERE a.admin_approved=0 AND a.status='submitted' ORDER BY a.applied_at DESC LIMIT 8");
        while($a=mysqli_fetch_assoc($pa)): ?>
        <tr class="pend-row">
          <td style="font-weight:800;color:var(--ambd);font-size:.72rem;"><?php echo $a['app_number'];?></td>
          <td><strong><?php echo escapeHtml($a['sn']);?></strong></td>
          <td style="font-size:.72rem;"><?php echo escapeHtml(substr($a['un'],0,18));?></td>
          <td><?php echo $a['ssc_roll']?:'—';?></td><td><?php echo $a['hsc_roll']?:'—';?></td>
          <td><?php echo $a['ssc_gpa'];?></td><td><?php echo $a['hsc_gpa'];?></td>
          <td><div style="display:flex;gap:4px;">
            <a href="?approve_app=<?php echo $a['id'];?>&page=dashboard" class="btn btn-ok btn-sm"><i class="fas fa-check"></i> Approve</a>
            <a href="?reject_app=<?php echo $a['id'];?>&page=dashboard" class="btn btn-no btn-sm" onclick="return confirm('Reject?')"><i class="fas fa-times"></i></a>
          </div></td>
        </tr>
        <?php endwhile;?>
        </tbody>
      </table></div>
    </div>
    <div class="card">
      <div class="ch"><h3>Pending <span>Accounts</span></h3></div>
      <div style="padding:12px;">
        <?php $pu=mysqli_query($conn,"SELECT * FROM users WHERE role='student' AND status='pending' ORDER BY created_at DESC LIMIT 6");
        if(mysqli_num_rows($pu)==0): ?><p style="color:var(--ink3);text-align:center;padding:14px;font-size:.77rem;">No pending accounts.</p>
        <?php else: while($u=mysqli_fetch_assoc($pu)): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--bdr);">
          <div><div style="font-weight:700;font-size:.8rem;"><?php echo escapeHtml($u['full_name']);?></div><div style="font-size:.68rem;color:var(--ink3);"><?php echo $u['email'];?></div></div>
          <div style="display:flex;gap:4px;">
            <a href="?approve_user=<?php echo $u['id'];?>&page=dashboard" class="btn btn-ok btn-sm"><i class="fas fa-check"></i></a>
            <a href="?reject_user=<?php echo $u['id'];?>&page=dashboard" class="btn btn-no btn-sm"><i class="fas fa-times"></i></a>
          </div>
        </div>
        <?php endwhile;endif;?>
      </div>
    </div>
  </div>

  <?php /* ── USERS ── */ elseif($page==='users'): ?>
  <div style="display:flex;gap:8px;margin-bottom:11px;flex-wrap:wrap;">
    <?php foreach([''=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k=>$lbl): ?>
    <a href="?page=users<?php echo $k?"&f=$k":'';?>" class="btn <?php echo(($_GET['f']??'')===$k)?'btn-a':'btn-gh';?>"><?php echo $lbl;?><?php if($k==='pending'&&$stats['pending']>0)echo" ({$stats['pending']})";?></a>
    <?php endforeach;?>
  </div>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>SSC Roll</th><th>HSC Roll</th><th>SSC GPA</th><th>HSC GPA</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $sf=isset($_GET['f'])&&$_GET['f']?"AND status='".sanitizeInput($_GET['f'])."'":'';
    $users=mysqli_query($conn,"SELECT * FROM users WHERE role='student' $sf ORDER BY created_at DESC");
    while($u=mysqli_fetch_assoc($users)): ?>
    <tr <?php if($u['status']==='pending')echo'class="pend-row"';?>>
      <td><strong><?php echo escapeHtml($u['full_name']);?></strong></td>
      <td style="font-size:.72rem;"><?php echo $u['email'];?></td>
      <td><?php echo $u['phone']?:'—';?></td>
      <td><?php echo $u['ssc_roll']?:'—';?></td><td><?php echo $u['hsc_roll']?:'—';?></td>
      <td><?php echo $u['ssc_gpa'];?></td><td><?php echo $u['hsc_gpa'];?></td>
      <td><?php echo statusBadge($u['status']);?></td>
      <td style="font-size:.69rem;color:var(--ink3);"><?php echo date('d M Y',strtotime($u['created_at']));?></td>
      <td><?php if($u['status']==='pending'): ?><div style="display:flex;gap:4px;">
        <a href="?approve_user=<?php echo $u['id'];?>&page=users" class="btn btn-ok btn-sm"><i class="fas fa-check"></i></a>
        <a href="?reject_user=<?php echo $u['id'];?>&page=users" class="btn btn-no btn-sm"><i class="fas fa-times"></i></a>
      </div><?php endif;?></td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>

  <?php /* ── APPLICATIONS ── */ elseif($page==='applications'): ?>
  <?php if($ea): ?>
  <div class="card"><div class="ch"><h3>Manage: <span><?php echo $ea['app_number'];?></span></h3><a href="?page=applications" class="btn btn-gh" style="padding:4px 9px;font-size:.66rem;">← Back</a></div>
  <div class="cb">
    <div class="vi-box">
      <div class="vi-title"><i class="fas fa-id-card"></i> Submitted Academic Info — Verify Before Approving</div>
      <div class="vi-grid">
        <?php foreach([['SSC Roll',$ea['ssc_roll']],['SSC Reg',$ea['ssc_reg']],['SSC Board',$ea['ssc_board']],['SSC Year',$ea['ssc_year']],['SSC GPA',$ea['ssc_gpa']],['HSC Roll',$ea['hsc_roll']],['HSC Reg',$ea['hsc_reg']],['HSC Board',$ea['hsc_board']],['HSC Year',$ea['hsc_year']],['HSC GPA',$ea['hsc_gpa']]] as $f): ?>
        <div class="vi-item"><div class="vi-lbl"><?php echo $f[0];?></div><div class="vi-val"><?php echo escapeHtml($f[1]?:'—');?></div></div>
        <?php endforeach;?>
      </div>
    </div>
    <form method="POST"><input type="hidden" name="app_id" value="<?php echo $ea['id'];?>">
      <div class="frow">
        <div class="fg"><label>Status</label><select name="status"><?php foreach(['submitted','info_verified','eligible','ineligible','exam_scheduled','passed','failed','admitted','rejected'] as $s): ?><option <?php if($ea['status']===$s)echo'selected';?>><?php echo $s;?></option><?php endforeach;?></select></div>
        <div class="fg"><label>Admin Approved (enables Admit Card)</label><select name="admin_approved"><option value="0" <?php if(!$ea['admin_approved'])echo'selected';?>>Not Approved</option><option value="1" <?php if($ea['admin_approved'])echo'selected';?>>✓ Approved</option></select></div>
      </div>
      <div class="frow">
        <div class="fg"><label>Exam Roll</label><input type="text" name="exam_roll" value="<?php echo escapeHtml($ea['exam_roll']??'');?>"></div>
        <div class="fg"><label>Exam Date & Time</label><input type="datetime-local" name="exam_date" value="<?php echo $ea['exam_date']?str_replace(' ','T',substr($ea['exam_date'],0,16)):'';?>"></div>
      </div>
      <div class="fg"><label>Exam Centre</label><input type="text" name="exam_center" value="<?php echo escapeHtml($ea['exam_center']??'');?>"></div>
      <div class="frow"><div class="fg"><label>Obtained Marks</label><input type="number" name="obtained_marks" step="0.01" value="<?php echo $ea['obtained_marks']??'';?>"></div><div class="fg"><label>Total Marks</label><input type="number" name="total_marks" step="0.01" value="<?php echo $ea['total_marks']??100;?>"></div></div>
      <div class="fg"><label>Result Status</label><select name="result_status"><?php foreach(['pending','passed','failed'] as $s): ?><option <?php if(($ea['result_status']??'pending')===$s)echo'selected';?>><?php echo $s;?></option><?php endforeach;?></select></div>
      <div class="fg"><label>Admin Notes</label><textarea name="notes" rows="2"><?php echo escapeHtml($ea['notes']??'');?></textarea></div>
      <button type="submit" name="update_app" class="btn btn-a"><i class="fas fa-save"></i> Update Application</button>
    </form>
  </div></div>
  <?php else: ?>
  <div style="display:flex;gap:8px;margin-bottom:11px;flex-wrap:wrap;">
    <?php foreach([''=> 'All','pending'=>'Needs Verify','approved'=>'Approved'] as $k=>$lbl): ?>
    <a href="?page=applications<?php echo $k?"&filter=$k":'';?>" class="btn <?php echo(($_GET['filter']??'')===$k)?'btn-a':'btn-gh';?>"><?php echo $lbl;?><?php if($k==='pending'&&$stats['pend_app']>0)echo" ({$stats['pend_app']})";?></a>
    <?php endforeach;?>
  </div>
  <?php $ff=''; if(($_GET['filter']??'')==='pending') $ff="WHERE a.admin_approved=0 AND a.status='submitted'"; elseif(($_GET['filter']??'')==='approved') $ff="WHERE a.admin_approved=1"; else $ff='WHERE 1';?>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>App No.</th><th>Student</th><th>University</th><th>Program</th><th>SSC Roll</th><th>HSC Roll</th><th>Applied</th><th>Status</th><th>Approved?</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $al=mysqli_query($conn,"SELECT a.*,u.name un,p.name pn,us.full_name sn FROM applications a JOIN universities u ON u.id=a.university_id JOIN programs p ON p.id=a.program_id JOIN users us ON us.id=a.user_id $ff ORDER BY a.applied_at DESC");
    while($a=mysqli_fetch_assoc($al)): ?>
    <tr <?php if(!$a['admin_approved']&&$a['status']==='submitted')echo'class="pend-row"';?>>
      <td style="font-size:.7rem;font-weight:800;color:var(--ambd);"><?php echo $a['app_number'];?></td>
      <td><strong><?php echo escapeHtml($a['sn']);?></strong></td>
      <td style="font-size:.7rem;"><?php echo escapeHtml(substr($a['un'],0,16));?></td>
      <td style="font-size:.7rem;"><?php echo escapeHtml(substr($a['pn'],0,16));?></td>
      <td><?php echo $a['ssc_roll']?:'—';?></td><td><?php echo $a['hsc_roll']?:'—';?></td>
      <td style="font-size:.68rem;color:var(--ink3);"><?php echo date('d M Y',strtotime($a['applied_at']));?></td>
      <td><?php echo statusBadge($a['status']);?></td>
      <td><?php echo $a['admin_approved']?"<span style='color:var(--ok);font-weight:900;font-size:.72rem;'>✓ YES</span>":"<span style='color:#ccc;font-size:.72rem;'>No</span>";?></td>
      <td><div style="display:flex;gap:3px;flex-wrap:wrap;">
        <a href="?page=applications&ea=<?php echo $a['id'];?>" class="btn btn-d btn-sm"><i class="fas fa-cog"></i></a>
        <?php if(!$a['admin_approved']&&$a['status']==='submitted'): ?>
        <a href="?approve_app=<?php echo $a['id'];?>&page=applications" class="btn btn-ok btn-sm"><i class="fas fa-check"></i></a>
        <a href="?reject_app=<?php echo $a['id'];?>&page=applications" class="btn btn-no btn-sm" onclick="return confirm('Reject?')"><i class="fas fa-times"></i></a>
        <?php endif;?>
      </div></td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>
  <?php endif;?>

  <?php /* ── UNIVERSITIES ── */ elseif($page==='universities'): ?>
  <?php if($eu||isset($_GET['add_u'])): ?>
  <div class="card"><div class="ch"><h3><?php echo $eu?'Edit':'Add';?> <span>University</span></h3><a href="?page=universities" class="btn btn-gh" style="padding:4px 9px;font-size:.66rem;">← Back</a></div>
  <div class="cb"><form method="POST"><input type="hidden" name="id" value="<?php echo $eu['id']??0;?>">
    <div class="frow"><div class="fg"><label>Name *</label><input type="text" name="name" value="<?php echo escapeHtml($eu['name']??'');?>" required></div><div class="fg"><label>Short Name</label><input type="text" name="short_name" value="<?php echo escapeHtml($eu['short_name']??'');?>"></div></div>
    <div class="frow"><div class="fg"><label>District</label><input type="text" name="district" value="<?php echo escapeHtml($eu['district']??'');?>"></div><div class="fg"><label>Location / Address</label><input type="text" name="location" value="<?php echo escapeHtml($eu['location']??'');?>"></div></div>
    <div class="frow"><div class="fg"><label>Phone</label><input type="text" name="phone" value="<?php echo escapeHtml($eu['phone']??'');?>"></div><div class="fg"><label>Email</label><input type="email" name="email" value="<?php echo escapeHtml($eu['email']??'');?>"></div></div>
    <div class="frow"><div class="fg"><label>Website</label><input type="url" name="website" value="<?php echo escapeHtml($eu['website']??'');?>"></div><div class="fg"><label>Established Year</label><input type="number" name="established" value="<?php echo $eu['established']??2000;?>"></div></div>
    <div class="fg"><label>Description</label><textarea name="description" rows="3"><?php echo escapeHtml($eu['description']??'');?></textarea></div>
    <div style="display:flex;gap:14px;margin-bottom:11px;">
      <label style="display:flex;align-items:center;gap:6px;font-size:.77rem;font-weight:700;cursor:pointer;"><input type="checkbox" name="ugc_approved" <?php if($eu['ugc_approved']??1)echo'checked';?> style="accent-color:var(--amb);"> UGC Approved</label>
      <label style="display:flex;align-items:center;gap:6px;font-size:.77rem;font-weight:700;cursor:pointer;"><input type="checkbox" name="is_featured" <?php if($eu['is_featured']??0)echo'checked';?> style="accent-color:var(--amb);"> Featured</label>
    </div>
    <button type="submit" name="save_uni" class="btn btn-a"><i class="fas fa-save"></i> Save University</button>
  </form></div></div>
  <?php else: ?>
  <div style="display:flex;justify-content:flex-end;margin-bottom:11px;"><a href="?page=universities&add_u=1" class="btn btn-a"><i class="fas fa-plus"></i> Add University</a></div>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>Name</th><th>Short</th><th>District</th><th>Est.</th><th>UGC</th><th>Featured</th><th>Programs</th><th>Sessions</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $us=mysqli_query($conn,"SELECT u.*,COUNT(DISTINCT p.id) pc,COUNT(DISTINCT s.id) sc FROM universities u LEFT JOIN programs p ON p.university_id=u.id LEFT JOIN admission_sessions s ON s.university_id=u.id GROUP BY u.id ORDER BY u.name");
    while($u=mysqli_fetch_assoc($us)): ?>
    <tr><td><strong><?php echo escapeHtml($u['name']);?></strong></td><td><?php echo $u['short_name'];?></td><td><?php echo $u['district'];?></td><td><?php echo $u['established'];?></td>
    <td><?php echo $u['ugc_approved']?'<span style="color:var(--ok);">✓</span>':'—';?></td>
    <td><?php echo $u['is_featured']?'<span style="color:var(--amb);">★</span>':'—';?></td>
    <td><?php echo $u['pc'];?></td><td><?php echo $u['sc'];?></td>
    <td><div style="display:flex;gap:4px;">
      <a href="?page=universities&eu=<?php echo $u['id'];?>" class="btn btn-gh btn-sm"><i class="fas fa-edit"></i></a>
      <a href="?delete_uni=<?php echo $u['id'];?>&page=universities" onclick="return confirm('Delete?')" class="btn btn-no btn-sm"><i class="fas fa-trash"></i></a>
    </div></td></tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>
  <?php endif;?>

  <?php /* ── PROGRAMS ── */ elseif($page==='programs'): ?>
  <?php if($ep||isset($_GET['add_p'])): ?>
  <div class="card"><div class="ch"><h3><?php echo $ep?'Edit':'Add';?> <span>Program</span></h3><a href="?page=programs" class="btn btn-gh" style="padding:4px 9px;font-size:.66rem;">← Back</a></div>
  <div class="cb"><form method="POST"><input type="hidden" name="id" value="<?php echo $ep['id']??0;?>">
    <div class="frow"><div class="fg"><label>University *</label><select name="university_id" required><?php foreach($au_arr as $u): ?><option value="<?php echo $u['id'];?>" <?php if(($ep['university_id']??0)==$u['id'])echo'selected';?>><?php echo escapeHtml($u['name']);?></option><?php endforeach;?></select></div>
    <div class="fg"><label>Degree Type</label><select name="degree_type"><?php foreach(['BSc','BA','BBA','B.Arch','LLB','MBBS','BPharm','BDS','Other'] as $deg): ?><option <?php if(($ep['degree_type']??'')===$deg)echo'selected';?>><?php echo $deg;?></option><?php endforeach;?></select></div></div>
    <div class="frow"><div class="fg"><label>Program Name *</label><input type="text" name="name" value="<?php echo escapeHtml($ep['name']??'');?>" required></div><div class="fg"><label>Short Code</label><input type="text" name="short_code" value="<?php echo $ep['short_code']??'';?>"></div></div>
    <div class="frow3"><div class="fg"><label>Duration (yrs)</label><input type="number" name="duration" value="<?php echo $ep['duration']??4;?>"></div><div class="fg"><label>Credits</label><input type="number" name="total_credits" value="<?php echo $ep['total_credits']??136;?>"></div><div class="fg"><label>Semesters</label><input type="number" name="semesters" value="<?php echo $ep['semesters']??8;?>"></div></div>
    <div class="frow3"><div class="fg"><label>Total Fee (৳) *</label><input type="number" name="total_fee" step="0.01" value="<?php echo $ep['total_fee']??'';?>" required></div><div class="fg"><label>Per Sem (৳)</label><input type="number" name="per_sem_fee" step="0.01" value="<?php echo $ep['per_sem_fee']??'';?>"></div><div class="fg"><label>Admission Fee</label><input type="number" name="admission_fee" step="0.01" value="<?php echo $ep['admission_fee']??'';?>"></div></div>
    <div class="frow3"><div class="fg"><label>Min SSC GPA</label><input type="number" name="min_ssc" step="0.01" value="<?php echo $ep['min_ssc']??3.0;?>"></div><div class="fg"><label>Min HSC GPA</label><input type="number" name="min_hsc" step="0.01" value="<?php echo $ep['min_hsc']??3.0;?>"></div><div class="fg"><label>Min Aggregate</label><input type="number" name="min_aggregate" step="0.01" value="<?php echo $ep['min_aggregate']??7.0;?>"></div></div>
    <div class="fg"><label>Seats</label><input type="number" name="seats" value="<?php echo $ep['seats']??60;?>"></div>
    <button type="submit" name="save_prog" class="btn btn-a"><i class="fas fa-save"></i> Save Program</button>
  </form></div></div>
  <?php else: ?>
  <div style="display:flex;justify-content:flex-end;margin-bottom:11px;"><a href="?page=programs&add_p=1" class="btn btn-a"><i class="fas fa-plus"></i> Add Program</a></div>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>University</th><th>Program</th><th>Degree</th><th>Total Fee</th><th>Per Sem</th><th>Min Agg.</th><th>Min SSC</th><th>Min HSC</th><th>Seats</th><th>Action</th></tr></thead>
    <tbody>
    <?php $ps=mysqli_query($conn,"SELECT p.*,u.name un FROM programs p JOIN universities u ON u.id=p.university_id ORDER BY u.name,p.name");
    while($p=mysqli_fetch_assoc($ps)): ?>
    <tr><td style="font-size:.7rem;"><?php echo escapeHtml(substr($p['un'],0,20));?></td><td><strong><?php echo escapeHtml($p['name']);?></strong></td><td><?php echo $p['degree_type'];?></td>
    <td>৳<?php echo number_format($p['total_fee']);?></td><td>৳<?php echo number_format($p['per_sem_fee']);?></td>
    <td><?php echo $p['min_aggregate'];?></td><td><?php echo $p['min_ssc'];?></td><td><?php echo $p['min_hsc'];?></td><td><?php echo $p['seats'];?></td>
    <td><a href="?page=programs&ep=<?php echo $p['id'];?>" class="btn btn-gh btn-sm"><i class="fas fa-edit"></i></a></td></tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>
  <?php endif;?>

  <?php /* ── SCHOLARSHIPS ── */ elseif($page==='scholarships'): ?>
  <?php if($es||isset($_GET['add_s'])): ?>
  <div class="card"><div class="ch"><h3><?php echo $es?'Edit':'Add';?> <span>Scholarship</span></h3><a href="?page=scholarships" class="btn btn-gh" style="padding:4px 9px;font-size:.66rem;">← Back</a></div>
  <div class="cb"><form method="POST"><input type="hidden" name="id" value="<?php echo $es['id']??0;?>">
    <div class="frow"><div class="fg"><label>University *</label><select name="university_id" required><?php foreach($au_arr as $u): ?><option value="<?php echo $u['id'];?>" <?php if(($es['university_id']??0)==$u['id'])echo'selected';?>><?php echo escapeHtml($u['name']);?></option><?php endforeach;?></select></div><div class="fg"><label>Waiver % *</label><input type="number" name="waiver_pct" min="1" max="100" value="<?php echo $es['waiver_pct']??25;?>" required></div></div>
    <div class="fg"><label>Title *</label><input type="text" name="title" value="<?php echo escapeHtml($es['title']??'');?>" required></div>
    <div class="fg"><label>Description</label><textarea name="description" rows="2"><?php echo escapeHtml($es['description']??'');?></textarea></div>
    <div class="frow"><div class="fg"><label>Min SSC GPA</label><input type="number" name="min_ssc" step="0.01" value="<?php echo $es['min_ssc']??4.0;?>"></div><div class="fg"><label>Min HSC GPA</label><input type="number" name="min_hsc" step="0.01" value="<?php echo $es['min_hsc']??4.0;?>"></div></div>
    <div class="fg"><label>Applies To</label><input type="text" name="applies_to" value="<?php echo escapeHtml($es['applies_to']??'ALL');?>"></div>
    <button type="submit" name="save_sch" class="btn btn-a"><i class="fas fa-save"></i> Save</button>
  </form></div></div>
  <?php else: ?>
  <div style="display:flex;justify-content:flex-end;margin-bottom:11px;"><a href="?page=scholarships&add_s=1" class="btn btn-a"><i class="fas fa-plus"></i> Add Scholarship</a></div>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>University</th><th>Title</th><th>Waiver</th><th>Min SSC</th><th>Min HSC</th><th>Applies To</th><th>Action</th></tr></thead>
    <tbody>
    <?php $ss=mysqli_query($conn,"SELECT s.*,u.name un FROM scholarships s JOIN universities u ON u.id=s.university_id ORDER BY s.waiver_pct DESC");
    while($s=mysqli_fetch_assoc($ss)): ?>
    <tr><td style="font-size:.7rem;"><?php echo escapeHtml(substr($s['un'],0,20));?></td><td><strong><?php echo escapeHtml($s['title']);?></strong></td>
    <td><span style="font-family:var(--fh);font-size:1.1rem;font-weight:900;color:var(--ambd);"><?php echo $s['waiver_pct'];?>%</span></td>
    <td><?php echo $s['min_ssc'];?></td><td><?php echo $s['min_hsc'];?></td><td><?php echo $s['applies_to'];?></td>
    <td><a href="?page=scholarships&es=<?php echo $s['id'];?>" class="btn btn-gh btn-sm"><i class="fas fa-edit"></i></a></td></tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>
  <?php endif;?>

  <?php /* ── ADMISSION SESSIONS ── */ elseif($page==='sessions'): ?>
  <?php if($ess||isset($_GET['add_ss'])): ?>
  <div class="card"><div class="ch"><h3><?php echo $ess?'Edit':'Add';?> <span>Admission Session</span></h3><a href="?page=sessions" class="btn btn-gh" style="padding:4px 9px;font-size:.66rem;">← Back</a></div>
  <div class="cb"><form method="POST"><input type="hidden" name="id" value="<?php echo $ess['id']??0;?>">
    <div class="frow"><div class="fg"><label>University *</label><select name="university_id" required><?php foreach($au_arr as $u): ?><option value="<?php echo $u['id'];?>" <?php if(($ess['university_id']??0)==$u['id'])echo'selected';?>><?php echo escapeHtml($u['name']);?></option><?php endforeach;?></select></div>
    <div class="fg"><label>Session Name *</label><input type="text" name="session_name" value="<?php echo escapeHtml($ess['session_name']??'');?>" placeholder="e.g. Fall 2026" required></div></div>
    <div class="frow"><div class="fg"><label>Semester</label><input type="text" name="semester" value="<?php echo escapeHtml($ess['semester']??'');?>" placeholder="e.g. Fall 2026"></div>
    <div class="fg"><label>Status</label><select name="status"><?php foreach(['upcoming','ongoing','closed'] as $s): ?><option <?php if(($ess['status']??'upcoming')===$s)echo'selected';?>><?php echo $s;?></option><?php endforeach;?></select></div></div>
    <div class="frow"><div class="fg"><label>Application Start</label><input type="date" name="app_start" value="<?php echo $ess['app_start']??'';?>"></div>
    <div class="fg"><label>Application Deadline</label><input type="date" name="app_deadline" value="<?php echo $ess['app_deadline']??'';?>"></div></div>
    <div class="frow"><div class="fg"><label>Exam Date</label><input type="date" name="exam_date" value="<?php echo $ess['exam_date']??'';?>"></div>
    <div class="fg"><label>Result Date</label><input type="date" name="result_date" value="<?php echo $ess['result_date']??'';?>"></div></div>
    <button type="submit" name="save_sess" class="btn btn-a"><i class="fas fa-save"></i> Save Session</button>
  </form></div></div>
  <?php else: ?>
  <div style="display:flex;justify-content:flex-end;margin-bottom:11px;"><a href="?page=sessions&add_ss=1" class="btn btn-a"><i class="fas fa-plus"></i> Add Session</a></div>
  <div class="card"><div style="overflow-x:auto;"><table class="tbl">
    <thead><tr><th>University</th><th>Session</th><th>Semester</th><th>App Start</th><th>Deadline</th><th>Exam Date</th><th>Result</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $se=mysqli_query($conn,"SELECT s.*,u.name un FROM admission_sessions s JOIN universities u ON u.id=s.university_id ORDER BY s.app_deadline DESC");
    while($s=mysqli_fetch_assoc($se)): ?>
    <tr>
      <td style="font-size:.7rem;"><?php echo escapeHtml(substr($s['un'],0,20));?></td>
      <td><strong><?php echo escapeHtml($s['session_name']);?></strong></td>
      <td><?php echo $s['semester'];?></td>
      <td style="font-size:.72rem;"><?php echo $s['app_start']?date('d M Y',strtotime($s['app_start'])):'—';?></td>
      <td style="font-size:.72rem;color:var(--no);font-weight:700;"><?php echo $s['app_deadline']?date('d M Y',strtotime($s['app_deadline'])):'—';?></td>
      <td style="font-size:.72rem;"><?php echo $s['exam_date']?date('d M Y',strtotime($s['exam_date'])):'—';?></td>
      <td style="font-size:.72rem;"><?php echo $s['result_date']?date('d M Y',strtotime($s['result_date'])):'—';?></td>
      <td><?php echo statusBadge($s['status']);?></td>
      <td><div style="display:flex;gap:4px;">
        <a href="?page=sessions&ess=<?php echo $s['id'];?>" class="btn btn-gh btn-sm"><i class="fas fa-edit"></i></a>
        <a href="?delete_sess=<?php echo $s['id'];?>&page=sessions" onclick="return confirm('Delete session?')" class="btn btn-no btn-sm"><i class="fas fa-trash"></i></a>
      </div></td>
    </tr>
    <?php endwhile;?>
    </tbody>
  </table></div></div>
  <?php endif;?>

  <?php endif;?>
  </div>
</div>
</body>
</html>