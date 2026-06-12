<?php
$cur = basename($_SERVER['PHP_SELF']);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?php echo isset($page_title)?$page_title.' | UniGuide BD':'UniGuide BD — Bangladesh University Recommender';?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ================================================================
   DESIGN SYSTEM — Inspired by Course.com screenshot
   Palette: #1a1a1a charcoal | #f5c518 amber | #ffffff | #f4f4f0 cream
   Typography: Oswald (headings) + DM Sans (body)
   ================================================================ */
:root{
  --amber:#f5c518; --amber-dark:#d4a80e; --amber-light:#fffbea;
  --ink:#1a1a1a; --ink-2:#3a3a3a; --ink-3:#888;
  --bg:#f4f4f0; --white:#fff;
  --border:#e5e3dc; --border-dark:#ccc9be;
  --success:#16a34a; --success-bg:#f0fdf4;
  --danger:#dc2626; --danger-bg:#fff5f5;
  --nav-bg:#1a1a1a; --nav-height:72px;
  --radius:10px; --radius-lg:18px;
  --shadow:0 4px 20px rgba(0,0,0,0.07);
  --shadow-lg:0 16px 48px rgba(0,0,0,0.13);
  --font-head:'Oswald',sans-serif;
  --font-serif:'Source Serif 4',serif;
  --font-body:'DM Sans',sans-serif;
}
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html{scroll-behavior:smooth;}
body{font-family:var(--font-body);background:var(--bg);color:var(--ink);min-height:100vh;display:flex;flex-direction:column;}
::-webkit-scrollbar{width:5px;}
::-webkit-scrollbar-thumb{background:var(--amber);border-radius:3px;}
img{max-width:100%;display:block;}
a{text-decoration:none;}

/* ---- TOPBAR ---- */
.topbar{background:var(--amber);padding:6px 40px;display:flex;align-items:center;justify-content:flex-end;gap:20px;}
.topbar span{font-size:0.8rem;font-weight:700;color:var(--ink);display:flex;align-items:center;gap:5px;}

/* ---- NAVBAR ---- */
.navbar{background:var(--nav-bg);height:var(--nav-height);position:sticky;top:0;z-index:1000;display:flex;align-items:center;padding:0 40px;gap:32px;box-shadow:0 2px 20px rgba(0,0,0,0.3);}
.nav-logo{font-family:var(--font-head);font-size:1.7rem;font-weight:700;color:var(--white);letter-spacing:1px;display:flex;align-items:center;gap:10px;white-space:nowrap;}
.nav-logo .dot{width:10px;height:10px;background:var(--amber);border-radius:50%;display:inline-block;}
.nav-logo span{color:var(--amber);}
.nav-links{display:flex;align-items:center;gap:2px;flex:1;}
.nav-link{padding:8px 15px;color:rgba(255,255,255,0.72);font-size:0.88rem;font-weight:600;font-family:var(--font-head);letter-spacing:0.8px;text-transform:uppercase;border-radius:6px;transition:all 0.2s;display:flex;align-items:center;gap:6px;}
.nav-link:hover,.nav-link.active{color:var(--amber);}
.nav-actions{display:flex;align-items:center;gap:10px;margin-left:auto;}
.nav-cta{padding:10px 22px;border-radius:6px;font-family:var(--font-head);font-size:0.82rem;font-weight:600;letter-spacing:1px;text-transform:uppercase;cursor:pointer;border:none;transition:all 0.2s;display:inline-flex;align-items:center;gap:8px;}
.nav-cta-outline{background:transparent;color:white;border:1.5px solid rgba(255,255,255,0.35);}
.nav-cta-outline:hover{border-color:var(--amber);color:var(--amber);}
.nav-cta-amber{background:var(--amber);color:var(--ink);}
.nav-cta-amber:hover{background:var(--amber-dark);transform:translateY(-1px);}
.nav-user{color:rgba(255,255,255,0.7);font-size:0.85rem;display:flex;align-items:center;gap:6px;}

/* ---- BUTTONS ---- */
.btn{padding:11px 26px;border-radius:var(--radius);font-family:var(--font-head);font-size:0.88rem;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;cursor:pointer;border:none;transition:all 0.22s;display:inline-flex;align-items:center;gap:8px;}
.btn-amber{background:var(--amber);color:var(--ink);}
.btn-amber:hover{background:var(--amber-dark);transform:translateY(-2px);box-shadow:0 6px 20px rgba(245,197,24,0.4);}
.btn-dark{background:var(--ink);color:white;}
.btn-dark:hover{background:#333;}
.btn-outline{background:transparent;color:var(--ink);border:2px solid var(--ink);}
.btn-outline:hover{background:var(--ink);color:white;}
.btn-outline-amber{background:transparent;color:var(--amber-dark);border:2px solid var(--amber);}
.btn-outline-amber:hover{background:var(--amber);color:var(--ink);}
.btn-danger{background:var(--danger);color:white;}
.btn-success{background:var(--success);color:white;}
.btn-ghost{background:#f0efe9;color:var(--ink-2);border:1px solid var(--border);}
.btn-ghost:hover{background:var(--border);}
.btn-sm{padding:7px 15px;font-size:0.76rem;}
.btn-lg{padding:15px 38px;font-size:1rem;}

/* ---- LAYOUT ---- */
.page-wrap{flex:1;}
.container{max-width:1240px;margin:0 auto;padding:0 40px;}
.section{padding:80px 0;}
.section-sm{padding:50px 0;}

/* ---- SECTION HEADING ---- */
.sec-label{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
.sec-label::before{content:'';width:36px;height:3px;background:var(--amber);display:block;}
.sec-label span{font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:var(--amber-dark);}
.sec-title{font-family:var(--font-head);font-size:2.2rem;font-weight:700;color:var(--ink);text-transform:uppercase;letter-spacing:0.5px;}
.sec-sub{color:var(--ink-3);font-size:0.97rem;margin-top:8px;line-height:1.7;}

/* ---- CARDS ---- */
.card{background:var(--white);border-radius:var(--radius-lg);border:1px solid var(--border);overflow:hidden;box-shadow:var(--shadow);}
.card-head{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;}
.card-head h3{font-family:var(--font-head);font-size:1rem;font-weight:600;text-transform:uppercase;letter-spacing:0.5px;}
.card-body{padding:26px;}

/* ---- FORMS ---- */
.fg{display:flex;flex-direction:column;gap:6px;margin-bottom:16px;}
.fg label{font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--ink-2);}
.fg input,.fg select,.fg textarea{padding:11px 15px;border:1.5px solid var(--border);border-radius:var(--radius);font-family:var(--font-body);font-size:0.9rem;color:var(--ink);background:var(--bg);outline:none;transition:all 0.2s;width:100%;}
.fg input:focus,.fg select:focus,.fg textarea:focus{border-color:var(--amber);background:white;box-shadow:0 0 0 3px rgba(245,197,24,0.15);}
.fg textarea{resize:vertical;}
.frow{display:grid;grid-template-columns:1fr 1fr;gap:15px;}
.frow3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;}
.frow4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:15px;}

/* ---- ALERTS ---- */
.alert{padding:13px 17px;border-radius:var(--radius);font-size:0.88rem;font-weight:600;margin-bottom:18px;display:flex;align-items:center;gap:10px;}
.alert-success{background:var(--success-bg);color:var(--success);border:1px solid #86efac;}
.alert-danger{background:var(--danger-bg);color:var(--danger);border:1px solid #fca5a5;}
.alert-info{background:var(--amber-light);color:#78350f;border:1px solid #fde68a;}
.alert-warning{background:#fffbeb;color:#92400e;border:1px solid #fcd34d;}

/* ---- TABLE ---- */
.tbl-wrap{overflow-x:auto;}
.data-tbl{width:100%;border-collapse:collapse;font-size:0.86rem;}
.data-tbl th{padding:12px 16px;text-align:left;font-family:var(--font-head);font-size:0.72rem;font-weight:600;text-transform:uppercase;letter-spacing:0.8px;color:var(--ink-3);border-bottom:2px solid var(--border);background:var(--bg);}
.data-tbl td{padding:14px 16px;border-bottom:1px solid var(--border);vertical-align:middle;}
.data-tbl tr:hover td{background:#fafaf7;}
.data-tbl tr:last-child td{border-bottom:none;}

/* ---- BADGE ---- */
.badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:50px;font-size:0.73rem;font-weight:700;}
.badge-amber{background:var(--amber-light);color:#78350f;border:1px solid #fde68a;}
.badge-dark{background:var(--ink);color:white;}
.badge-green{background:#ecfdf5;color:#065f46;}
.badge-red{background:#fff1f2;color:#be123c;}
.badge-blue{background:#eff6ff;color:#1d4ed8;}
.badge-gray{background:#f1f5f9;color:#475569;}

/* ---- FOOTER ---- */
footer{background:var(--ink);color:#888;padding:60px 40px 28px;}
.footer-wrap{max-width:1240px;margin:0 auto;}
.footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:48px;margin-bottom:48px;}
.footer-brand-logo{font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:white;letter-spacing:1px;margin-bottom:14px;}
.footer-brand-logo span{color:var(--amber);}
.footer-brand p{font-size:0.85rem;line-height:1.8;max-width:270px;}
.footer-col h4{font-family:var(--font-head);font-size:0.82rem;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:white;margin-bottom:16px;}
.footer-col a{display:block;color:#888;font-size:0.84rem;margin-bottom:10px;transition:color 0.2s;}
.footer-col a:hover{color:var(--amber);}
.footer-bottom{border-top:1px solid rgba(255,255,255,0.08);padding-top:22px;display:flex;justify-content:space-between;align-items:center;font-size:0.8rem;}
.footer-bottom span:last-child{color:var(--amber);}

/* ---- UTILITIES ---- */
.text-amber{color:var(--amber-dark);}
.text-muted{color:var(--ink-3);}
.fw-7{font-weight:700;}
.mt1{margin-top:8px;}.mt2{margin-top:16px;}.mt3{margin-top:24px;}.mt4{margin-top:36px;}
.mb1{margin-bottom:8px;}.mb2{margin-bottom:16px;}.mb3{margin-bottom:24px;}
.flex{display:flex;}.flex-c{display:flex;align-items:center;}.flex-bc{display:flex;justify-content:space-between;align-items:center;}
.g1{gap:8px;}.g2{gap:16px;}.g3{gap:24px;}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:24px;}
.grid3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:24px;}
.grid4{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;}
.text-center{text-align:center;}

@media(max-width:1024px){.footer-grid{grid-template-columns:1fr 1fr;}}
@media(max-width:768px){
  .navbar{padding:0 16px;gap:16px;}
  .nav-links{display:none;}
  .container{padding:0 16px;}
  .topbar{padding:6px 16px;}
  .section{padding:50px 0;}
  .frow,.frow3,.frow4,.grid2,.grid3,.grid4{grid-template-columns:1fr;}
  footer{padding:40px 16px 20px;}
  .footer-grid{grid-template-columns:1fr;gap:28px;}
}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <span><i class="fas fa-phone"></i> +880-1700-000000</span>
  <span><i class="fas fa-envelope"></i> info@uniguide.edu.bd</span>
  <?php if(isLoggedIn()): ?>
  <span><i class="fas fa-user-circle"></i> <?php echo e($_SESSION['uname']??''); ?></span>
  <?php endif; ?>
</div>

<!-- NAVBAR -->
<nav class="navbar">
  <a href="index.php" class="nav-logo"><div class="dot"></div>UNI<span>GUIDE</span>&nbsp;BD</a>
  <div class="nav-links">
    <a href="index.php" class="nav-link <?php if($cur=='index.php')echo'active';?>"><i class="fas fa-home"></i> Home</a>
    <a href="universities.php" class="nav-link <?php if($cur=='universities.php')echo'active';?>"><i class="fas fa-university"></i> Universities</a>
    <a href="merit_calculator.php" class="nav-link <?php if($cur=='merit_calculator.php')echo'active';?>"><i class="fas fa-calculator"></i> Merit Check</a>
    <?php if(isLoggedIn()&&!isAdmin()): ?>
    <a href="apply.php" class="nav-link <?php if($cur=='apply.php')echo'active';?>"><i class="fas fa-file-alt"></i> Apply</a>
    <a href="my_applications.php" class="nav-link <?php if($cur=='my_applications.php')echo'active';?>"><i class="fas fa-list-check"></i> My Applications</a>
    <a href="saved.php" class="nav-link <?php if($cur=='saved.php')echo'active';?>"><i class="fas fa-bookmark"></i> Saved</a>
    <?php endif; ?>
    <?php if(isAdmin()): ?>
    <a href="admin/index.php" class="nav-link"><i class="fas fa-cog"></i> Admin Panel</a>
    <?php endif; ?>
  </div>
  <div class="nav-actions">
    <?php if(isLoggedIn()): ?>
      <span class="nav-user"><i class="fas fa-user-circle" style="color:var(--amber);font-size:1.1rem;"></i> <?php echo e($_SESSION['uname']??'');?></span>
      <a href="logout.php" class="nav-cta nav-cta-outline">Logout</a>
    <?php else: ?>
      <a href="login.php" class="nav-cta nav-cta-outline">Login</a>
      <a href="register.php" class="nav-cta nav-cta-amber">Register Free</a>
    <?php endif; ?>
  </div>
</nav>

<div class="page-wrap">