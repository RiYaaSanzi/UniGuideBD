<?php
/*
  merit_calculator.php — 100% correct
  Uses: programs.name, programs.degree_type, programs.min_ssc, programs.min_hsc,
        programs.min_aggregate, programs.total_fee
        scholarships.waiver_pct, scholarships.min_ssc, scholarships.min_hsc, scholarships.title
        universities.district, universities.location, universities.name
  Formula: calcAgg(ssc, hsc) = (ssc*2) + (hsc*2)  — same as config.php
*/
if (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
elseif (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
else die('config.php not found');

$page_title = "Merit Calculator";

if (file_exists(__DIR__ . '/includes/header.php'))
    require_once __DIR__ . '/includes/header.php';
elseif (file_exists(__DIR__ . '/header.php'))
    require_once __DIR__ . '/header.php';

/* ---- Inputs ---- */
$ssc      = isset($_GET['ssc'])      ? max(0, min(5, (float)$_GET['ssc']))  : 0;
$hsc      = isset($_GET['hsc'])      ? max(0, min(5, (float)$_GET['hsc']))  : 0;
$degree   = isset($_GET['degree'])   ? san($conn, $_GET['degree'])           : '';
$district = isset($_GET['district']) ? san($conn, $_GET['district'])         : '';
$done     = ($ssc > 0 && $hsc > 0);
$aggregate = $done ? calcAgg($ssc, $hsc) : 0;   // (ssc*2)+(hsc*2)

/* ---- Check whether degree_type column actually exists (safety for old DBs) ---- */
$has_degree_col = false;
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM programs LIKE 'degree_type'");
if ($col_check && mysqli_num_rows($col_check) > 0) {
    $has_degree_col = true;
}

/* Only apply degree filter if column exists AND value is given */
$deg_cond  = ($degree && $has_degree_col) ? "AND p.degree_type = '$degree'" : '';
$dist_cond = $district ? "AND u.district = '$district'" : '';

/* ---- Districts for dropdown ---- */
$dist_res = mysqli_query($conn,
    "SELECT DISTINCT district FROM universities
     WHERE district IS NOT NULL AND district != '' ORDER BY district");
?>
<style>
/* ===== HERO ===== */
.calc-hero{background:linear-gradient(135deg,var(--ink) 0%,#0f0f1e 100%);padding:70px 40px;position:relative;overflow:hidden;}
.calc-hero::before{content:'';position:absolute;inset:0;background:url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1400&q=80') center/cover no-repeat;opacity:.08;}
.calc-inner{max-width:1240px;margin:0 auto;position:relative;z-index:1;}
.calc-card{background:white;padding:38px;max-width:680px;margin:0 auto;box-shadow:var(--shadow-lg);color:#333;border-radius:var(--radius-lg);}
.calc-card h2{font-family:var(--font-head);font-size:1.8rem;text-transform:uppercase;text-align:center;margin-bottom:6px;color:var(--ink);}
.calc-card>p{text-align:center;color:var(--ink-3);margin-bottom:24px;font-size:.92rem;}

/* ===== GPA INPUTS ===== */
.gpa-grp{margin-bottom:14px;}
.gpa-grp label{font-family:var(--font-head);font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:1.5px;color:var(--ink-3);display:block;margin-bottom:5px;}
.gpa-grp input{border:2px solid var(--border);border-radius:var(--radius);padding:13px;font-family:var(--font-head);font-size:1.2rem;font-weight:700;color:var(--amber-dark);text-align:center;width:100%;outline:none;transition:border-color .2s;background:var(--bg);}
.gpa-grp input:focus{border-color:var(--amber);background:white;box-shadow:0 0 0 3px rgba(245,197,24,.12);}
.gpa-grp select{border:2px solid var(--border);border-radius:var(--radius);padding:12px;font-family:var(--font-body);font-size:.9rem;color:var(--ink);width:100%;outline:none;background:var(--bg);transition:border-color .2s;}
.gpa-grp select:focus{border-color:var(--amber);background:white;}

/* ===== AGGREGATE BOX ===== */
.agg-box{background:var(--ink);border-radius:var(--radius-lg);padding:26px;text-align:center;margin-bottom:28px;color:white;}
.agg-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;}
.agg-stat{background:rgba(255,255,255,.08);border-radius:10px;padding:14px;text-align:center;}
.agg-stat.hi{background:var(--amber);}
.agg-num{font-family:var(--font-head);font-size:1.8rem;font-weight:900;color:var(--amber);margin-bottom:3px;}
.agg-stat.hi .agg-num{color:var(--ink);}
.agg-lbl{font-size:.66rem;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:.5px;font-weight:700;}
.agg-stat.hi .agg-lbl{color:rgba(0,0,0,.55);}
.formula-txt{margin-top:10px;font-size:.76rem;opacity:.45;}
.sch-info-box{margin-top:13px;padding:12px 14px;background:rgba(245,197,24,.15);border:1px solid rgba(245,197,24,.3);border-radius:8px;}
.sch-info-ttl{font-weight:800;color:var(--amber);margin-bottom:6px;font-family:var(--font-head);font-size:.88rem;}
.sch-it{font-size:.81rem;color:rgba(255,255,255,.72);margin-bottom:3px;}
.sch-it strong{color:var(--amber);}

/* ===== ELIGIBLE CARDS ===== */
.eligi-card{background:white;border:1px solid var(--border);overflow:hidden;margin-bottom:14px;transition:all .25s;border-radius:var(--radius-lg);}
.eligi-card:hover{box-shadow:var(--shadow-lg);border-color:var(--amber);}
.eligi-head{padding:14px 20px;background:var(--bg);border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;}
.eligi-name{font-family:var(--font-head);font-size:1rem;text-transform:uppercase;font-weight:900;color:var(--ink);margin-bottom:3px;}
.eligi-loc{font-size:.76rem;color:var(--ink-3);}
.eligi-loc i{color:var(--amber-dark);margin-right:3px;}
.eligi-acts{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.sch-badge{display:inline-flex;align-items:center;gap:5px;padding:4px 11px;border:1px solid rgba(245,197,24,.3);background:var(--amber-light);color:#78350f;font-size:.72rem;font-weight:800;border-radius:50px;}
.eligi-body{padding:0 20px;}
.prog-row{display:flex;align-items:center;justify-content:space-between;padding:11px 0;border-bottom:1px solid var(--border);gap:10px;flex-wrap:wrap;}
.prog-row:last-child{border-bottom:none;}
.prog-left{flex:1;}
.prog-deg{display:inline-block;padding:3px 8px;background:rgba(245,197,24,.15);color:var(--amber-dark);font-size:.68rem;font-weight:700;text-transform:uppercase;margin-right:7px;border-radius:4px;}
.prog-nm{font-size:.88rem;font-weight:700;color:var(--ink);}
.prog-meta{font-size:.74rem;color:var(--ink-3);margin-left:6px;}
.prog-right{display:flex;align-items:center;gap:12px;flex-shrink:0;}
.prog-fee{font-weight:800;font-size:.88rem;color:var(--ink);white-space:nowrap;}
.eligi-ok{color:var(--success);font-size:.8rem;font-weight:800;display:flex;align-items:center;gap:4px;white-space:nowrap;}

/* ===== NOT ELIGIBLE SECTION ===== */
.not-eligi-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:40px;}
.not-eligi-chip{display:flex;align-items:center;gap:8px;background:white;border:1px solid var(--border);border-radius:var(--radius);padding:10px 14px;font-size:.85rem;font-weight:700;color:var(--ink-2);text-decoration:none;transition:border-color .2s;}
.not-eligi-chip:hover{border-color:var(--amber);}
.chip-code{font-family:var(--font-head);font-size:.78rem;color:var(--amber-dark);}

@media(max-width:768px){
  .calc-hero{padding:40px 16px;}
  .calc-card{padding:22px;}
  .agg-stats{grid-template-columns:1fr;}
  .eligi-head{flex-direction:column;}
  .prog-row{flex-direction:column;align-items:flex-start;}
  .prog-right{width:100%;}
}
</style>

<!-- ===== CALCULATOR FORM ===== -->
<div class="calc-hero">
  <div class="calc-inner">
    <div class="calc-card">
      <h2><i class="fas fa-calculator"></i> Merit Calculator</h2>
      <p>Enter your SSC &amp; HSC GPA to instantly see eligible universities and programs</p>
      <form action="merit_calculator.php" method="GET">
        <div class="frow g2">
          <div class="gpa-grp">
            <label><i class="fas fa-graduation-cap"></i> SSC GPA (out of 5.00)</label>
            <input type="number" name="ssc" step="0.01" min="1" max="5"
                   value="<?php echo $ssc ?: ''; ?>" placeholder="e.g. 4.75" required>
          </div>
          <div class="gpa-grp">
            <label><i class="fas fa-graduation-cap"></i> HSC GPA (out of 5.00)</label>
            <input type="number" name="hsc" step="0.01" min="1" max="5"
                   value="<?php echo $hsc ?: ''; ?>" placeholder="e.g. 4.50" required>
          </div>
        </div>
        <div class="frow g2" style="margin-top:12px;">
          <div class="gpa-grp">
            <label><i class="fas fa-book"></i> Degree Type (Optional)</label>
            <select name="degree">
              <option value="">Any Program</option>
              <?php
              /* Show degree_type filter only if column exists */
              if ($has_degree_col) {
                  $dtypes = ['BSc','BA','BBA','B.Arch','LLB','MBBS','BPharm','BDS','Other'];
                  foreach ($dtypes as $dt) {
                      $sel = ($degree === $dt) ? 'selected' : '';
                      echo "<option value=\"$dt\" $sel>$dt</option>";
                  }
              }
              ?>
            </select>
          </div>
          <div class="gpa-grp">
            <label><i class="fas fa-map-marker-alt"></i> District (Optional)</label>
            <select name="district">
              <option value="">Any District</option>
              <?php
              if ($dist_res) {
                  while ($d = mysqli_fetch_assoc($dist_res)) {
                      $sel = ($district === $d['district']) ? 'selected' : '';
                      echo '<option value="' . e($d['district']) . "\" $sel>" . e($d['district']) . '</option>';
                  }
              }
              ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-amber btn-lg"
                style="width:100%;justify-content:center;margin-top:12px;">
          <i class="fas fa-calculator"></i> Calculate &amp; Find Universities
        </button>
      </form>
    </div>
  </div>
</div>

<!-- ===== RESULTS ===== -->
<?php if ($done): ?>
<div class="container section-sm">

  <!-- AGGREGATE DISPLAY -->
  <div class="agg-box" style="max-width:680px;margin:0 auto 32px;">
    <div class="agg-stats">
      <div class="agg-stat">
        <div class="agg-num"><?php echo number_format($ssc, 2); ?></div>
        <div class="agg-lbl">SSC GPA</div>
      </div>
      <div class="agg-stat">
        <div class="agg-num"><?php echo number_format($hsc, 2); ?></div>
        <div class="agg-lbl">HSC GPA</div>
      </div>
      <div class="agg-stat hi">
        <div class="agg-num"><?php echo number_format($aggregate, 2); ?></div>
        <div class="agg-lbl">Your Aggregate</div>
      </div>
    </div>
    <div class="formula-txt">
      Formula: (SSC &times; 2) + (HSC &times; 2) = <?php echo number_format($aggregate, 2); ?>
    </div>

    <?php
    /* Scholarships the student qualifies for — using correct column: waiver_pct */
    $sq = mysqli_query($conn,
        "SELECT s.waiver_pct, s.title, u.name AS un
         FROM scholarships s
         JOIN universities u ON u.id = s.university_id
         WHERE s.min_ssc <= $ssc AND s.min_hsc <= $hsc
         ORDER BY s.waiver_pct DESC LIMIT 5");
    if ($sq && mysqli_num_rows($sq) > 0) {
        $scount = mysqli_num_rows($sq);
        echo "<div class='sch-info-box'>";
        echo "<div class='sch-info-ttl'><i class='fas fa-award'></i> You qualify for {$scount} scholarship(s)!</div>";
        while ($sch = mysqli_fetch_assoc($sq)) {
            echo "<div class='sch-it'>• " . e($sch['un']) . " — "
               . "<strong>" . $sch['waiver_pct'] . "% waiver</strong>"
               . " (" . e($sch['title']) . ")</div>";
        }
        echo "</div>";
    }
    ?>
  </div>

  <!-- ELIGIBLE UNIVERSITIES -->
  <?php
  /*
     Find universities that have at least one program where:
       min_ssc <= entered SSC
       min_hsc <= entered HSC
       min_aggregate <= calculated aggregate
     Also apply optional degree_type and district filters.
     Uses correct column names from config.php schema.
  */
  $eq = mysqli_query($conn,
      "SELECT DISTINCT u.*
       FROM universities u
       JOIN programs p ON p.university_id = u.id
       WHERE p.min_ssc       <= $ssc
         AND p.min_hsc       <= $hsc
         AND p.min_aggregate <= $aggregate
         $deg_cond
         $dist_cond
       ORDER BY u.name");
  $ec = ($eq) ? mysqli_num_rows($eq) : 0;
  ?>

  <div style="margin-bottom:20px;">
    <h2 style="font-family:var(--font-head);font-size:1.8rem;text-transform:uppercase;margin-bottom:6px;">
      <span style="color:var(--success);">✓ Eligible Universities</span>
      <span style="font-size:1rem;font-weight:400;font-family:var(--font-body);color:var(--ink-3);">
        (<?php echo $ec; ?> found)
      </span>
    </h2>
    <p class="text-muted">You meet the minimum GPA and aggregate requirements for these universities and programs</p>
  </div>

  <?php if ($ec === 0): ?>
  <div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    No universities found for your GPA with the selected filters.
    Try removing the degree type or district filter.
  </div>
  <?php else:
      while ($uni = mysqli_fetch_assoc($eq)):

          /* Programs at this university the student is eligible for */
          $pq = mysqli_query($conn,
              "SELECT p.id, p.name, p.degree_type, p.total_fee,
                      p.min_aggregate, p.min_ssc, p.min_hsc
               FROM programs p
               WHERE p.university_id = {$uni['id']}
                 AND p.min_ssc       <= $ssc
                 AND p.min_hsc       <= $hsc
                 AND p.min_aggregate <= $aggregate
                 $deg_cond
               ORDER BY p.name");

          /* Best scholarship for this student at this university */
          $bsch = mysqli_fetch_assoc(mysqli_query($conn,
              "SELECT waiver_pct, title FROM scholarships
               WHERE university_id = {$uni['id']}
                 AND min_ssc <= $ssc AND min_hsc <= $hsc
               ORDER BY waiver_pct DESC LIMIT 1"));
  ?>
  <div class="eligi-card">
    <div class="eligi-head">
      <div>
        <div class="eligi-name"><?php echo e($uni['name']); ?></div>
        <div class="eligi-loc">
          <i class="fas fa-map-marker-alt"></i><?php echo e($uni['location']); ?>
        </div>
      </div>
      <div class="eligi-acts">
        <?php if ($bsch && $bsch['waiver_pct']): ?>
        <span class="sch-badge">
          <i class="fas fa-award"></i> Up to <?php echo $bsch['waiver_pct']; ?>% Scholarship
        </span>
        <?php endif; ?>
        <a href="university_detail.php?id=<?php echo $uni['id']; ?>"
           class="btn btn-dark btn-sm"><i class="fas fa-eye"></i> View</a>
        <?php if (isLoggedIn() && !isAdmin()): ?>
        <a href="apply.php?uni=<?php echo $uni['id']; ?>"
           class="btn btn-amber btn-sm"><i class="fas fa-file-alt"></i> Apply</a>
        <?php elseif (!isLoggedIn()): ?>
        <a href="login.php" class="btn btn-amber btn-sm">
          <i class="fas fa-sign-in-alt"></i> Login to Apply</a>
        <?php endif; ?>
      </div>
    </div><!-- /.eligi-head -->

    <div class="eligi-body">
      <?php
      if (!$pq || mysqli_num_rows($pq) === 0) {
          echo '<div style="padding:12px 0;font-size:.85rem;color:var(--ink-3);">No matching programs found.</div>';
      } else {
          while ($p = mysqli_fetch_assoc($pq)):
      ?>
      <div class="prog-row">
        <div class="prog-left">
          <?php if ($has_degree_col && $p['degree_type']): ?>
          <span class="prog-deg"><?php echo e($p['degree_type']); ?></span>
          <?php endif; ?>
          <span class="prog-nm"><?php echo e($p['name']); ?></span>
          <span class="prog-meta">
            Min Agg: <?php echo $p['min_aggregate']; ?>&nbsp;|&nbsp;
            SSC: <?php echo $p['min_ssc']; ?>&nbsp;|&nbsp;
            HSC: <?php echo $p['min_hsc']; ?>
          </span>
        </div>
        <div class="prog-right">
          <span class="prog-fee">
            <?php echo $p['total_fee'] ? '৳' . number_format($p['total_fee']) : 'N/A'; ?>
          </span>
          <span class="eligi-ok"><i class="fas fa-check-circle"></i> Eligible</span>
        </div>
      </div>
      <?php
          endwhile;
      }
      ?>
    </div><!-- /.eligi-body -->
  </div><!-- /.eligi-card -->
  <?php
      endwhile;
  endif;
  ?>

  <!-- NOT ELIGIBLE SECTION -->
  <?php
  $nq = mysqli_query($conn,
      "SELECT DISTINCT u.id, u.name, u.short_name, u.location
       FROM universities u
       JOIN programs p ON p.university_id = u.id
       WHERE 1=1 $dist_cond $deg_cond
         AND u.id NOT IN (
           SELECT DISTINCT p2.university_id FROM programs p2
           WHERE p2.min_ssc       <= $ssc
             AND p2.min_hsc       <= $hsc
             AND p2.min_aggregate <= $aggregate
             $deg_cond
         )
       ORDER BY u.name LIMIT 8");
  $nc = ($nq) ? mysqli_num_rows($nq) : 0;
  if ($nc > 0):
  ?>
  <h2 style="font-family:var(--font-head);font-size:1.4rem;text-transform:uppercase;margin:36px 0 8px;">
    <span style="color:var(--danger);">✗ Currently Not Eligible</span>
    <span style="font-size:.9rem;font-weight:400;font-family:var(--font-body);color:var(--ink-3);">
      (<?php echo $nc; ?> universities)
    </span>
  </h2>
  <p class="text-muted mb2">Improve your aggregate to qualify for these universities</p>
  <div class="not-eligi-chips">
    <?php while ($u = mysqli_fetch_assoc($nq)): ?>
    <a href="university_detail.php?id=<?php echo $u['id']; ?>" class="not-eligi-chip">
      <span class="chip-code"><?php echo e($u['short_name']); ?></span>
      <?php echo e(substr($u['name'], 0, 30)); ?>
    </a>
    <?php endwhile; ?>
  </div>
  <?php endif; ?>

</div><!-- /.container -->
<?php endif; /* $done */ ?>

<?php
if (file_exists(__DIR__ . '/includes/footer.php'))
    require_once __DIR__ . '/includes/footer.php';
elseif (file_exists(__DIR__ . '/footer.php'))
    require_once __DIR__ . '/footer.php';
?>