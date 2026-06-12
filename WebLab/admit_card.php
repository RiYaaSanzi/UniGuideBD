<?php
// admit_card.php — only accessible when admin_approved = 1
if (file_exists(__DIR__ . '/config.php'))          require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php')) require_once __DIR__ . '/includes/config.php';
else die('config.php not found');

if (!isLoggedIn()) redirect('login.php');

$app_id = (int)($_GET['app'] ?? 0);
$uid    = (int)$_SESSION['uid'];

$app = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT a.*, u.name uni_name, u.short_name, u.address, u.location,
                 u.phone uni_phone, u.website, u.email uni_email,
                 p.name prog_name, p.degree_type
     FROM applications a
     JOIN universities u ON u.id = a.university_id
     JOIN programs     p ON p.id = a.program_id
     WHERE a.id = $app_id AND a.user_id = $uid
     LIMIT 1"
));

// Security gate: only show if admin has approved
if (!$app || !($app['admin_approved'] ?? 0) || in_array($app['status'], ['ineligible','rejected'])) {
    redirect('my_applications.php');
}

$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$uid LIMIT 1"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admit Card — <?php echo e($app['app_number']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;900&family=Barlow:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Barlow',sans-serif;background:#1a1a1a;display:flex;flex-direction:column;align-items:center;padding:30px;min-height:100vh;}
.actions{margin-bottom:20px;display:flex;gap:12px;}
.act-btn{padding:10px 26px;font-family:'Barlow Condensed',sans-serif;font-size:0.84rem;font-weight:900;cursor:pointer;border:none;text-transform:uppercase;letter-spacing:0.5px;display:inline-flex;align-items:center;gap:8px;text-decoration:none;}
.act-amber{background:#f5c518;color:#1a1a1a;} .act-dark{background:#2e2e2e;color:white;border:1px solid #444;}
.act-btn:hover{opacity:0.9;}

.admit{width:794px;background:white;box-shadow:0 20px 60px rgba(0,0,0,0.5);}

.ac-head{background:#1a1a1a;padding:24px 36px;display:flex;justify-content:space-between;align-items:center;border-bottom:4px solid #f5c518;}
.ac-logo{font-family:'Barlow Condensed',sans-serif;font-size:1.65rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:1px;}
.ac-logo span{color:#f5c518;}
.ac-head-r{text-align:right;}
.ac-head-r h2{font-family:'Barlow Condensed',sans-serif;font-size:1.5rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:1px;margin-bottom:2px;}
.ac-head-r p{color:#555;font-size:0.75rem;text-transform:uppercase;letter-spacing:1px;}

.ac-warn{background:#f5c518;color:#1a1a1a;text-align:center;padding:8px;font-size:0.73rem;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;}

.ac-uni{background:#242424;padding:15px 36px;display:flex;align-items:center;gap:14px;}
.ac-badge{background:#f5c518;color:#1a1a1a;font-family:'Barlow Condensed',sans-serif;font-weight:900;font-size:0.95rem;padding:7px 13px;letter-spacing:1px;text-transform:uppercase;}
.ac-uni-name{font-family:'Barlow Condensed',sans-serif;font-size:1.1rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:0.5px;}
.ac-uni-addr{font-size:0.73rem;color:#666;margin-top:2px;}
.ac-appno{margin-left:auto;text-align:right;}
.ac-appno .lbl{font-size:0.58rem;font-weight:900;text-transform:uppercase;letter-spacing:1px;color:#555;margin-bottom:2px;}
.ac-appno .val{font-family:'Barlow Condensed',sans-serif;font-size:1.3rem;font-weight:900;color:#f5c518;letter-spacing:1px;}

.ac-body{padding:24px 36px;}
.ac-sec{background:#1a1a1a;color:#f5c518;font-family:'Barlow Condensed',sans-serif;font-size:0.68rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;padding:7px 13px;margin-bottom:0;}

.ac-tbl{width:100%;border-collapse:collapse;margin-bottom:16px;}
.ac-tbl td{padding:9px 12px;font-size:0.83rem;border:1px solid #e0e0e0;vertical-align:middle;}
.lbl-td{background:#f8f8f6;font-weight:800;font-size:0.68rem;text-transform:uppercase;letter-spacing:0.5px;color:#888;width:140px;}
.val-td{font-weight:700;color:#1a1a1a;}
.val-td.gold{color:#d4a80e;font-family:'Barlow Condensed',sans-serif;font-size:0.98rem;font-weight:900;letter-spacing:0.5px;}

.ac-instr{background:#fffbe6;border-left:4px solid #f5c518;padding:13px 17px;margin-bottom:16px;}
.ac-instr h4{font-size:0.72rem;font-weight:900;text-transform:uppercase;letter-spacing:0.5px;color:#7c5e0a;margin-bottom:7px;}
.ac-instr ol{padding-left:16px;}
.ac-instr li{font-size:0.75rem;color:#7c5e0a;margin-bottom:4px;line-height:1.6;}

.ac-sigs{display:flex;justify-content:space-between;align-items:flex-end;padding-top:16px;border-top:1px dashed #ddd;margin-top:4px;}
.sig-line{width:160px;border-bottom:1.5px solid #333;margin-bottom:5px;}
.sig-lbl{font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:#888;}
.seal{width:80px;height:80px;border:3px dashed #ccc;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:0.55rem;font-weight:900;text-align:center;text-transform:uppercase;letter-spacing:1px;}

.ac-foot{background:#f8f8f6;padding:11px 36px;border-top:1px solid #e5e5e5;font-size:0.68rem;color:#aaa;display:flex;justify-content:space-between;}

@media print{body{background:white;padding:0;} .actions{display:none;} .admit{box-shadow:none;width:100%;}}
</style>
</head>
<body>

<div class="actions">
    <button class="act-btn act-amber" onclick="window.print()"><i class="fas fa-print"></i> Print / Save PDF</button>
    <a href="my_applications.php" class="act-btn act-dark"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<div class="admit">

    <!-- Header -->
    <div class="ac-head">
        <div class="ac-logo">UniGuide<span>BD</span></div>
        <div class="ac-head-r">
            <h2>Admit Card</h2>
            <p>University Admission Examination</p>
        </div>
    </div>

    <div class="ac-warn">⚠ Produce this card at the examination centre with a valid government-issued photo ID</div>

    <!-- University bar -->
    <div class="ac-uni">
        <div class="ac-badge"><?php echo e($app['short_name']); ?></div>
        <div>
            <div class="ac-uni-name"><?php echo e($app['uni_name']); ?></div>
            <div class="ac-uni-addr"><?php echo e($app['address']); ?> | <?php echo e($app['uni_phone']); ?></div>
        </div>
        <div class="ac-appno">
            <div class="lbl">Application Number</div>
            <div class="val"><?php echo e($app['app_number']); ?></div>
        </div>
    </div>

    <div class="ac-body">

        <!-- Student info -->
        <div class="ac-sec">Student Information</div>
        <table class="ac-tbl">
            <tr>
                <td class="lbl-td">Full Name</td>
                <td class="val-td"><?php echo e($user['full_name'] ?? ''); ?></td>
                <td class="lbl-td">Phone</td>
                <td class="val-td"><?php echo e($user['phone'] ?? '—'); ?></td>
            </tr>
            <tr>
                <td class="lbl-td">Program Applied</td>
                <td class="val-td"><?php echo e($app['prog_name']); ?> (<?php echo $app['degree_type']; ?>)</td>
                <td class="lbl-td">Exam Roll</td>
                <td class="val-td gold"><?php echo $app['exam_roll'] ? e($app['exam_roll']) : 'To be assigned'; ?></td>
            </tr>
            <tr>
                <td class="lbl-td">Exam Date</td>
                <td class="val-td gold"><?php echo $app['exam_date'] ? date('d F Y, g:i A', strtotime($app['exam_date'])) : 'To be announced'; ?></td>
                <td class="lbl-td">Exam Centre</td>
                <td class="val-td"><?php echo $app['exam_center'] ? e($app['exam_center']) : e($app['uni_name']); ?></td>
            </tr>
        </table>

        <!-- SSC -->
        <div class="ac-sec">SSC Academic Information</div>
        <table class="ac-tbl">
            <tr>
                <td class="lbl-td">SSC Roll No.</td>
                <td class="val-td"><?php echo e($app['ssc_roll'] ?? '—'); ?></td>
                <td class="lbl-td">SSC Reg. No.</td>
                <td class="val-td"><?php echo e($app['ssc_reg'] ?? '—'); ?></td>
            </tr>
            <tr>
                <td class="lbl-td">SSC Board / Year</td>
                <td class="val-td"><?php echo e($app['ssc_board'] ?? '—'); ?> / <?php echo ($app['ssc_year'] ?? '—'); ?></td>
                <td class="lbl-td">SSC GPA</td>
                <td class="val-td"><?php echo number_format((float)($app['ssc_gpa'] ?? 0), 2); ?></td>
            </tr>
        </table>

        <!-- HSC -->
        <div class="ac-sec">HSC Academic Information</div>
        <table class="ac-tbl">
            <tr>
                <td class="lbl-td">HSC Roll No.</td>
                <td class="val-td"><?php echo e($app['hsc_roll'] ?? '—'); ?></td>
                <td class="lbl-td">HSC Reg. No.</td>
                <td class="val-td"><?php echo e($app['hsc_reg'] ?? '—'); ?></td>
            </tr>
            <tr>
                <td class="lbl-td">HSC Board / Year</td>
                <td class="val-td"><?php echo e($app['hsc_board'] ?? '—'); ?> / <?php echo ($app['hsc_year'] ?? '—'); ?></td>
                <td class="lbl-td">HSC GPA</td>
                <td class="val-td"><?php echo number_format((float)($app['hsc_gpa'] ?? 0), 2); ?></td>
            </tr>
        </table>

        <!-- Instructions -->
        <div class="ac-instr">
            <h4><i class="fas fa-exclamation-triangle"></i> Important Examination Instructions</h4>
            <ol>
                <li>Bring this admit card and a valid government-issued photo ID (NID / Birth Certificate).</li>
                <li>Arrive at the examination centre at least <strong>30 minutes</strong> before scheduled time.</li>
                <li>Mobile phones, smart watches, calculators and all electronic devices are strictly prohibited.</li>
                <li>Candidates without a valid admit card will <strong>NOT</strong> be permitted to sit the exam.</li>
                <li>This admit card is non-transferable and must not be altered in any way.</li>
            </ol>
        </div>

        <!-- Signatures -->
        <div class="ac-sigs">
            <div style="text-align:center;"><div class="sig-line"></div><div class="sig-lbl">Candidate Signature</div></div>
            <div class="seal">Official<br>Seal</div>
            <div style="text-align:center;"><div class="sig-line"></div><div class="sig-lbl">Controller of Examinations</div></div>
        </div>
    </div>

    <div class="ac-foot">
        <span>Generated: <?php echo date('d M Y, g:i A'); ?> | AdmissionMatrix BD</span>
        <span>Status: <?php echo strtoupper($app['status']); ?> | Admin Verified ✓</span>
    </div>
</div>

</body>
</html>