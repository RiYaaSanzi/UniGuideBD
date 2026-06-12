<?php
// apply.php — Fixed: correct get_programs.php key names + SSC/HSC roll/reg + admin_approved flow
if (file_exists(__DIR__ . '/config.php'))          require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php')) require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

if (!isLoggedIn()) redirect('login.php');

$uid  = (int)$_SESSION['uid'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid LIMIT 1"));
if (!$user) redirect('login.php');

// Account must be approved
if (($user['status'] ?? 'pending') === 'pending' && ($user['role'] ?? 'student') === 'student') {
    $page_title = "Apply";
    require_once (file_exists('includes/header.php') ? 'includes/header.php' : 'header.php');
    echo '<div class="container section-sm"><div class="alert alert-warning"><i class="fas fa-clock"></i> Your account is pending admin approval. Please wait.</div></div>';
    require_once (file_exists('includes/footer.php') ? 'includes/footer.php' : 'footer.php');
    exit();
}

$pre_uni  = (int)($_GET['uni']  ?? 0);
$pre_prog = (int)($_GET['prog'] ?? 0);
$err = '';
$suc = '';
$boards = ['Dhaka','Chittagong','Rajshahi','Khulna','Barisal','Sylhet','Comilla','Jessore','Mymensingh','Dinajpur'];

// ── HANDLE SUBMISSION ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_app'])) {
    $uni_id  = (int)($_POST['university_id'] ?? 0);
    $prog_id = (int)($_POST['program_id']    ?? 0);
    $sess_id = !empty($_POST['session_id'])  ? (int)$_POST['session_id'] : null;

    // SSC / HSC fields
    $ssc_roll  = san($conn, $_POST['ssc_roll']  ?? '');
    $ssc_reg   = san($conn, $_POST['ssc_reg']   ?? '');
    $ssc_year  = (int)($_POST['ssc_year']        ?? 0);
    $ssc_board = san($conn, $_POST['ssc_board'] ?? '');
    $ssc_gpa   = (float)($_POST['ssc_gpa']       ?? 0);
    $hsc_roll  = san($conn, $_POST['hsc_roll']  ?? '');
    $hsc_reg   = san($conn, $_POST['hsc_reg']   ?? '');
    $hsc_year  = (int)($_POST['hsc_year']        ?? 0);
    $hsc_board = san($conn, $_POST['hsc_board'] ?? '');
    $hsc_gpa   = (float)($_POST['hsc_gpa']       ?? 0);

    if (!$uni_id || !$prog_id) {
        $err = "Please select both university and program.";
    } elseif (empty($ssc_roll) || empty($hsc_roll)) {
        $err = "SSC Roll No. and HSC Roll No. are required.";
    } else {
        // Duplicate check
        $dup = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM applications WHERE user_id=$uid AND university_id=$uni_id AND program_id=$prog_id LIMIT 1"));
        if ($dup) {
            $err = "You already applied to this program at this university.";
        } else {
            $prog = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT * FROM programs WHERE id=$prog_id AND university_id=$uni_id LIMIT 1"));
            if (!$prog) {
                $err = "Invalid program selected.";
            } else {
                $agg       = calcAgg($ssc_gpa, $hsc_gpa);
                $eligible  = ($ssc_gpa >= (float)$prog['min_ssc'])
                          && ($hsc_gpa >= (float)$prog['min_hsc'])
                          && ($agg     >= (float)$prog['min_aggregate']);
                // Always starts as 'submitted'; admin will verify info
                $status    = 'submitted';
                $app_num   = 'AM-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
                $sv        = $sess_id ? $sess_id : 'NULL';

                $ok = mysqli_query($conn,
                    "INSERT INTO applications
                       (user_id,university_id,program_id,session_id,app_number,
                        ssc_roll,ssc_reg,ssc_year,ssc_board,ssc_gpa,
                        hsc_roll,hsc_reg,hsc_year,hsc_board,hsc_gpa,
                        status,admin_approved)
                     VALUES
                       ($uid,$uni_id,$prog_id,$sv,'$app_num',
                        '$ssc_roll','$ssc_reg',$ssc_year,'$ssc_board',$ssc_gpa,
                        '$hsc_roll','$hsc_reg',$hsc_year,'$hsc_board',$hsc_gpa,
                        '$status',0)"
                );

                if ($ok) {
                    $suc = "Application submitted! No: <strong>$app_num</strong><br>"
                         . "Admin will verify your info. After approval you can download your <strong>Admit Card</strong>.";
                } else {
                    $err = "Database error: " . mysqli_error($conn);
                }
            }
        }
    }
}

$page_title = "Apply for Admission";
require_once (file_exists('includes/header.php') ? 'includes/header.php' : 'header.php');
$unis = mysqli_query($conn, "SELECT id,name FROM universities ORDER BY name");
?>

<style>
.apply-layout{display:grid;grid-template-columns:1fr 340px;gap:28px;align-items:start;}
.info-block{background:var(--ink);border-radius:var(--radius-lg);padding:24px;color:white;}
.ib-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.08);font-size:0.86rem;}
.ib-row:last-child{border-bottom:none;}
.ib-label{color:rgba(255,255,255,0.45);} .ib-val{font-weight:700;color:white;}
.fsec-label{font-family:var(--font-head);font-size:0.7rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;color:var(--ink-3);padding:12px 0 9px;border-bottom:2px solid var(--amber);margin-bottom:13px;display:flex;align-items:center;gap:8px;}
.fsec-label i{color:var(--amber-dark);}
.note-box{background:#fffbe6;border-left:3px solid var(--amber);padding:12px 15px;font-size:0.82rem;color:#7c5e0a;margin-top:12px;line-height:1.6;}
.flow-step{display:flex;align-items:flex-start;gap:11px;padding:9px 0;border-bottom:1px solid var(--border);}
.flow-step:last-child{border-bottom:none;}
.flow-icon{width:28px;height:28px;background:rgba(245,197,24,0.12);display:flex;align-items:center;justify-content:center;color:var(--amber-dark);font-size:0.78rem;flex-shrink:0;}
@media(max-width:900px){.apply-layout{grid-template-columns:1fr;}}
</style>

<div class="container section-sm">
    <div class="sec-title mb3">Admission <span style="color:var(--amber-dark);">Application</span></div>
    <div class="apply-layout">

        <!-- ── LEFT: FORM ── -->
        <div>
            <?php if ($err): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $err; ?></div>
            <?php endif; ?>
            <?php if ($suc): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $suc; ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-head"><h3><i class="fas fa-file-alt"></i> Application <span>Form</span></h3></div>
                <div class="card-body">
                <form method="POST" id="applyForm">

                    <!-- University & Program -->
                    <div class="fsec-label"><i class="fas fa-university"></i> University & Program</div>
                    <div class="fg">
                        <label>Select University *</label>
                        <select name="university_id" id="uniSel" required onchange="loadProgs(this.value)">
                            <option value="">-- Choose University --</option>
                            <?php while ($u = mysqli_fetch_assoc($unis)): ?>
                            <option value="<?php echo $u['id']; ?>" <?php if ($pre_uni == $u['id']) echo 'selected'; ?>>
                                <?php echo e($u['name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Select Program *</label>
                        <select name="program_id" id="progSel" required>
                            <option value="">-- Select University First --</option>
                            <?php if ($pre_uni):
                                $pp = mysqli_query($conn, "SELECT * FROM programs WHERE university_id=$pre_uni ORDER BY name");
                                while ($p = mysqli_fetch_assoc($pp)): ?>
                                <option value="<?php echo $p['id']; ?>" <?php if ($pre_prog == $p['id']) echo 'selected'; ?>>
                                    <?php echo e($p['name']); ?> (<?php echo $p['degree_type']; ?>) — ৳<?php echo number_format($p['total_fee']); ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Admission Session</label>
                        <select name="session_id" id="sessSel">
                            <option value="">-- No Session --</option>
                            <?php if ($pre_uni):
                                $ss = mysqli_query($conn, "SELECT * FROM admission_sessions WHERE university_id=$pre_uni AND status!='closed'");
                                while ($s = mysqli_fetch_assoc($ss)): ?>
                                <option value="<?php echo $s['id']; ?>">
                                    <?php echo e($s['session_name']); ?> — Deadline:
                                    <?php echo $s['app_deadline'] ? date('d M Y', strtotime($s['app_deadline'])) : 'TBA'; ?>
                                </option>
                            <?php endwhile; endif; ?>
                        </select>
                    </div>

                    <!-- SSC Information -->
                    <div class="fsec-label"><i class="fas fa-graduation-cap"></i> SSC Information</div>
                    <div class="frow4">
                        <div class="fg"><label>Roll No. *</label>
                            <input type="text" name="ssc_roll" placeholder="e.g. 123456"
                                   value="<?php echo e($user['ssc_roll'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>Reg. No. *</label>
                            <input type="text" name="ssc_reg" placeholder="e.g. 1234567890"
                                   value="<?php echo e($user['ssc_reg'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>Year *</label>
                            <input type="number" name="ssc_year" placeholder="2022" min="2010" max="2030"
                                   value="<?php echo (int)($user['ssc_year'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>GPA *</label>
                            <input type="number" name="ssc_gpa" step="0.01" min="1" max="5" placeholder="4.75"
                                   value="<?php echo (float)($user['ssc_gpa'] ?? 0); ?>" required>
                        </div>
                    </div>
                    <div class="fg"><label>SSC Board *</label>
                        <select name="ssc_board" required>
                            <option value="">Select Board</option>
                            <?php foreach ($boards as $b): ?>
                            <option value="<?php echo $b; ?>" <?php if (($user['ssc_board'] ?? '') === $b) echo 'selected'; ?>>
                                <?php echo $b; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- HSC Information -->
                    <div class="fsec-label"><i class="fas fa-school"></i> HSC Information</div>
                    <div class="frow4">
                        <div class="fg"><label>Roll No. *</label>
                            <input type="text" name="hsc_roll" placeholder="e.g. 654321"
                                   value="<?php echo e($user['hsc_roll'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>Reg. No. *</label>
                            <input type="text" name="hsc_reg" placeholder="e.g. 9876543210"
                                   value="<?php echo e($user['hsc_reg'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>Year *</label>
                            <input type="number" name="hsc_year" placeholder="2024" min="2010" max="2030"
                                   value="<?php echo (int)($user['hsc_year'] ?? ''); ?>" required>
                        </div>
                        <div class="fg"><label>GPA *</label>
                            <input type="number" name="hsc_gpa" step="0.01" min="1" max="5" placeholder="4.50"
                                   value="<?php echo (float)($user['hsc_gpa'] ?? 0); ?>" required>
                        </div>
                    </div>
                    <div class="fg"><label>HSC Board *</label>
                        <select name="hsc_board" required>
                            <option value="">Select Board</option>
                            <?php foreach ($boards as $b): ?>
                            <option value="<?php echo $b; ?>" <?php if (($user['hsc_board'] ?? '') === $b) echo 'selected'; ?>>
                                <?php echo $b; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="note-box">
                        <i class="fas fa-info-circle"></i> <strong>Note:</strong>
                        After submitting, admin will verify your SSC/HSC information.
                        Once approved, your <strong>Admit Card</strong> will be available to download
                        from "My Applications".
                    </div>

                    <button type="submit" name="submit_app" class="btn btn-amber btn-lg"
                            style="width:100%;justify-content:center;margin-top:16px;">
                        <i class="fas fa-paper-plane"></i> Submit Application
                    </button>
                </form>
                </div>
            </div>
        </div>

        <!-- ── RIGHT: SIDEBAR ── -->
        <div>
            <div class="info-block mb2">
                <div style="font-family:var(--font-head);font-size:0.78rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;color:var(--amber);margin-bottom:14px;border-bottom:2px solid var(--amber);padding-bottom:10px;">
                    <i class="fas fa-user-circle"></i> Your Profile
                </div>
                <div class="ib-row"><span class="ib-label">Name</span><span class="ib-val"><?php echo e($user['full_name'] ?? ''); ?></span></div>
                <div class="ib-row"><span class="ib-label">Email</span><span class="ib-val" style="font-size:0.78rem;word-break:break-all;"><?php echo e($user['email']); ?></span></div>
                <div class="ib-row"><span class="ib-label">SSC GPA</span><span class="ib-val" style="color:var(--amber);"><?php echo number_format((float)($user['ssc_gpa'] ?? 0), 2); ?></span></div>
                <div class="ib-row"><span class="ib-label">HSC GPA</span><span class="ib-val" style="color:var(--amber);"><?php echo number_format((float)($user['hsc_gpa'] ?? 0), 2); ?></span></div>
                <div class="ib-row"><span class="ib-label">Aggregate</span>
                    <span class="ib-val" style="color:var(--amber);">
                        <?php echo number_format(calcAgg((float)($user['ssc_gpa'] ?? 0), (float)($user['hsc_gpa'] ?? 0)), 2); ?>
                    </span>
                </div>
            </div>

            <!-- Application flow -->
            <div class="card mb2">
                <div class="card-head"><h3>Application <span>Flow</span></h3></div>
                <div style="padding:14px;">
                    <?php $steps = [
                        ['fa-paper-plane','Submit','Fill form & submit'],
                        ['fa-search','Admin Verifies','SSC/HSC info checked'],
                        ['fa-id-card','Admit Card','Download after approval'],
                        ['fa-pen','Sit Exam','Appear at exam centre'],
                        ['fa-trophy','Result','Check admission result'],
                    ];
                    foreach ($steps as $s): ?>
                    <div class="flow-step">
                        <div class="flow-icon"><i class="fas <?php echo $s[0]; ?>"></i></div>
                        <div>
                            <div style="font-weight:800;font-size:0.83rem;"><?php echo $s[1]; ?></div>
                            <div style="font-size:0.75rem;color:var(--ink-3);"><?php echo $s[2]; ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Recent Applications -->
            <div class="card">
                <div class="card-head"><h3>Recent <span>Applications</span></h3></div>
                <div style="padding:14px;">
                    <?php
                    $apps = mysqli_query($conn,
                        "SELECT a.*,u.name un,p.name pn
                         FROM applications a
                         JOIN universities u ON u.id=a.university_id
                         JOIN programs p ON p.id=a.program_id
                         WHERE a.user_id=$uid
                         ORDER BY a.applied_at DESC LIMIT 4"
                    );
                    if (!$apps || mysqli_num_rows($apps) === 0): ?>
                    <p style="color:var(--ink-3);text-align:center;font-size:0.83rem;padding:10px;">No applications yet.</p>
                    <?php else: while ($ap = mysqli_fetch_assoc($apps)): ?>
                    <div style="padding:9px 0;border-bottom:1px solid var(--border);">
                        <div style="font-size:0.83rem;font-weight:700;margin-bottom:2px;"><?php echo e(substr($ap['pn'], 0, 30)); ?></div>
                        <div style="font-size:0.76rem;color:var(--ink-3);margin-bottom:4px;"><?php echo e(substr($ap['un'], 0, 28)); ?></div>
                        <?php echo statusBadge($ap['status']); ?>
                    </div>
                    <?php endwhile; endif; ?>
                    <a href="my_applications.php" class="btn btn-ghost btn-sm" style="width:100%;justify-content:center;margin-top:10px;">
                        <i class="fas fa-arrow-right"></i> View All
                    </a>
                </div>
            </div>
        </div>

    </div><!-- /.apply-layout -->
</div><!-- /.container -->

<script>
/* ── loadProgs: fetches programs+sessions via AJAX
   Uses key names: data.programs[] and data.sessions[]
   matching the fixed get_programs.php output ── */
function loadProgs(uid) {
    const progSel = document.getElementById('progSel');
    const sessSel = document.getElementById('sessSel');

    if (!uid) {
        progSel.innerHTML = '<option value="">-- Select University First --</option>';
        sessSel.innerHTML = '<option value="">-- No Session --</option>';
        return;
    }

    progSel.innerHTML = '<option value="">Loading...</option>';
    sessSel.innerHTML = '<option value="">Loading...</option>';

    fetch('get_programs.php?uni=' + parseInt(uid))
        .then(res => {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(data => {
            // Programs — key: data.programs
            progSel.innerHTML = '<option value="">-- Choose Program --</option>';
            const progs = data.programs || data.progs || [];  // fallback
            if (progs.length > 0) {
                progs.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.id;
                    opt.textContent = p.name + ' (' + p.deg + ') — ৳' + p.fee;
                    progSel.appendChild(opt);
                });
            } else {
                progSel.innerHTML += '<option value="" disabled>No programs available</option>';
            }

            // Sessions — key: data.sessions
            sessSel.innerHTML = '<option value="">-- No Session --</option>';
            const sess = data.sessions || data.sess || [];  // fallback
            sess.forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name + ' (Deadline: ' + s.dl + ')';
                sessSel.appendChild(opt);
            });
        })
        .catch(err => {
            console.error('loadProgs error:', err);
            progSel.innerHTML = '<option value="">-- Error: Check get_programs.php --</option>';
            sessSel.innerHTML = '<option value="">-- Error --</option>';
        });
}

<?php if ($pre_uni): ?>
document.addEventListener('DOMContentLoaded', () => loadProgs(<?php echo $pre_uni; ?>));
<?php endif; ?>
</script>

<?php
require_once (file_exists('includes/footer.php') ? 'includes/footer.php' : 'footer.php');
?>