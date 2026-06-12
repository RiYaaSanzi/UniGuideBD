<?php
// my_applications.php
if (file_exists(__DIR__ . '/config.php'))          require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php')) require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

if (!isLoggedIn()) redirect('login.php');

$uid  = (int)$_SESSION['uid'];
$page_title = "My Applications";

require_once (file_exists('includes/header.php') ? 'includes/header.php' : 'header.php');

$apps = mysqli_query($conn,
    "SELECT a.*, u.name un, u.location ul,
            p.name pn, p.degree_type pd, p.per_sem_fee psf, p.total_fee ptf
     FROM applications a
     JOIN universities u ON u.id = a.university_id
     JOIN programs p ON p.id = a.program_id
     WHERE a.user_id = $uid
     ORDER BY a.applied_at DESC"
);

$ta  = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM applications WHERE user_id=$uid"))['c'];
$te  = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM applications WHERE user_id=$uid AND status IN('eligible','exam_scheduled','passed','admitted')"))['c'];
$tad = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM applications WHERE user_id=$uid AND status='admitted'"))['c'];
?>
<style>
.app-card{background:white;border:1px solid var(--border);margin-bottom:18px;overflow:hidden;transition:box-shadow 0.2s;}
.app-card:hover{box-shadow:var(--shadow);}
.app-card-top{background:var(--ink);padding:14px 22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-bottom:2px solid var(--amber);}
.app-card-body{padding:16px 22px;display:grid;grid-template-columns:repeat(4,1fr);gap:14px;}
.ad-label{font-size:0.64rem;font-weight:900;text-transform:uppercase;letter-spacing:0.5px;color:var(--ink-3);margin-bottom:3px;}
.ad-val{font-size:0.87rem;font-weight:700;color:var(--ink);}
.app-card-foot{background:#fafaf7;padding:11px 22px;border-top:1px solid var(--border);display:flex;gap:8px;justify-content:space-between;align-items:center;flex-wrap:wrap;}
.pending-notice{background:#fffbe6;border-left:3px solid var(--amber);padding:9px 22px;font-size:0.81rem;color:#7c5e0a;display:flex;align-items:center;gap:8px;}
.approved-notice{background:#d1e7dd;border-left:3px solid #16a34a;padding:9px 22px;font-size:0.81rem;color:#0f5132;display:flex;align-items:center;gap:8px;}
@media(max-width:700px){.app-card-body{grid-template-columns:1fr 1fr;}}
</style>

<div class="container section-sm">
    <div class="flex-bc mb3">
        <div class="sec-title">My <span style="color:var(--amber-dark);">Applications</span></div>
        <a href="apply.php" class="btn btn-amber"><i class="fas fa-plus"></i> New Application</a>
    </div>

    <!-- Stats -->
    <div class="grid3 g2 mb3">
        <div style="background:var(--ink);padding:18px 20px;border-bottom:3px solid var(--amber);display:flex;align-items:center;gap:14px;">
            <div style="width:42px;height:42px;background:rgba(245,197,24,0.12);display:flex;align-items:center;justify-content:center;color:var(--amber);font-size:1rem;"><i class="fas fa-file-alt"></i></div>
            <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:white;"><?php echo $ta; ?></div>
            <div style="font-size:0.7rem;font-weight:800;text-transform:uppercase;letter-spacing:0.5px;color:#666;">Applications</div></div>
        </div>
        <div style="background:var(--ink);padding:18px 20px;border-bottom:3px solid #16a34a;display:flex;align-items:center;gap:14px;">
            <div style="width:42px;height:42px;background:rgba(22,163,74,0.12);display:flex;align-items:center;justify-content:center;color:#16a34a;font-size:1rem;"><i class="fas fa-check-circle"></i></div>
            <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:white;"><?php echo $te; ?></div>
            <div style="font-size:0.7rem;font-weight:800;text-transform:uppercase;letter-spacing:0.5px;color:#666;">Eligible</div></div>
        </div>
        <div style="background:var(--ink);padding:18px 20px;border-bottom:3px solid var(--amber);display:flex;align-items:center;gap:14px;">
            <div style="width:42px;height:42px;background:rgba(245,197,24,0.12);display:flex;align-items:center;justify-content:center;color:var(--amber);font-size:1rem;"><i class="fas fa-trophy"></i></div>
            <div><div style="font-family:var(--font-head);font-size:1.6rem;font-weight:700;color:white;"><?php echo $tad; ?></div>
            <div style="font-size:0.7rem;font-weight:800;text-transform:uppercase;letter-spacing:0.5px;color:#666;">Admitted</div></div>
        </div>
    </div>

    <?php if (!$apps || mysqli_num_rows($apps) === 0): ?>
    <div style="text-align:center;padding:80px 20px;background:white;border:1px solid var(--border);">
        <i class="fas fa-file-alt" style="font-size:3.5rem;color:var(--border);display:block;margin-bottom:16px;"></i>
        <h3 style="font-family:var(--font-head);font-size:1.4rem;text-transform:uppercase;margin-bottom:8px;">No Applications Yet</h3>
        <p class="text-muted mb2">Start your university journey today.</p>
        <a href="apply.php" class="btn btn-amber"><i class="fas fa-paper-plane"></i> Apply Now</a>
    </div>
    <?php else: while ($a = mysqli_fetch_assoc($apps)): ?>

    <div class="app-card">
        <!-- Card Top -->
        <div class="app-card-top">
            <div>
                <div style="font-family:var(--font-head);font-size:0.98rem;font-weight:900;text-transform:uppercase;color:white;"><?php echo e($a['un']); ?></div>
                <div style="font-size:0.79rem;color:#888;margin-top:2px;"><?php echo e($a['pn']); ?> (<?php echo $a['pd']; ?>)</div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <?php echo statusBadge($a['status']); ?>
                <span style="font-size:0.74rem;color:#555;"><?php echo date('d M Y', strtotime($a['applied_at'])); ?></span>
            </div>
        </div>

        <!-- Admin approval notice bar -->
        <?php if (!($a['admin_approved'] ?? 0) && $a['status'] === 'submitted'): ?>
        <div class="pending-notice">
            <i class="fas fa-clock"></i>
            <span><strong>Awaiting Admin Verification</strong> — Your SSC/HSC info is being checked. Admit card will be available after approval.</span>
        </div>
        <?php elseif (($a['admin_approved'] ?? 0) && !in_array($a['status'], ['ineligible','rejected'])): ?>
        <div class="approved-notice">
            <i class="fas fa-check-circle"></i>
            <span><strong>Information Verified & Approved</strong> — You can now download your Admit Card.</span>
        </div>
        <?php endif; ?>

        <!-- Card Body -->
        <div class="app-card-body">
            <div><div class="ad-label">App Number</div><div class="ad-val" style="color:var(--amber-dark);"><?php echo e($a['app_number']); ?></div></div>
            <div><div class="ad-label">SSC Roll</div><div class="ad-val"><?php echo e($a['ssc_roll'] ?? '—'); ?></div></div>
            <div><div class="ad-label">HSC Roll</div><div class="ad-val"><?php echo e($a['hsc_roll'] ?? '—'); ?></div></div>
            <div><div class="ad-label">Location</div><div class="ad-val"><?php echo e($a['ul']); ?></div></div>
            <?php if (!empty($a['exam_roll'])): ?>
            <div><div class="ad-label">Exam Roll</div><div class="ad-val" style="color:var(--amber-dark);"><?php echo e($a['exam_roll']); ?></div></div>
            <?php endif; ?>
            <?php if (!empty($a['exam_date'])): ?>
            <div><div class="ad-label">Exam Date</div><div class="ad-val"><?php echo date('d M Y g:i A', strtotime($a['exam_date'])); ?></div></div>
            <?php endif; ?>
            <?php if (!empty($a['obtained_marks'])): ?>
            <div><div class="ad-label">Score</div><div class="ad-val"><?php echo $a['obtained_marks']; ?> / <?php echo $a['total_marks']; ?></div></div>
            <?php endif; ?>
            <div><div class="ad-label">Sem. Fee</div><div class="ad-val">৳<?php echo number_format((float)$a['psf']); ?></div></div>
        </div>

        <!-- Card Footer -->
        <div class="app-card-foot">
            <div style="font-size:0.77rem;color:var(--ink-3);">
                <?php if (!empty($a['notes'])): ?>
                <i class="fas fa-comment"></i> <?php echo e($a['notes']); ?>
                <?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <a href="university_detail.php?id=<?php echo $a['university_id']; ?>" class="btn btn-ghost btn-sm">
                    <i class="fas fa-eye"></i> University
                </a>

                <?php if (($a['admin_approved'] ?? 0) && !in_array($a['status'], ['ineligible','rejected','failed'])): ?>
                    <a href="admit_card.php?app=<?php echo $a['id']; ?>" class="btn btn-dark btn-sm" target="_blank">
                        <i class="fas fa-id-card"></i> Download Admit Card
                    </a>
                <?php elseif (!($a['admin_approved'] ?? 0) && $a['status'] === 'submitted'): ?>
                    <span class="btn btn-sm" style="background:#f0ede8;color:#aaa;cursor:not-allowed;">
                        <i class="fas fa-lock"></i> Admit Card (Pending)
                    </span>
                <?php endif; ?>

                <?php if (($a['result_status'] ?? 'pending') !== 'pending'): ?>
                    <a href="result.php?app=<?php echo $a['id']; ?>" class="btn btn-amber btn-sm">
                        <i class="fas fa-trophy"></i> Result
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php endwhile; endif; ?>
</div>

<?php
require_once (file_exists('includes/footer.php') ? 'includes/footer.php' : 'footer.php');
?>