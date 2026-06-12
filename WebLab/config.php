<?php
session_start();

/* ============================================================
   DATABASE CONFIG — AdmissionMatrix BD
   ============================================================ */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'admissionmatrix_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS);
if (!$conn) die("Connection Error: " . mysqli_connect_error());
mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS " . DB_NAME);
mysqli_select_db($conn, DB_NAME);
mysqli_set_charset($conn, "utf8mb4");

/* ============================================================
   CREATE TABLES
   ============================================================ */
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  phone VARCHAR(20),
  password VARCHAR(255) NOT NULL,
  role ENUM('student','admin') DEFAULT 'student',
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  ssc_gpa DECIMAL(3,2) DEFAULT 0.00,
  hsc_gpa DECIMAL(3,2) DEFAULT 0.00,
  ssc_year INT,
  hsc_year INT,
  ssc_board VARCHAR(60),
  hsc_board VARCHAR(60),
  ssc_roll VARCHAR(20),
  ssc_reg  VARCHAR(20),
  hsc_roll VARCHAR(20),
  hsc_reg  VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

/* Safely add new columns if upgrading from older schema */
$user_new_cols = [
    'ssc_roll VARCHAR(20)',
    'ssc_reg  VARCHAR(20)',
    'hsc_roll VARCHAR(20)',
    'hsc_reg  VARCHAR(20)',
];
foreach ($user_new_cols as $col_def) {
    $col_name = trim(explode(' ', $col_def)[0]);
    $chk = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$col_name'");
    if ($chk && mysqli_num_rows($chk) === 0) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN $col_def");
    }
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS universities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(220) NOT NULL,
  short_name VARCHAR(25),
  district VARCHAR(80),
  location VARCHAR(120),
  address TEXT,
  phone VARCHAR(60),
  email VARCHAR(150),
  website VARCHAR(200),
  established INT,
  description TEXT,
  ugc_approved TINYINT(1) DEFAULT 1,
  is_featured TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS programs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  name VARCHAR(220) NOT NULL,
  short_code VARCHAR(20),
  degree_type ENUM('BSc','BA','BBA','B.Arch','LLB','MBBS','BPharm','BDS','Other') DEFAULT 'BSc',
  duration INT DEFAULT 4,
  total_credits INT,
  semesters INT DEFAULT 8,
  total_fee DECIMAL(12,2),
  per_sem_fee DECIMAL(10,2),
  admission_fee DECIMAL(10,2),
  min_aggregate DECIMAL(5,2),
  min_ssc DECIMAL(3,2),
  min_hsc DECIMAL(3,2),
  seats INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS scholarships (
  id INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  title VARCHAR(200),
  description TEXT,
  min_ssc DECIMAL(3,2),
  min_hsc DECIMAL(3,2),
  waiver_pct INT,
  applies_to VARCHAR(200) DEFAULT 'ALL',
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS facilities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  facility VARCHAR(100),
  icon VARCHAR(50),
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS admission_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  university_id INT NOT NULL,
  session_name VARCHAR(120),
  app_start DATE,
  app_deadline DATE,
  exam_date DATE,
  result_date DATE,
  semester VARCHAR(60),
  status ENUM('upcoming','ongoing','closed') DEFAULT 'upcoming',
  FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE CASCADE
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  university_id INT NOT NULL,
  program_id INT NOT NULL,
  session_id INT,
  app_number VARCHAR(30) UNIQUE,
  ssc_roll VARCHAR(20),
  ssc_reg  VARCHAR(20),
  ssc_year INT,
  ssc_board VARCHAR(60),
  ssc_gpa  DECIMAL(3,2),
  hsc_roll VARCHAR(20),
  hsc_reg  VARCHAR(20),
  hsc_year INT,
  hsc_board VARCHAR(60),
  hsc_gpa  DECIMAL(3,2),
  status ENUM('submitted','info_verified','eligible','ineligible','exam_scheduled','passed','failed','admitted','rejected') DEFAULT 'submitted',
  admin_approved TINYINT(1) DEFAULT 0,
  exam_center VARCHAR(200),
  exam_date DATETIME,
  exam_roll VARCHAR(30),
  obtained_marks DECIMAL(6,2),
  total_marks DECIMAL(6,2) DEFAULT 100,
  result_status ENUM('pending','passed','failed') DEFAULT 'pending',
  notes TEXT,
  applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (university_id) REFERENCES universities(id),
  FOREIGN KEY (program_id) REFERENCES programs(id)
)");

$app_new_cols = [
    'ssc_roll VARCHAR(20)', 'ssc_reg VARCHAR(20)', 'ssc_year INT',
    'ssc_board VARCHAR(60)', 'ssc_gpa DECIMAL(3,2)',
    'hsc_roll VARCHAR(20)', 'hsc_reg VARCHAR(20)', 'hsc_year INT',
    'hsc_board VARCHAR(60)', 'hsc_gpa DECIMAL(3,2)',
    'admin_approved TINYINT(1) DEFAULT 0',
];
foreach ($app_new_cols as $col_def) {
    $col_name = trim(explode(' ', $col_def)[0]);
    $chk = mysqli_query($conn, "SHOW COLUMNS FROM applications LIKE '$col_name'");
    if ($chk && mysqli_num_rows($chk) === 0) {
        mysqli_query($conn, "ALTER TABLE applications ADD COLUMN $col_def");
    }
}

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS saved_universities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  university_id INT NOT NULL,
  saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_save(user_id, university_id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (university_id) REFERENCES universities(id)
)");

/* ============================================================
   SEED DEFAULT ADMIN
   Seeds BOTH email variants so either login works.
   Password for both: admin123
   ============================================================ */
$h = password_hash('admin123', PASSWORD_DEFAULT);

// Primary admin: admin@admissionmatrix.edu.bd
$adm1 = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM users WHERE email='admin@admissionmatrix.edu.bd' LIMIT 1"));
if (!$adm1) {
    mysqli_query($conn,
        "INSERT INTO users(full_name,email,password,role,status)
         VALUES('Super Admin','admin@admissionmatrix.edu.bd','$h','admin','approved')");
}

// Alias admin: admin@uniguide.edu.bd  (used in the existing admin panel UI)
$adm2 = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM users WHERE email='admin@uniguide.edu.bd' LIMIT 1"));
if (!$adm2) {
    mysqli_query($conn,
        "INSERT INTO users(full_name,email,password,role,status)
         VALUES('Super Admin','admin@uniguide.edu.bd','$h','admin','approved')");
}

/* ============================================================
   SEED SAMPLE UNIVERSITIES  (only if empty)
   ============================================================ */
$cnt = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM universities"))['c'];
if ($cnt === 0) {

    $unis = [
        ['BRAC University','BRACU','Dhaka','66 Mohakhali, Dhaka-1212','02-9844051','info@bracu.ac.bd','https://www.bracu.ac.bd',2001,'BRAC University is one of the leading private universities in Bangladesh, committed to quality education, research and development.',1,1],
        ['North South University','NSU','Dhaka','Plot 15, Block B, Bashundhara R/A, Dhaka-1229','02-55668200','admission@northsouth.edu','https://www.northsouth.edu',1992,'The first private university of Bangladesh, NSU is recognized for academic excellence and its modern campus.',1,1],
        ['American International University Bangladesh','AIUB','Dhaka','408/1 Kuril Vishwa Road, Dhaka-1229','02-8816002','info@aiub.edu','https://www.aiub.edu',1994,'AIUB is modeled on American educational standards to ensure highest quality education for Bangladeshi students.',1,1],
        ['East West University','EWU','Dhaka','A/2 Jahurul Islam City, Aftabnagar, Dhaka','02-8836489','info@ewubd.edu','https://www.ewubd.edu',1996,'EWU is committed to excellence in education and research with a diverse student body.',0,0],
        ['Daffodil International University','DIU','Dhaka','Birulia, Ashulia, Savar, Dhaka-1216','02-9138234','info@daffodilvarsity.edu.bd','https://www.daffodilvarsity.edu.bd',2002,'DIU is known for its entrepreneurship culture and industry-focused curriculum.',0,0],
        ['Independent University Bangladesh','IUB','Dhaka','Plot 16, Block B, Bashundhara R/A, Dhaka-1229','02-8432026','info@iub.edu.bd','https://www.iub.edu.bd',1993,'IUB offers world-class education with experienced faculty and modern infrastructure.',0,0],
        ['University of Asia Pacific','UAP','Dhaka','74/A Green Road, Farmgate, Dhaka-1215','02-9143279','info@uap-bd.edu','https://www.uap-bd.edu',1996,'UAP provides quality education in engineering, architecture, business and pharmacy.',0,0],
        ['Premier University','PU','Chittagong','106 Agrabad C/A, Chittagong','031-2512490','info@puc.ac.bd','https://www.puc.ac.bd',2002,'Premier University is a leading private university in Chittagong.',0,0],
    ];

    $uid_map = [];
    foreach ($unis as $u) {
        $nm  = mysqli_real_escape_string($conn, $u[0]);
        $ds  = mysqli_real_escape_string($conn, $u[8]);
        $ugc = (int)$u[9];
        $ft  = (int)$u[10];
        mysqli_query($conn,
            "INSERT INTO universities(name,short_name,district,location,address,phone,email,website,established,description,ugc_approved,is_featured)
             VALUES('$nm','{$u[1]}','{$u[2]}','{$u[3]}','{$u[3]}','{$u[4]}','{$u[5]}','{$u[6]}',{$u[7]},'$ds',$ugc,$ft)"
        );
        $uid_map[$u[1]] = (int)mysqli_insert_id($conn);
    }

    $b = $uid_map['BRACU'];
    $n = $uid_map['NSU'];
    $a = $uid_map['AIUB'];
    $d = $uid_map['DIU'];

    $all_progs = [
        [$b,'Computer Science & Engineering','CSE','BSc',4,136,8,820000,102500,10000,8.0,3.5,4.0,120],
        [$b,'Electrical & Electronic Engineering','EEE','BSc',4,136,8,820000,102500,10000,7.5,3.0,3.5,80],
        [$b,'Business Administration','BBA','BBA',4,126,8,680000,85000,8000,7.0,3.0,3.0,200],
        [$b,'Architecture','ARCH','B.Arch',5,192,10,1100000,110000,12000,8.0,3.5,4.0,50],
        [$b,'Economics & Social Sciences','ESS','BA',4,126,8,580000,72500,7000,7.0,3.0,3.0,100],
        [$n,'Computer Science & Engineering','CSE','BSc',4,136,8,960000,120000,12000,8.0,3.5,4.0,150],
        [$n,'Electrical & Computer Engineering','ECE','BSc',4,136,8,960000,120000,12000,7.5,3.5,3.5,80],
        [$n,'Business Administration','BBA','BBA',4,120,8,720000,90000,10000,7.0,3.0,3.5,300],
        [$n,'Public Health','PH','BSc',4,126,8,680000,85000,9000,7.5,3.5,3.5,60],
        [$n,'English','ENG','BA',4,120,8,540000,67500,7000,7.0,3.0,3.0,80],
        [$a,'Computer Science','CS','BSc',4,130,8,780000,97500,9000,7.5,3.0,3.5,200],
        [$a,'Electrical & Electronic Engineering','EEE','BSc',4,136,8,800000,100000,9000,7.5,3.0,3.5,100],
        [$a,'Business Administration','BBA','BBA',4,126,8,620000,77500,8000,7.0,3.0,3.0,250],
        [$d,'Computer Science & Engineering','CSE','BSc',4,136,8,560000,70000,7000,7.0,3.0,3.0,200],
        [$d,'Business Administration','BBA','BBA',4,120,8,480000,60000,6000,6.5,2.5,3.0,250],
        [$d,'Textile Engineering','TE','BSc',4,136,8,600000,75000,7000,7.0,3.0,3.0,80],
    ];
    foreach ($all_progs as $p) {
        mysqli_query($conn,
            "INSERT INTO programs(university_id,name,short_code,degree_type,duration,total_credits,semesters,total_fee,per_sem_fee,admission_fee,min_aggregate,min_ssc,min_hsc,seats)
             VALUES({$p[0]},'{$p[1]}','{$p[2]}','{$p[3]}',{$p[4]},{$p[5]},{$p[6]},{$p[7]},{$p[8]},{$p[9]},{$p[10]},{$p[11]},{$p[12]},{$p[13]})"
        );
    }

    $schs = [
        [$b,'Golden GPA Scholarship','Full waiver for GPA 5.00 in both SSC & HSC',5.00,5.00,100,'ALL'],
        [$b,'Merit Scholarship Tier A','50% waiver for outstanding results',4.50,4.75,50,'ALL'],
        [$b,'Merit Scholarship Tier B','25% waiver',4.00,4.50,25,'ALL'],
        [$n,'Golden GPA Scholarship','100% tuition waiver for GPA 5 holders',5.00,5.00,100,'ALL'],
        [$n,'Vice Chancellor Award','40% waiver',4.50,4.50,40,'ALL'],
        [$n,'Merit Scholarship B','25% waiver',4.00,4.25,25,'ALL'],
        [$a,'President Scholarship','100% waiver — GPA 5 both boards',5.00,5.00,100,'ALL'],
        [$a,'Half Scholarship','50% waiver',4.50,4.50,50,'ALL'],
        [$d,'Full Scholarship','100% fee waiver',5.00,5.00,100,'ALL'],
        [$d,'50% Scholarship','Half fee waiver',4.50,4.00,50,'ALL'],
    ];
    foreach ($schs as $s) {
        mysqli_query($conn,
            "INSERT INTO scholarships(university_id,title,description,min_ssc,min_hsc,waiver_pct,applies_to)
             VALUES({$s[0]},'{$s[1]}','{$s[2]}',{$s[3]},{$s[4]},{$s[5]},'{$s[6]}')"
        );
    }

    $facs = [
        [$b,[['Central Library','fa-book-open'],['High-Speed WiFi','fa-wifi'],['Medical Center','fa-hospital'],['Cafeteria','fa-utensils'],['Sports Complex','fa-futbol'],['Research Lab','fa-flask'],['Gymnasium','fa-dumbbell'],['Transport','fa-bus']]],
        [$n,[['Central Library','fa-book-open'],['WiFi Campus','fa-wifi'],['Health Center','fa-hospital'],['Food Court','fa-utensils'],['Swimming Pool','fa-water'],['Research Center','fa-microscope'],['Student Lounge','fa-couch'],['Shuttle Bus','fa-bus']]],
        [$a,[['Library','fa-book-open'],['WiFi','fa-wifi'],['Clinic','fa-hospital'],['Cafeteria','fa-utensils'],['Sports Ground','fa-futbol'],['Computer Lab','fa-laptop']]],
        [$d,[['Digital Library','fa-book-open'],['Smart Campus WiFi','fa-wifi'],['Medical Room','fa-hospital'],['Cafeteria','fa-utensils'],['Sports Zone','fa-futbol'],['Innovation Lab','fa-lightbulb']]],
    ];
    foreach ($facs as $fd) {
        foreach ($fd[1] as $f) {
            mysqli_query($conn,
                "INSERT INTO facilities(university_id,facility,icon) VALUES({$fd[0]},'{$f[0]}','{$f[1]}')"
            );
        }
    }

    foreach ([$b, $n, $a, $d] as $us) {
        mysqli_query($conn,
            "INSERT INTO admission_sessions(university_id,session_name,app_start,app_deadline,exam_date,result_date,semester,status)
             VALUES($us,'Fall 2026','2026-05-01','2026-07-20','2026-07-28','2026-08-08','Fall 2026','upcoming')"
        );
    }
}

/* ============================================================
   HELPER FUNCTIONS
   ============================================================ */
function isLoggedIn()  { return isset($_SESSION['uid']); }
function isAdmin()     { return isset($_SESSION['role'])    && $_SESSION['role']    === 'admin';    }
function isApproved()  { return isset($_SESSION['ustatus']) && $_SESSION['ustatus'] === 'approved'; }
function redirect($u)  { header("Location: $u"); exit(); }
function e($v)         { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
function san($c, $v)   { return mysqli_real_escape_string($c, trim($v)); }
function calcAgg($s,$h){ return ($s * 2) + ($h * 2); }

function statusBadge($s) {
    $m = [
        'submitted'     => ['#fff3cd','#856404','Submitted'],
        'info_verified' => ['#cff4fc','#055160','Info Verified'],
        'eligible'      => ['#d1e7dd','#0f5132','Eligible'],
        'ineligible'    => ['#f8d7da','#842029','Ineligible'],
        'exam_scheduled'=> ['#fff3cd','#664d03','Exam Scheduled'],
        'passed'        => ['#d1e7dd','#0f5132','Passed'],
        'failed'        => ['#f8d7da','#842029','Failed'],
        'admitted'      => ['#d1e7dd','#0a3622','✓ Admitted'],
        'rejected'      => ['#f8d7da','#842029','Rejected'],
        'pending'       => ['#fff3cd','#856404','Pending'],
        'approved'      => ['#d1e7dd','#0f5132','Approved'],
        'upcoming'      => ['#cff4fc','#055160','Upcoming'],
        'ongoing'       => ['#d1e7dd','#0f5132','Ongoing'],
        'closed'        => ['#f8d7da','#842029','Closed'],
    ];
    $d = $m[$s] ?? ['#f1f5f9','#475569', ucfirst($s)];
    return "<span style='background:{$d[0]};color:{$d[1]};padding:3px 11px;"
         . "font-size:0.72rem;font-weight:800;text-transform:uppercase;"
         . "letter-spacing:0.5px;display:inline-block;'>{$d[2]}</span>";
}
?>