<?php
// login.php — Fixed: correct session vars + works for all admin emails
if (file_exists(__DIR__ . '/config.php'))
    require_once __DIR__ . '/config.php';
elseif (file_exists(__DIR__ . '/includes/config.php'))
    require_once __DIR__ . '/includes/config.php';
else
    die('config.php not found');

// Already logged in? Redirect away
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/index.php' : 'index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email    = trim($_POST['email']    ?? '');
    $password =      $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        $esc   = mysqli_real_escape_string($conn, $email);
        $row   = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT * FROM users WHERE email='$esc' LIMIT 1"));

        if ($row && password_verify($password, $row['password'])) {
            if ($row['status'] === 'rejected') {
                $error = "Your account has been rejected. Contact admin.";
            } elseif ($row['status'] === 'pending' && $row['role'] === 'student') {
                $error = "Your account is pending admin approval. Please wait.";
            } else {
                // ── Set all session keys (both old and new naming) ──
                $_SESSION['uid']     = (int)$row['id'];
                $_SESSION['uname']   = $row['full_name'] ?? $row['name'] ?? 'User';
                $_SESSION['uemail']  = $row['email'];
                $_SESSION['role']    = $row['role'];
                $_SESSION['ustatus'] = $row['status'];

                // Redirect
                if ($row['role'] === 'admin') {
                    redirect('admin/index.php');
                } else {
                    redirect('index.php');
                }
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}

$page_title = "Login";
if (file_exists('includes/header.php'))  require_once 'includes/header.php';
elseif (file_exists('header.php'))       require_once 'header.php';
?>

<style>
.auth-wrap{
  min-height:72vh;display:flex;align-items:center;justify-content:center;padding:60px 20px;
  position:relative;overflow:hidden;
  background:url('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=1400&q=80') center/cover no-repeat;
}
.auth-wrap::before{content:'';position:absolute;inset:0;background:rgba(26,26,26,0.78);z-index:0;}
.auth-card{
  position:relative;z-index:1;background:white;width:100%;max-width:420px;
  box-shadow:0 20px 60px rgba(0,0,0,0.4);
}
.auth-top{background:var(--ink);padding:26px 34px 20px;border-bottom:3px solid var(--amber);}
.auth-top .eyebrow{font-family:var(--font-head);font-size:0.68rem;font-weight:900;color:var(--amber);text-transform:uppercase;letter-spacing:2px;margin-bottom:6px;}
.auth-top h1{font-family:var(--font-head);font-size:1.9rem;font-weight:900;color:white;text-transform:uppercase;letter-spacing:1px;margin-bottom:3px;}
.auth-top p{color:#666;font-size:0.82rem;}
.auth-body{padding:26px 34px 34px;}
.demo-box{margin-top:16px;padding:12px 14px;background:var(--bg);font-size:0.74rem;color:var(--ink-3);text-align:center;border:1px solid var(--border);}
.demo-box code{background:white;padding:1px 6px;font-family:monospace;color:var(--amber-dark);}
</style>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-top">
      <div class="eyebrow">● UniGuideBD</div>
      <h1>Welcome Back</h1>
      <p>Sign in to your account</p>
    </div>
    <div class="auth-body">

      <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?></div>
      <?php endif; ?>

      <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i>
        Account created! Waiting for admin approval.
      </div>
      <?php endif; ?>

      <?php if (isset($_GET['logout'])): ?>
      <div class="alert alert-info"><i class="fas fa-info-circle"></i> You have been logged out.</div>
      <?php endif; ?>

      <form method="POST">
        <div class="fg">
          <label>Email Address</label>
          <input type="email" name="email" placeholder="your@email.com"
                 value="<?php echo e($_POST['email'] ?? ''); ?>" required autofocus>
        </div>
        <div class="fg">
          <label>Password</label>
          <input type="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" name="login" class="btn btn-amber"
                style="width:100%;justify-content:center;padding:13px;font-size:0.9rem;margin-top:4px;">
          <i class="fas fa-sign-in-alt"></i> Sign In
        </button>
      </form>

      <div style="text-align:center;margin-top:16px;font-size:0.84rem;color:var(--ink-3);">
        Don't have an account?
        <a href="register.php" style="color:var(--amber-dark);font-weight:700;">Register Free</a>
      </div>

      <!-- Demo credentials box — shows both admin emails -->
      <div class="demo-box">
        <strong>Admin Login (either works):</strong><br>
        <code>admin@admissionmatrix.edu.bd</code><br>
        <code>admin@uniguide.edu.bd</code><br>
        Password: <code>admin123</code>
      </div>

    </div>
  </div>
</div>

<?php
if (file_exists('includes/footer.php'))  require_once 'includes/footer.php';
elseif (file_exists('footer.php'))       require_once 'footer.php';
?>