<?php
/*
 * saved.php — Fixed
 * Remove link passes ?remove=university_id  (matches save_action.php ?remove handler)
 * GROUP BY includes all non-aggregate columns to avoid SQL_MODE issues
 */
if (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

if (!isLoggedIn()) redirect('login.php');
$uid = (int)$_SESSION['uid'];
$page_title = "Saved Universities";

if (file_exists('includes/header.php'))  require_once 'includes/header.php';
elseif (file_exists('header.php'))       require_once 'header.php';

$saved = mysqli_query($conn,
    "SELECT su.id AS save_id, su.saved_at,
            u.id, u.name, u.short_name, u.location, u.district,
            u.website, u.established, u.ugc_approved,
            COUNT(DISTINCT p.id)  AS prog_count,
            MIN(p.total_fee)      AS min_fee,
            MAX(s.waiver_pct)     AS max_sch
     FROM saved_universities su
     JOIN universities u ON u.id = su.university_id
     LEFT JOIN programs p    ON p.university_id = u.id
     LEFT JOIN scholarships s ON s.university_id = u.id
     WHERE su.user_id = $uid
     GROUP BY su.id, su.saved_at,
              u.id, u.name, u.short_name, u.location, u.district,
              u.website, u.established, u.ugc_approved
     ORDER BY su.saved_at DESC"
);
$count = $saved ? mysqli_num_rows($saved) : 0;
?>
<style>
.saved-card{background:white;border-radius:var(--radius-lg);border:1px solid var(--border);margin-bottom:14px;overflow:hidden;transition:all .3s;}
.saved-card:hover{box-shadow:var(--shadow-lg);border-color:var(--amber);transform:translateX(4px);}
.saved-card-inner{display:flex;align-items:stretch;}
.saved-logo{width:88px;flex-shrink:0;background:var(--ink);display:flex;align-items:center;justify-content:center;}
.saved-logo-txt{font-family:var(--font-head);font-size:.84rem;font-weight:700;color:var(--amber);background:rgba(245,197,24,.12);border:1.5px solid rgba(245,197,24,.3);padding:9px 7px;text-align:center;word-break:break-word;max-width:70px;}
.saved-body{flex:1;padding:15px 18px;}
.saved-name{font-family:var(--font-head);font-size:1rem;font-weight:900;text-transform:uppercase;margin-bottom:4px;}
.saved-loc{font-size:.77rem;color:var(--ink-3);margin-bottom:7px;display:flex;align-items:center;gap:4px;}
.saved-loc i{color:var(--amber-dark);}
.saved-meta{display:flex;gap:14px;flex-wrap:wrap;font-size:.76rem;color:var(--ink-3);}
.saved-meta strong{color:var(--ink);font-weight:700;}
.saved-actions{padding:0 14px;display:flex;flex-direction:column;gap:7px;align-items:flex-end;justify-content:center;flex-shrink:0;}
@media(max-width:600px){
  .saved-card-inner{flex-direction:column;}
  .saved-logo{width:100%;min-height:48px;}
  .saved-actions{flex-direction:row;flex-wrap:wrap;justify-content:flex-start;padding:10px 14px;}
}
</style>

<div class="container section-sm">
  <div class="flex-bc mb3">
    <h1 style="font-family:var(--font-head);font-size:1.7rem;font-weight:900;text-transform:uppercase;">
      Saved <span style="color:var(--amber-dark);">Universities</span>
    </h1>
    <a href="universities.php" class="btn btn-outline btn-sm"><i class="fas fa-plus"></i> Add More</a>
  </div>

  <?php if(isset($_GET['saved'])): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> University saved!</div><?php endif;?>
  <?php if(isset($_GET['removed'])): ?><div class="alert alert-info"><i class="fas fa-info-circle"></i> Removed from saved list.</div><?php endif;?>

  <?php if($count===0): ?>
  <div style="text-align:center;padding:80px 20px;background:white;border:1px solid var(--border);">
    <i class="fas fa-bookmark" style="font-size:3.5rem;color:var(--border);display:block;margin-bottom:16px;"></i>
    <h3 style="font-family:var(--font-head);font-size:1.4rem;text-transform:uppercase;margin-bottom:8px;">No Saved Universities</h3>
    <p class="text-muted mb3">Browse universities and bookmark your favourites.</p>
    <a href="universities.php" class="btn btn-amber"><i class="fas fa-university"></i> Browse Universities</a>
  </div>
  <?php else: ?>
  <p class="text-muted mb3"><?php echo $count;?> bookmarked <?php echo $count===1?'university':'universities';?></p>

  <?php while($s=mysqli_fetch_assoc($saved)): ?>
  <div class="saved-card">
    <div class="saved-card-inner">
      <div class="saved-logo"><div class="saved-logo-txt"><?php echo e($s['short_name']);?></div></div>
      <div class="saved-body">
        <div class="saved-name"><?php echo e($s['name']);?></div>
        <div class="saved-loc"><i class="fas fa-map-marker-alt"></i><?php echo e($s['location']);?></div>
        <div class="saved-meta">
          <span><strong><?php echo $s['prog_count'];?></strong> Programs</span>
          <?php if($s['max_sch']): ?><span><strong><?php echo $s['max_sch'];?>%</strong> Max Scholarship</span><?php endif;?>
          <?php if($s['min_fee']): ?><span>From <strong>৳<?php echo number_format($s['min_fee']);?></strong></span><?php endif;?>
          <?php if($s['ugc_approved']): ?><span><i class="fas fa-check-circle" style="color:var(--success);"></i> UGC Approved</span><?php endif;?>
          <span>Saved <?php echo date('d M Y',strtotime($s['saved_at']));?></span>
        </div>
      </div>
      <div class="saved-actions">
        <a href="university_detail.php?id=<?php echo $s['id'];?>" class="btn btn-dark btn-sm"><i class="fas fa-eye"></i> View</a>
        <a href="merit_calculator.php" class="btn btn-ghost btn-sm"><i class="fas fa-calculator"></i> Merit</a>
        <a href="apply.php?uni=<?php echo $s['id'];?>" class="btn btn-amber btn-sm"><i class="fas fa-file-alt"></i> Apply</a>
        <!-- ?remove passes university_id — save_action.php deletes by university_id -->
        <a href="save_action.php?remove=<?php echo $s['id'];?>"
           class="btn btn-sm" style="background:#fff1f2;color:#be123c;border:1px solid #fca5a5;"
           onclick="return confirm('Remove from saved list?')"><i class="fas fa-trash"></i></a>
      </div>
    </div>
  </div>
  <?php endwhile; endif;?>
</div>

<?php
if (file_exists('includes/footer.php'))  require_once 'includes/footer.php';
elseif (file_exists('footer.php'))       require_once 'footer.php';
?>