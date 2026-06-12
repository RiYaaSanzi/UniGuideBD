<?php
/*
 * university_detail.php
 * Uses real DB data only — columns: name, degree_type, total_fee, per_sem_fee,
 * admission_fee, min_ssc, min_hsc, min_aggregate, seats, duration, semesters, total_credits
 * Scholarships: title, description, waiver_pct, min_ssc, min_hsc, applies_to
 * Sessions: session_name, app_start, app_deadline, exam_date, result_date, semester, status
 * Facilities: facility, icon
 */
if (file_exists(__DIR__ . '/config.php'))          require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php')) require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('universities.php');

$uni = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM universities WHERE id=$id LIMIT 1"));
if (!$uni) redirect('universities.php');

$page_title = e($uni['name']);

if (file_exists('includes/header.php'))  require_once 'includes/header.php';
elseif (file_exists('header.php'))       require_once 'header.php';

/* ── Fetch all data ── */
$programs  = mysqli_query($conn, "SELECT * FROM programs          WHERE university_id=$id ORDER BY name");
$schs      = mysqli_query($conn, "SELECT * FROM scholarships      WHERE university_id=$id ORDER BY waiver_pct DESC");
$sessions  = mysqli_query($conn, "SELECT * FROM admission_sessions WHERE university_id=$id ORDER BY app_deadline DESC");
$facs      = mysqli_query($conn, "SELECT * FROM facilities        WHERE university_id=$id ORDER BY facility");

$prog_cnt = $programs  ? mysqli_num_rows($programs)  : 0;
$sch_cnt  = $schs      ? mysqli_num_rows($schs)      : 0;
$sess_cnt = $sessions  ? mysqli_num_rows($sessions)  : 0;
$fac_cnt  = $facs      ? mysqli_num_rows($facs)      : 0;

/* Quick stats */
$min_fee = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MIN(total_fee) mf FROM programs WHERE university_id=$id"))['mf'] ?? 0;
$max_sch = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MAX(waiver_pct) ms FROM scholarships WHERE university_id=$id"))['ms'] ?? 0;
$min_agg = mysqli_fetch_assoc(mysqli_query($conn,"SELECT MIN(min_aggregate) ma FROM programs WHERE university_id=$id"))['ma'] ?? 0;

/* Is saved? */
$is_saved = false;
if (isLoggedIn() && !isAdmin()) {
    $uid = (int)$_SESSION['uid'];
    $sv  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM saved_universities WHERE user_id=$uid AND university_id=$id LIMIT 1"));
    $is_saved = (bool)$sv;
}
?>

<style>
/* ── HERO ── */
.d-hero{background:var(--ink);padding:52px 40px 36px;position:relative;overflow:hidden;}
.d-hero::before{content:'';position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1562774053-701939374585?w=1400&q=80') center/cover no-repeat;opacity:.1;}
.d-hero::after{content:'';position:absolute;inset:0;background:radial-gradient(circle at 80% 50%,rgba(245,197,24,.12),transparent 60%);}
.d-hero-in{max-width:1240px;margin:0 auto;position:relative;z-index:1;}

.uni-logo{width:80px;height:80px;background:rgba(245,197,24,.15);border:2px solid var(--amber);display:flex;align-items:center;justify-content:center;font-family:var(--font-head);font-size:1.3rem;font-weight:900;color:var(--amber);margin-bottom:16px;letter-spacing:2px;}
.d-hero h1{font-family:var(--font-head);font-size:clamp(1.8rem,5vw,2.8rem);font-weight:900;color:white;text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;line-height:1.1;}
.d-meta{display:flex;gap:20px;flex-wrap:wrap;margin-bottom:20px;opacity:.9;font-size:.88rem;}
.d-meta span{display:flex;align-items:center;gap:7px;color:rgba(255,255,255,.8);}
.d-meta i{color:var(--amber);}
.d-meta a{color:var(--amber);text-decoration:none;}
.d-meta a:hover{text-decoration:underline;}
.d-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:20px;}

.d-stats{display:grid;grid-template-columns:repeat(5,1fr);gap:1px;background:rgba(255,255,255,.07);margin-top:32px;}
.ds{padding:18px 14px;background:rgba(255,255,255,.03);text-align:center;}
.ds strong{display:block;font-family:var(--font-head);font-size:1.7rem;font-weight:900;color:var(--amber);margin-bottom:4px;}
.ds span{font-size:.65rem;color:rgba(255,255,255,.5);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}

/* ── TABS ── */
.d-tabs{background:white;border-bottom:1px solid var(--border);position:sticky;top:68px;z-index:50;box-shadow:0 2px 10px rgba(0,0,0,.05);}
.d-tabs-in{max-width:1240px;margin:0 auto;padding:0 40px;display:flex;overflow-x:auto;}
.tab-btn{padding:15px 18px;font-family:var(--font-head);font-size:.8rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-3);border:none;background:transparent;border-bottom:3px solid transparent;cursor:pointer;transition:all .2s;white-space:nowrap;}
.tab-btn:hover{color:var(--ink);}
.tab-btn.active{color:var(--ink);border-bottom-color:var(--amber);}
.tab-pane{display:none;}
.tab-pane.active{display:block;}

/* ── PROGRAM CARD ── */
.prog-card{background:white;border:1px solid var(--border);padding:22px;margin-bottom:14px;display:grid;grid-template-columns:1fr auto;gap:22px;align-items:start;transition:all .25s;}
.prog-card:hover{border-color:var(--amber);box-shadow:var(--shadow);}
.prog-name{font-family:var(--font-head);font-size:1rem;font-weight:900;text-transform:uppercase;margin-bottom:6px;color:var(--ink);}
.prog-deg{display:inline-block;padding:3px 10px;background:rgba(245,197,24,.15);color:var(--amber-dark);font-size:.7rem;font-weight:800;text-transform:uppercase;margin-bottom:8px;}
.prog-metas{display:flex;gap:14px;flex-wrap:wrap;font-size:.76rem;color:var(--ink-3);margin-bottom:10px;}
.prog-metas strong{color:var(--ink);}
.prog-stats-g{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:14px;}
.prog-stat{padding:9px;background:var(--bg);text-align:center;border:1px solid var(--border);}
.prog-stat strong{display:block;font-family:var(--font-head);font-size:.95rem;font-weight:900;color:var(--ink);margin-bottom:2px;}
.prog-stat span{font-size:.6rem;color:var(--ink-3);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.prog-fee-main{font-family:var(--font-head);font-size:1.6rem;font-weight:900;color:var(--ink);margin-bottom:2px;}
.prog-fee-lbl{font-size:.68rem;color:var(--ink-3);text-transform:uppercase;letter-spacing:.5px;margin-bottom:14px;}

/* ── SCHOLARSHIP CARD ── */
.sch-card{background:white;border-left:4px solid var(--amber);padding:18px 20px;margin-bottom:12px;display:grid;grid-template-columns:1fr auto;gap:18px;align-items:center;transition:all .25s;}
.sch-card:hover{box-shadow:var(--shadow);border-left-width:6px;}
.sch-name{font-family:var(--font-head);font-size:.95rem;font-weight:900;text-transform:uppercase;margin-bottom:5px;color:var(--ink);}
.sch-desc{font-size:.8rem;color:var(--ink-3);margin-bottom:10px;line-height:1.5;}
.sch-crit{display:flex;gap:12px;flex-wrap:wrap;font-size:.73rem;}
.sch-crit-it{background:var(--bg);padding:5px 10px;border:1px solid var(--border);}
.sch-crit-it span{display:block;font-size:.58rem;text-transform:uppercase;color:var(--ink-3);margin-bottom:1px;}
.sch-crit-it strong{font-family:var(--font-head);font-size:.88rem;color:var(--ink);}
.sch-pct strong{display:block;font-family:var(--font-head);font-size:2.2rem;font-weight:900;color:var(--amber);line-height:1;}
.sch-pct span{font-size:.65rem;color:var(--ink-3);text-transform:uppercase;font-weight:700;}

/* ── SESSION CARD ── */
.sess-card{background:white;border:1px solid var(--border);padding:18px 22px;margin-bottom:12px;transition:all .25s;}
.sess-card:hover{border-color:var(--amber);box-shadow:var(--shadow);}
.sess-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:10px;}
.sess-name{font-family:var(--font-head);font-size:1rem;font-weight:900;text-transform:uppercase;color:var(--ink);}
.sess-sem{font-size:.76rem;color:var(--ink-3);}
.sess-dates{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;}
.sess-dt{padding:10px;background:var(--bg);border:1px solid var(--border);}
.sess-dt span{display:block;font-size:.58rem;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-3);margin-bottom:4px;}
.sess-dt strong{font-family:var(--font-head);font-size:.88rem;color:var(--ink);}

/* ── FACILITY ── */
.fac-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px;}
.fac-item{display:flex;flex-direction:column;align-items:center;gap:8px;padding:16px;background:white;border:1px solid var(--border);text-align:center;font-size:.83rem;font-weight:700;color:var(--ink);transition:all .25s;cursor:default;}
.fac-item:hover{border-color:var(--amber);background:var(--amber-light);}
.fac-item i{color:var(--amber);font-size:1.5rem;}

/* ── MISC ── */
.sec-head{font-family:var(--font-head);font-size:1.4rem;font-weight:900;text-transform:uppercase;margin-bottom:7px;color:var(--ink);}
.sec-sub{font-size:.85rem;color:var(--ink-3);margin-bottom:20px;}
.empty-box{text-align:center;padding:50px;background:var(--bg);border:1px solid var(--border);}
.empty-box i{font-size:2.5rem;color:var(--border);display:block;margin-bottom:14px;}
.empty-box p{color:var(--ink-3);}

@media(max-width:768px){
  .d-hero{padding:36px 16px 24px;}
  .d-stats{grid-template-columns:repeat(3,1fr);}
  .prog-card{grid-template-columns:1fr;}
  .sch-card{grid-template-columns:1fr;}
  .sess-dates{grid-template-columns:1fr 1fr;}
  .d-tabs-in{padding:0 8px;}
  .tab-btn{padding:13px 12px;font-size:.74rem;}
}
</style>

<!-- HERO -->
<div class="d-hero">
  <div class="d-hero-in">
    <div class="uni-logo"><?php echo e($uni['short_name']);?></div>
    <h1><?php echo e($uni['name']);?></h1>
    <div class="d-meta">
      <?php if($uni['location']): ?><span><i class="fas fa-map-marker-alt"></i><?php echo e($uni['location']);?></span><?php endif;?>
      <?php if($uni['established']): ?><span><i class="fas fa-calendar"></i> Est. <?php echo $uni['established'];?></span><?php endif;?>
      <?php if($uni['phone']): ?><span><i class="fas fa-phone"></i><?php echo e($uni['phone']);?></span><?php endif;?>
      <?php if($uni['email']): ?><span><i class="fas fa-envelope"></i><a href="mailto:<?php echo e($uni['email']);?>"><?php echo e($uni['email']);?></a></span><?php endif;?>
      <?php if($uni['website']): ?><span><i class="fas fa-globe"></i><a href="<?php echo e($uni['website']);?>" target="_blank"><?php echo e($uni['website']);?></a></span><?php endif;?>
      <?php if($uni['ugc_approved']): ?><span style="background:rgba(245,197,24,.2);padding:3px 10px;"><i class="fas fa-check-circle"></i> UGC Approved</span><?php endif;?>
    </div>
    <div class="d-actions">
      <?php if(isLoggedIn()&&!isAdmin()): ?>
      <a href="apply.php?uni=<?php echo $id;?>" class="btn btn-amber btn-lg"><i class="fas fa-paper-plane"></i> Apply Now</a>
      <?php if(!$is_saved): ?>
      <a href="save_action.php?uni=<?php echo $id;?>" class="btn btn-outline-amber"><i class="fas fa-bookmark"></i> Save</a>
      <?php else: ?>
      <span class="btn btn-ghost"><i class="fas fa-bookmark" style="color:var(--amber-dark);"></i> Saved</span>
      <?php endif; ?>
      <?php else: ?>
      <a href="login.php" class="btn btn-amber"><i class="fas fa-sign-in-alt"></i> Login to Apply</a>
      <?php endif; ?>
      <a href="merit_calculator.php?uni=<?php echo $id;?>" class="btn btn-ghost"><i class="fas fa-calculator"></i> Check Eligibility</a>
    </div>
    <div class="d-stats">
      <div class="ds"><strong><?php echo $prog_cnt;?></strong><span>Programs</span></div>
      <div class="ds"><strong><?php echo $max_sch?$max_sch.'%':'—';?></strong><span>Max Scholarship</span></div>
      <div class="ds"><strong><?php echo $min_fee?'৳'.number_format($min_fee):'—';?></strong><span>Min Total Fee</span></div>
      <div class="ds"><strong><?php echo $min_agg?number_format($min_agg,1):'—';?></strong><span>Min Aggregate</span></div>
      <div class="ds"><strong><?php echo $sess_cnt;?></strong><span>Adm. Sessions</span></div>
    </div>
  </div>
</div>

<!-- TABS -->
<div class="d-tabs">
  <div class="d-tabs-in">
    <button class="tab-btn active" onclick="showTab('overview',this)"><i class="fas fa-info-circle"></i> Overview</button>
    <button class="tab-btn" onclick="showTab('programs',this)"><i class="fas fa-book"></i> Programs & Fees</button>
    <button class="tab-btn" onclick="showTab('scholarships',this)"><i class="fas fa-award"></i> Scholarships</button>
    <button class="tab-btn" onclick="showTab('admission',this)"><i class="fas fa-calendar-alt"></i> Admission</button>
    <button class="tab-btn" onclick="showTab('facilities',this)"><i class="fas fa-building"></i> Facilities</button>
  </div>
</div>

<div class="container section-sm">

  <!-- OVERVIEW -->
  <div class="tab-pane active" id="pane-overview">
    <div class="card mb3">
      <div class="card-head"><h3><i class="fas fa-building" style="color:var(--amber-dark);"></i> About <?php echo e(explode(' ',$uni['name'])[0]);?></h3></div>
      <div class="card-body">
        <p style="line-height:1.8;color:var(--ink-2);margin-bottom:18px;"><?php echo nl2br(e($uni['description']??'No description available.'));?></p>
        <div class="grid2">
          <?php if($uni['address']): ?>
          <div style="background:var(--bg);padding:14px;border:1px solid var(--border);">
            <div style="font-size:.68rem;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-3);margin-bottom:5px;"><i class="fas fa-map" style="color:var(--amber-dark);"></i> Address</div>
            <div style="font-weight:700;"><?php echo e($uni['address']);?></div>
          </div>
          <?php endif;?>
          <?php if($uni['email']): ?>
          <div style="background:var(--bg);padding:14px;border:1px solid var(--border);">
            <div style="font-size:.68rem;font-weight:900;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-3);margin-bottom:5px;"><i class="fas fa-envelope" style="color:var(--amber-dark);"></i> Email</div>
            <div style="font-weight:700;"><a href="mailto:<?php echo e($uni['email']);?>" style="color:var(--amber-dark);"><?php echo e($uni['email']);?></a></div>
          </div>
          <?php endif;?>
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h3><i class="fas fa-chart-bar" style="color:var(--amber-dark);"></i> Quick Stats</h3></div>
      <div class="card-body">
        <div class="grid4">
          <div style="text-align:center;padding:14px;background:var(--bg);border:1px solid var(--border);"><div style="font-family:var(--font-head);font-size:1.5rem;font-weight:900;"><?php echo $prog_cnt;?></div><div style="font-size:.68rem;color:var(--ink-3);text-transform:uppercase;font-weight:700;">Programs</div></div>
          <div style="text-align:center;padding:14px;background:var(--bg);border:1px solid var(--border);"><div style="font-family:var(--font-head);font-size:1.5rem;font-weight:900;"><?php echo $max_sch?$max_sch.'%':'0%';?></div><div style="font-size:.68rem;color:var(--ink-3);text-transform:uppercase;font-weight:700;">Max Scholarship</div></div>
          <div style="text-align:center;padding:14px;background:var(--bg);border:1px solid var(--border);"><div style="font-family:var(--font-head);font-size:1.5rem;font-weight:900;"><?php echo $min_fee?'৳'.number_format($min_fee):'—';?></div><div style="font-size:.68rem;color:var(--ink-3);text-transform:uppercase;font-weight:700;">Min Total Fee</div></div>
          <div style="text-align:center;padding:14px;background:var(--bg);border:1px solid var(--border);"><div style="font-family:var(--font-head);font-size:1.5rem;font-weight:900;"><?php echo $min_agg?number_format($min_agg,1):'—';?></div><div style="font-size:.68rem;color:var(--ink-3);text-transform:uppercase;font-weight:700;">Min Aggregate</div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- PROGRAMS & FEES -->
  <div class="tab-pane" id="pane-programs">
    <div class="sec-head">Programs & Fee Structure</div>
    <div class="sec-sub">Detailed tuition, admission fee and eligibility criteria</div>
    <?php if($prog_cnt===0): ?>
    <div class="empty-box"><i class="fas fa-book"></i><p>No programs added yet.</p></div>
    <?php else: mysqli_data_seek($programs,0); while($p=mysqli_fetch_assoc($programs)): ?>
    <div class="prog-card">
      <div>
        <div><span class="prog-deg"><?php echo e($p['degree_type']);?> — <?php echo $p['duration'];?> Yrs</span></div>
        <div class="prog-name"><?php echo e($p['name']);?></div>
        <div class="prog-metas">
          <span>Semesters: <strong><?php echo $p['semesters'];?></strong></span>
          <span>Credits: <strong><?php echo $p['total_credits'];?></strong></span>
          <span>Seats: <strong><?php echo $p['seats'];?></strong></span>
        </div>
        <!-- Eligibility Criteria -->
        <div style="background:var(--bg);border:1px solid var(--border);padding:12px;margin-bottom:12px;">
          <div style="font-size:.64rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;color:var(--ink-3);margin-bottom:8px;"><i class="fas fa-check-circle" style="color:var(--amber-dark);"></i> Eligibility Criteria</div>
          <div class="prog-stats-g">
            <div class="prog-stat"><strong><?php echo $p['min_ssc'];?></strong><span>Min SSC GPA</span></div>
            <div class="prog-stat"><strong><?php echo $p['min_hsc'];?></strong><span>Min HSC GPA</span></div>
            <div class="prog-stat"><strong><?php echo $p['min_aggregate'];?></strong><span>Min Aggregate</span></div>
          </div>
        </div>
        <?php if(isLoggedIn()&&!isAdmin()): ?>
        <a href="apply.php?uni=<?php echo $id;?>&prog=<?php echo $p['id'];?>" class="btn btn-amber btn-sm"><i class="fas fa-paper-plane"></i> Apply for This Program</a>
        <?php endif;?>
      </div>
      <div style="text-align:right;min-width:160px;">
        <div class="prog-fee-main">৳<?php echo number_format($p['total_fee']);?></div>
        <div class="prog-fee-lbl">Total Fee</div>
        <div class="prog-stats-g" style="grid-template-columns:1fr;gap:6px;margin-top:8px;">
          <div class="prog-stat"><strong>৳<?php echo number_format($p['per_sem_fee']);?></strong><span>Per Semester</span></div>
          <div class="prog-stat"><strong>৳<?php echo number_format($p['admission_fee']);?></strong><span>Admission Fee</span></div>
        </div>
      </div>
    </div>
    <?php endwhile; endif;?>
  </div>

  <!-- SCHOLARSHIPS -->
  <div class="tab-pane" id="pane-scholarships">
    <div class="sec-head">Scholarships & Waivers</div>
    <div class="sec-sub">Based on SSC and HSC results — all amounts are tuition fee waivers</div>
    <?php if($sch_cnt===0): ?>
    <div class="empty-box"><i class="fas fa-award"></i><p>No scholarships added yet.</p></div>
    <?php else: mysqli_data_seek($schs,0); while($s=mysqli_fetch_assoc($schs)): ?>
    <div class="sch-card">
      <div>
        <div class="sch-name"><?php echo e($s['title']);?></div>
        <div class="sch-desc"><?php echo e($s['description']);?></div>
        <div class="sch-crit">
          <div class="sch-crit-it"><span>Min SSC GPA</span><strong><?php echo $s['min_ssc'];?></strong></div>
          <div class="sch-crit-it"><span>Min HSC GPA</span><strong><?php echo $s['min_hsc'];?></strong></div>
          <div class="sch-crit-it"><span>Applies To</span><strong><?php echo e($s['applies_to']);?></strong></div>
        </div>
      </div>
      <div class="sch-pct"><strong><?php echo $s['waiver_pct'];?>%</strong><span>Waiver</span></div>
    </div>
    <?php endwhile; endif;?>
  </div>

  <!-- ADMISSION SESSIONS -->
  <div class="tab-pane" id="pane-admission">
    <div class="sec-head">Admission Sessions</div>
    <div class="sec-sub">Application deadlines, exam dates and result announcements</div>
    <?php if($sess_cnt===0): ?>
    <div class="empty-box"><i class="fas fa-calendar-alt"></i><p>No sessions available. Check back soon.</p></div>
    <?php else: mysqli_data_seek($sessions,0); while($s=mysqli_fetch_assoc($sessions)): ?>
    <div class="sess-card">
      <div class="sess-head">
        <div>
          <div class="sess-name"><?php echo e($s['session_name']);?></div>
          <div class="sess-sem"><?php echo e($s['semester']);?></div>
        </div>
        <?php echo statusBadge($s['status']);?>
      </div>
      <div class="sess-dates">
        <div class="sess-dt"><span><i class="fas fa-calendar-check"></i> App Start</span><strong><?php echo $s['app_start']?date('d M Y',strtotime($s['app_start'])):'TBA';?></strong></div>
        <div class="sess-dt"><span><i class="fas fa-hourglass-end"></i> Deadline</span><strong style="color:var(--danger);"><?php echo $s['app_deadline']?date('d M Y',strtotime($s['app_deadline'])):'TBA';?></strong></div>
        <div class="sess-dt"><span><i class="fas fa-pen-alt"></i> Exam Date</span><strong><?php echo $s['exam_date']?date('d M Y',strtotime($s['exam_date'])):'TBA';?></strong></div>
        <div class="sess-dt"><span><i class="fas fa-file-contract"></i> Result</span><strong><?php echo $s['result_date']?date('d M Y',strtotime($s['result_date'])):'TBA';?></strong></div>
      </div>
      <?php if(in_array($s['status'],['upcoming','ongoing'])&&isLoggedIn()&&!isAdmin()): ?>
      <div style="margin-top:12px;"><a href="apply.php?uni=<?php echo $id;?>" class="btn btn-amber btn-sm"><i class="fas fa-paper-plane"></i> Apply for This Session</a></div>
      <?php endif;?>
    </div>
    <?php endwhile; endif;?>
  </div>

  <!-- FACILITIES -->
  <div class="tab-pane" id="pane-facilities">
    <div class="sec-head">Campus Facilities</div>
    <div class="sec-sub"><?php echo $fac_cnt;?> facilities available on campus</div>
    <?php if($fac_cnt===0): ?>
    <div class="empty-box"><i class="fas fa-building"></i><p>No facilities listed yet.</p></div>
    <?php else: ?>
    <div class="fac-grid">
      <?php mysqli_data_seek($facs,0); while($f=mysqli_fetch_assoc($facs)): ?>
      <div class="fac-item"><i class="fas <?php echo e($f['icon']);?>"></i><span><?php echo e($f['facility']);?></span></div>
      <?php endwhile;?>
    </div>
    <?php endif;?>
  </div>

</div><!-- /.container -->

<script>
function showTab(name,btn){
  document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  const pane=document.getElementById('pane-'+name);
  if(pane) pane.classList.add('active');
  if(btn)  btn.classList.add('active');
  setTimeout(()=>{window.scrollTo({top:document.querySelector('.d-tabs').offsetTop-60,behavior:'smooth'});},80);
}
// Open tab from URL hash
const hash=window.location.hash.replace('#','');
if(hash){const b=document.querySelector(`.tab-btn[onclick*="${hash}"]`);if(b)b.click();}
</script>

<?php
if (file_exists('includes/footer.php'))  require_once 'includes/footer.php';
elseif (file_exists('footer.php'))       require_once 'footer.php';
?>