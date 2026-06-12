<?php
// register.php — Fixed: includes ssc/hsc roll+reg, correct DB insert
if (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
else
    die('config.php not found');

if (isLoggedIn()) redirect('index.php');

$error = '';
$boards = ['Dhaka','Chittagong','Rajshahi','Khulna','Barisal','Sylhet','Comilla','Jessore','Mymensingh','Dinajpur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name  = trim($_POST['name']       ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $password   =      $_POST['password']   ?? '';
    $cpassword  =      $_POST['confirm_password'] ?? '';
    $ssc_gpa    = (float)($_POST['ssc_gpa']  ?? 0);
    $hsc_gpa    = (float)($_POST['hsc_gpa']  ?? 0);
    $ssc_year   = (int)($_POST['ssc_year']   ?? 0);
    $hsc_year   = (int)($_POST['hsc_year']   ?? 0);
    $ssc_board  = trim($_POST['ssc_board']  ?? '');
    $hsc_board  = trim($_POST['hsc_board']  ?? '');
    $ssc_roll   = trim($_POST['ssc_roll']   ?? '');
    $ssc_reg    = trim($_POST['ssc_reg']    ?? '');
    $hsc_roll   = trim($_POST['hsc_roll']   ?? '');
    $hsc_reg    = trim($_POST['hsc_reg']    ?? '');

    // Validate
    if (empty($full_name))                   $error = "Full name is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Enter a valid email.";
    elseif (strlen($password) < 6)           $error = "Password must be at least 6 characters.";
    elseif ($password !== $cpassword)        $error = "Passwords do not match.";
    elseif ($ssc_gpa <= 0 || $ssc_gpa > 5)  $error = "SSC GPA must be between 1 and 5.";
    elseif ($hsc_gpa <= 0 || $hsc_gpa > 5)  $error = "HSC GPA must be between 1 and 5.";
    elseif (empty($ssc_board) || empty($hsc_board)) $error = "Please select SSC and HSC boards.";
    else {
        $fn  = san($conn, $full_name);
        $em  = san($conn, $email);
        $ph  = san($conn, $phone);
        $sb  = san($conn, $ssc_board);
        $hb  = san($conn, $hsc_board);
        $sr  = san($conn, $ssc_roll);
        $sg  = san($conn, $ssc_reg);
        $hr  = san($conn, $hsc_roll);
        $hg  = san($conn, $hsc_reg);
        $pwd = password_hash($password, PASSWORD_DEFAULT);

        // Check duplicate email
        $ex = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM users WHERE email='$em' LIMIT 1"));
        if ($ex) {
            $error = "An account with this email already exists.";
        } else {
            $ok = mysqli_query($conn,
                "INSERT INTO users
                   (full_name,email,phone,password,role,status,
                    ssc_gpa,hsc_gpa,ssc_year,hsc_year,ssc_board,hsc_board,
                    ssc_roll,ssc_reg,hsc_roll,hsc_reg)
                 VALUES
                   ('$fn','$em','$ph','$pwd','student','pending',
                    $ssc_gpa,$hsc_gpa,$ssc_year,$hsc_year,'$sb','$hb',
                    '$sr','$sg','$hr','$hg')"
            );
            if ($ok) {
                redirect('login.php?registered=1');
            } else {
                $error = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}

$page_title = "Register";
if (file_exists('includes/header.php'))  require_once 'includes/header.php';
elseif (file_exists('header.php'))       require_once 'header.php';
?>

<style>
.reg-page{background:var(--ink);padding:50px 0 60px;}
.reg-card{background:white;max-width:720px;margin:0 auto;box-shadow:0 20px 60px rgba(0,0,0,0.35);}
.reg-top{background:var(--ink);padding:26px 34px 20px;border-bottom:3px solid var(--amber);}
.reg-top .eyebrow{font-family:var(--font-head);font-size:0.68rem;font-weight:900;color:var(--amber);text-transform:uppercase;letter-spacing:2px;margin-bottom:6px;}
.reg-top h1{font-family:var(--font-head);font-size:1.9rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;}
.reg-top p{color:#666;font-size:0.82rem;}
.reg-body{padding:26px 34px 34px;}
.fsec{font-family:var(--font-head);font-size:0.68rem;font-weight:900;text-transform:uppercase;letter-spacing:2px;color:var(--ink-3);padding:13px 0 9px;border-bottom:2px solid var(--amber);margin-bottom:13px;display:flex;align-items:center;gap:8px;}
.fsec i{color:var(--amber-dark);}
</style>

<div class="reg-page">
<div class="container">
  <div class="reg-card">
    <div class="reg-top">
      <div class="eyebrow">● AdmissionMatrix BD</div>
      <h1>Create Account</h1>
      <p>Register to apply for universities and track your admissions</p>
    </div>
    <div class="reg-body">

      <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?></div>
      <?php endif; ?>

      <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        After registration, admin will review and approve your account before you can log in.
      </div>

      <form method="POST">

        <!-- Personal -->
        <div class="fsec"><i class="fas fa-user"></i> Personal Information</div>
        <div class="frow">
          <div class="fg"><label>Full Name *</label>
            <input type="text" name="name" placeholder="Your full name"
                   value="<?php echo e($_POST['name'] ?? ''); ?>" required></div>
          <div class="fg"><label>Phone</label>
            <input type="tel" name="phone" placeholder="01XXXXXXXXX"
                   value="<?php echo e($_POST['phone'] ?? ''); ?>"></div>
        </div>
        <div class="frow">
          <div class="fg"><label>Email *</label>
            <input type="email" name="email" placeholder="your@email.com"
                   value="<?php echo e($_POST['email'] ?? ''); ?>" required></div>
          <div class="fg"><label>Password *</label>
            <input type="password" name="password" placeholder="Min 6 characters" required></div>
        </div>
        <div class="fg"><label>Confirm Password *</label>
          <input type="password" name="confirm_password" placeholder="Re-enter password" required></div>

        <!-- SSC -->
        <div class="fsec"><i class="fas fa-graduation-cap"></i> SSC Information</div>
        <div class="frow4">
          <div class="fg"><label>Roll No.</label>
            <input type="text" name="ssc_roll" placeholder="e.g. 123456"
                   value="<?php echo e($_POST['ssc_roll'] ?? ''); ?>"></div>
          <div class="fg"><label>Reg. No.</label>
            <input type="text" name="ssc_reg" placeholder="e.g. 1234567890"
                   value="<?php echo e($_POST['ssc_reg'] ?? ''); ?>"></div>
          <div class="fg"><label>Year *</label>
            <input type="number" name="ssc_year" placeholder="2022" min="2010" max="2030"
                   value="<?php echo e($_POST['ssc_year'] ?? ''); ?>" required></div>
          <div class="fg"><label>GPA *</label>
            <input type="number" name="ssc_gpa" step="0.01" min="1" max="5" placeholder="4.75"
                   value="<?php echo e($_POST['ssc_gpa'] ?? ''); ?>" required></div>
        </div>
        <div class="fg"><label>SSC Board *</label>
          <select name="ssc_board" required>
            <option value="">Select Board</option>
            <?php foreach ($boards as $brd): ?>
            <option value="<?php echo $brd; ?>"
              <?php if (($_POST['ssc_board'] ?? '') === $brd) echo 'selected'; ?>>
              <?php echo $brd; ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- HSC -->
        <div class="fsec"><i class="fas fa-school"></i> HSC Information</div>
        <div class="frow4">
          <div class="fg"><label>Roll No.</label>
            <input type="text" name="hsc_roll" placeholder="e.g. 654321"
                   value="<?php echo e($_POST['hsc_roll'] ?? ''); ?>"></div>
          <div class="fg"><label>Reg. No.</label>
            <input type="text" name="hsc_reg" placeholder="e.g. 9876543210"
                   value="<?php echo e($_POST['hsc_reg'] ?? ''); ?>"></div>
          <div class="fg"><label>Year *</label>
            <input type="number" name="hsc_year" placeholder="2024" min="2010" max="2030"
                   value="<?php echo e($_POST['hsc_year'] ?? ''); ?>" required></div>
          <div class="fg"><label>GPA *</label>
            <input type="number" name="hsc_gpa" step="0.01" min="1" max="5" placeholder="4.50"
                   value="<?php echo e($_POST['hsc_gpa'] ?? ''); ?>" required></div>
        </div>
        <div class="fg"><label>HSC Board *</label>
          <select name="hsc_board" required>
            <option value="">Select Board</option>
            <?php foreach ($boards as $brd): ?>
            <option value="<?php echo $brd; ?>"
              <?php if (($_POST['hsc_board'] ?? '') === $brd) echo 'selected'; ?>>
              <?php echo $brd; ?>
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" name="register" class="btn btn-amber"
                style="width:100%;justify-content:center;padding:14px;font-size:0.9rem;margin-top:10px;">
          <i class="fas fa-user-plus"></i> Create Account
        </button>

        <p style="text-align:center;margin-top:16px;font-size:0.84rem;color:var(--ink-3);">
          Already have an account?
          <a href="login.php" style="color:var(--amber-dark);font-weight:700;">Sign In</a>
        </p>
      </form>
    </div>
  </div>
</div>
</div>

<?php
if (file_exists('includes/footer.php'))  require_once 'includes/footer.php';
elseif (file_exists('footer.php'))       require_once 'footer.php';
?>