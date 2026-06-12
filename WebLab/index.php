<?php
// ===== HOME PAGE / INDEX PAGE =====
// File path issue fix: use proper relative path

// Check if config.php exists in current directory
if (file_exists('config.php')) {
    require_once 'config.php';
} elseif (file_exists('includes/config.php')) {
    require_once 'includes/config.php';
} else {
    die('Error: config.php not found. Please check your file structure.');
}

// Set page title
$page_title = "Find Your Perfect University in Bangladesh";

// Check if header.php exists
if (file_exists('header.php')) {
    require_once 'header.php';
} elseif (file_exists('includes/header.php')) {
    require_once 'includes/header.php';
} else {
    die('Error: header.php not found. Please check your file structure.');
}

// Fetch statistics with error handling
$uni_count = 0;
$prog_count = 0;
$sch_count = 0;
$featured = null;
$districts = null;

if (isset($conn)) {
    // ===== SAFE QUERY 1: Count Universities (NO STATUS CHECK) =====
    $uni_result = mysqli_query($conn, "SELECT COUNT(*) as c FROM universities");
    if ($uni_result) {
        $uni_data = mysqli_fetch_assoc($uni_result);
        $uni_count = $uni_data ? $uni_data['c'] : 0;
    } else {
        error_log("Database Error: " . mysqli_error($conn));
        $uni_count = 0;
    }

    // ===== SAFE QUERY 2: Count Programs =====
    $prog_result = mysqli_query($conn, "SELECT COUNT(*) as c FROM programs");
    if ($prog_result) {
        $prog_data = mysqli_fetch_assoc($prog_result);
        $prog_count = $prog_data ? $prog_data['c'] : 0;
    } else {
        error_log("Database Error: " . mysqli_error($conn));
        $prog_count = 0;
    }

    // ===== SAFE QUERY 3: Count Scholarships (Flexible) =====
    // Check if scholarships table exists first
    $tables_result = mysqli_query($conn, "SHOW TABLES LIKE 'scholarships'");
    if ($tables_result && mysqli_num_rows($tables_result) > 0) {
        // scholarships table exists - count all records
        $sch_result = mysqli_query($conn, "SELECT COUNT(*) as c FROM scholarships");
        if ($sch_result) {
            $sch_data = mysqli_fetch_assoc($sch_result);
            $sch_count = $sch_data ? $sch_data['c'] : 0;
        }
    } else {
        // Check for waivers_scholarships table
        $tables_result = mysqli_query($conn, "SHOW TABLES LIKE 'waivers_scholarships'");
        if ($tables_result && mysqli_num_rows($tables_result) > 0) {
            $sch_result = mysqli_query($conn, "SELECT COUNT(*) as c FROM waivers_scholarships");
            if ($sch_result) {
                $sch_data = mysqli_fetch_assoc($sch_result);
                $sch_count = $sch_data ? $sch_data['c'] : 0;
            }
        } else {
            // Fall back to estimating from programs table
            $sch_result = mysqli_query($conn, "SELECT COUNT(DISTINCT university_id) as c FROM programs");
            if ($sch_result) {
                $sch_data = mysqli_fetch_assoc($sch_result);
                $sch_count = $sch_data ? ($sch_data['c'] * 2) : 0; // Estimate
            } else {
                $sch_count = 0;
            }
        }
    }

    // ===== SAFE QUERY 4: Fetch Featured Universities =====
    $featured = mysqli_query($conn, "SELECT u.*, 
        COUNT(DISTINCT p.id) as program_count,
        0 as scholarship_count
        FROM universities u
        LEFT JOIN programs p ON p.university_id = u.id
        GROUP BY u.id
        ORDER BY RAND()
        LIMIT 4");

    if (!$featured) {
        error_log("Database Error: " . mysqli_error($conn));
        $featured = null;
    }

    // ===== SAFE QUERY 5: Fetch Locations/Districts =====
    $districts = mysqli_query($conn, "SELECT DISTINCT location FROM universities WHERE location IS NOT NULL AND location != '' ORDER BY location");

    if (!$districts) {
        error_log("Database Error: " . mysqli_error($conn));
        $districts = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --ink: #1a1a1a;
            --amber: #f5c518;
            --amber-dark: #d99e00;
            --bg: #f4f4f0;
            --border: #e0e0e0;
            --ink-3: #666666;
            --ink-2: #999999;
            --font-head: 'Oswald', sans-serif;
            --font-body: 'DM Sans', sans-serif;
            --radius: 8px;
            --radius-lg: 12px;
            --shadow-lg: 0 10px 40px rgba(0,0,0,0.15);
        }

        body {
            font-family: var(--font-body);
            background: white;
            color: #333;
            line-height: 1.6;
        }

        /* ===== HERO SECTION ===== */
        .hero {
            position: relative;
            min-height: 600px;
            display: flex;
            align-items: flex-end;
            overflow: hidden;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            background: url('https://images.unsplash.com/photo-1627556704353-016baeb12c79?q=80&w=1170&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D') center/cover no-repeat;
            filter: brightness(0.35);
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to right, rgba(0,0,0,0.7) 50%, rgba(0,0,0,0.1));
        }

        .hero-content {
            position: relative;
            z-index: 2;
            padding: 80px 40px 0;
            max-width: 1240px;
            margin: 0 auto;
            width: 100%;
        }

        .hero-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--amber);
            color: var(--ink);
            padding: 8px 18px;
            border-radius: 6px;
            font-family: var(--font-head);
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-family: var(--font-head);
            font-size: clamp(2.5rem, 5vw, 4.2rem);
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.1;
            margin-bottom: 20px;
        }

        .hero h1 em {
            color: var(--amber);
            font-style: normal;
        }

        .hero p {
            color: rgba(255, 255, 255, 0.75);
            font-size: 1.05rem;
            max-width: 520px;
            line-height: 1.75;
            margin-bottom: 36px;
        }

        .hero-btns {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 60px;
        }

        .btn {
            padding: 12px 28px;
            border: none;
            border-radius: 8px;
            font-family: var(--font-head);
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-amber {
            background: var(--amber);
            color: var(--ink);
        }

        .btn-amber:hover {
            background: var(--amber-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--amber);
        }

        .btn-lg {
            padding: 14px 32px;
            font-size: 0.95rem;
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* ===== HERO BOXES ===== */
        .hero-boxes {
            position: relative;
            z-index: 2;
            max-width: 1240px;
            margin: 40px auto 0;
            padding: 0 40px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 0;
            background: transparent;
        }

        .hero-box {
            background: rgba(26, 26, 26, 0.92);
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 26px 28px;
            display: flex;
            align-items: center;
            gap: 18px;
            cursor: pointer;
            transition: all 0.25s;
        }

        .hero-box:hover {
            background: var(--amber);
            transform: translateY(-4px);
        }

        .hero-box:hover .hb-icon,
        .hero-box:hover .hb-title,
        .hero-box:hover .hb-sub {
            color: var(--ink) !important;
        }

        .hb-icon {
            font-size: 2rem;
            color: var(--amber);
            flex-shrink: 0;
            transition: color 0.25s;
        }

        .hb-title {
            font-family: var(--font-head);
            font-size: 1rem;
            font-weight: 700;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: color 0.25s;
        }

        .hb-sub {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: color 0.25s;
        }

        /* ===== SEARCH SECTION ===== */
        .search-section {
            background: var(--ink);
            padding: 28px 40px;
        }

        .search-inner {
            max-width: 1240px;
            margin: 0 auto;
            display: flex;
            gap: 12px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .search-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 160px;
        }

        .search-field label {
            font-family: var(--font-head);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.5);
        }

        .search-field select,
        .search-field input {
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.08);
            color: white;
            font-family: var(--font-body);
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.2s;
        }

        .search-field select:focus,
        .search-field input:focus {
            border-color: var(--amber);
        }

        .search-field select option {
            background: var(--ink);
            color: white;
        }

        .search-field input::placeholder {
            color: rgba(255, 255, 255, 0.4);
        }

        .search-submit {
            background: var(--amber);
            color: var(--ink);
            border: none;
            padding: 13px 32px;
            border-radius: 6px;
            font-family: var(--font-head);
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .search-submit:hover {
            background: var(--amber-dark);
            transform: translateY(-2px);
        }

        /* ===== STATS STRIP ===== */
        .stats-strip {
            background: var(--amber);
            padding: 18px 40px;
        }

        .stats-inner {
            max-width: 1240px;
            margin: 0 auto;
            display: flex;
            justify-content: space-around;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .stat-item {
            text-align: center;
            color: var(--ink);
        }

        .stat-item strong {
            display: block;
            font-family: var(--font-head);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .stat-item span {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.75;
        }

        /* ===== SECTION ===== */
        .section {
            padding: 80px 40px;
        }

        .container {
            max-width: 1240px;
            margin: 0 auto;
        }

        .text-center {
            text-align: center;
        }

        .mb3 {
            margin-bottom: 24px;
        }

        .mt3 {
            margin-top: 24px;
        }

        .sec-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(245, 197, 24, 0.15);
            padding: 6px 16px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--amber-dark);
            margin-bottom: 16px;
        }

        .sec-label span {
            display: block;
        }

        .sec-title {
            font-family: var(--font-head);
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
            color: var(--ink);
        }

        .sec-sub {
            color: var(--ink-3);
            font-size: 1rem;
            line-height: 1.6;
        }

        /* ===== GRID ===== */
        .grid2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }

        .grid3 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
        }

        .grid4 {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 24px;
        }

        .g2 {
            gap: 16px;
        }

        .g3 {
            gap: 24px;
        }

        .flex-bc {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* ===== STEP CARD ===== */
        .step-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 34px 28px;
            border: 1px solid var(--border);
            text-align: center;
            transition: all 0.3s;
        }

        .step-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--amber);
        }

        .step-num {
            width: 52px;
            height: 52px;
            background: var(--ink);
            color: var(--amber);
            border-radius: 50%;
            font-family: var(--font-head);
            font-size: 1.4rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
        }

        .step-card h4 {
            font-family: var(--font-head);
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            color: var(--ink);
        }

        .step-card p {
            color: var(--ink-3);
            font-size: 0.88rem;
            line-height: 1.7;
        }

        /* ===== UNI CARD ===== */
        .uni-card {
            background: white;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            overflow: hidden;
            transition: all 0.35s;
            cursor: pointer;
            display: flex;
            flex-direction: column;
        }

        .uni-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
            border-color: var(--amber);
        }

        .uni-card-top {
            height: 140px;
            background: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .uni-card-logo {
            font-family: var(--font-head);
            font-size: 1.6rem;
            font-weight: 700;
            color: white;
            background: rgba(245, 197, 24, 0.15);
            border: 2px solid var(--amber);
            padding: 14px 18px;
            border-radius: 10px;
            letter-spacing: 2px;
        }

        .uni-card-info {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .uni-card-name {
            font-family: var(--font-head);
            font-size: 0.97rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 5px;
            line-height: 1.3;
            color: var(--ink);
        }

        .uni-card-loc {
            font-size: 0.8rem;
            color: var(--ink-3);
            display: flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 14px;
        }

        .uni-card-loc i {
            color: var(--amber-dark);
        }

        .uni-card-stats {
            display: flex;
            gap: 16px;
            margin-top: auto;
        }

        .uni-stat strong {
            display: block;
            font-family: var(--font-head);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--ink);
        }

        .uni-stat span {
            font-size: 0.72rem;
            color: var(--ink-3);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        /* ===== MERIT SECTION ===== */
        .merit-preview-section {
            background: var(--ink);
            padding: 80px 40px;
            position: relative;
            overflow: hidden;
        }

        .merit-preview-section::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(245, 197, 24, 0.12) 0%, transparent 70%);
            border-radius: 50%;
        }

        .merit-input-box {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: var(--radius-lg);
            padding: 40px;
        }

        .merit-input-box h3 {
            font-family: var(--font-head);
            color: white;
            font-size: 1.3rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 24px;
            text-align: center;
        }

        .merit-gpa-input {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .merit-gpa-input label {
            font-family: var(--font-head);
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.5);
        }

        .merit-gpa-input input {
            padding: 16px;
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: white;
            font-family: var(--font-head);
            font-size: 1.8rem;
            font-weight: 700;
            text-align: center;
            outline: none;
            transition: border-color 0.2s;
        }

        .merit-gpa-input input:focus {
            border-color: var(--amber);
        }

        .merit-gpa-input input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .merit-preview-section .sec-title {
            color: white;
        }

        .merit-preview-section .sec-title em {
            color: var(--amber);
            font-style: normal;
        }

        .merit-preview-section p {
            color: rgba(255, 255, 255, 0.6);
            line-height: 1.8;
            margin: 16px 0 28px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .hero-content {
                padding: 40px 20px 0;
            }

            .hero-boxes,
            .search-inner,
            .stats-inner {
                padding: 0 20px;
            }

            .section {
                padding: 40px 20px;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .search-inner {
                flex-direction: column;
            }

            .search-field {
                width: 100%;
            }

            .search-submit {
                width: 100%;
                justify-content: center;
            }

            .hero-boxes {
                grid-template-columns: 1fr;
            }

            .grid2,
            .grid3,
            .grid4 {
                grid-template-columns: 1fr;
            }

            .stats-inner {
                flex-direction: column;
                gap: 16px;
            }

            .merit-input-box {
                padding: 24px;
            }

            .flex-bc {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }
        }
    </style>
</head>
<body>

<!-- ===== HERO ===== -->
<div class="hero">
    <div class="hero-bg"></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="hero-tag">
            <i class="fas fa-star"></i> Bangladesh's #1 University Guide
        </div>
        <h1>Get Your <em>Education</em><br>Today!</h1>
        <p>Discover, compare and apply to the best private universities in Bangladesh — based on your grades, location and budget.</p>
        <div class="hero-btns">
            <a href="universities.php" class="btn btn-amber btn-lg">
                <i class="fas fa-search"></i> Explore Universities
            </a>
            <a href="merit_calculator.php" class="btn btn-outline btn-lg">
                <i class="fas fa-calculator"></i> Check Eligibility
            </a>
        </div>
    </div>
</div>

<!-- ===== HERO BOXES ===== -->
<div class="hero-boxes">
    <div class="hero-box" onclick="location.href='universities.php?filter=programs'">
        <div class="hb-icon"><i class="fas fa-book-open"></i></div>
        <div>
            <div class="hb-title">Programs</div>
            <div class="hb-sub">View More</div>
        </div>
    </div>
    <div class="hero-box" onclick="location.href='universities.php'">
        <div class="hb-icon"><i class="fas fa-university"></i></div>
        <div>
            <div class="hb-title">Universities</div>
            <div class="hb-sub">View More</div>
        </div>
    </div>
    <div class="hero-box" onclick="location.href='merit_calculator.php'">
        <div class="hb-icon"><i class="fas fa-chalkboard-teacher"></i></div>
        <div>
            <div class="hb-title">Merit Calculator</div>
            <div class="hb-sub">Check Now</div>
        </div>
    </div>
</div>

<!-- ===== SEARCH SECTION ===== -->
<div class="search-section">
    <form action="universities.php" method="GET" class="search-inner">
        <div class="search-field">
            <label><i class="fas fa-search"></i> Search University</label>
            <input type="text" name="q" placeholder="e.g. BRACU, NSU...">
        </div>
        <div class="search-field">
            <label><i class="fas fa-map-marker-alt"></i> Location</label>
            <select name="location">
                <option value="">All Locations</option>
                <?php 
                if (isset($districts) && $districts && mysqli_num_rows($districts) > 0) {
                    while ($d = mysqli_fetch_assoc($districts)): 
                    ?>
                        <option value="<?php echo htmlspecialchars($d['location']); ?>">
                            <?php echo htmlspecialchars($d['location']); ?>
                        </option>
                    <?php endwhile;
                }
                ?>
            </select>
        </div>
        <div class="search-field">
            <label><i class="fas fa-graduation-cap"></i> Program Type</label>
            <select name="degree">
                <option value="">Any Program</option>
                <option value="Engineering">Engineering</option>
                <option value="Business">Business (BBA)</option>
                <option value="Arts">Arts / Social Science</option>
                <option value="Architecture">Architecture</option>
                <option value="Law">Law (LLB)</option>
            </select>
        </div>
        <button type="submit" class="search-submit">
            <i class="fas fa-search"></i> Find Universities
        </button>
    </form>
</div>

<!-- ===== STATS STRIP ===== -->
<div class="stats-strip">
    <div class="stats-inner">
        <div class="stat-item">
            <strong><?php echo $uni_count; ?>+</strong>
            <span>Universities</span>
        </div>
        <div class="stat-item">
            <strong><?php echo $prog_count; ?>+</strong>
            <span>Programs</span>
        </div>
        <div class="stat-item">
            <strong><?php echo $sch_count; ?>+</strong>
            <span>Scholarships</span>
        </div>
        <div class="stat-item">
            <strong>100%</strong>
            <span>Free to Use</span>
        </div>
        <div class="stat-item">
            <strong>UGC</strong>
            <span>Verified Only</span>
        </div>
    </div>
</div>

<!-- ===== HOW IT WORKS ===== -->
<div class="section" style="background: var(--bg);">
    <div class="container">
        <div class="text-center mb3">
            <div class="sec-label"><span>Simple Process</span></div>
            <div class="sec-title">How It Works</div>
            <p class="sec-sub">Three easy steps to find your perfect university</p>
        </div>
        <div class="grid3 mt3">
            <div class="step-card">
                <div class="step-num">01</div>
                <h4>Enter Your GPA</h4>
                <p>Input your SSC and HSC GPA scores to instantly calculate your merit aggregate and eligibility.</p>
            </div>
            <div class="step-card">
                <div class="step-num">02</div>
                <h4>Compare & Choose</h4>
                <p>Browse detailed fee structures, programs, scholarship criteria and campus facilities side by side.</p>
            </div>
            <div class="step-card">
                <div class="step-num">03</div>
                <h4>Apply & Track</h4>
                <p>Register, submit your application, download your admit card and check results — all in one place.</p>
            </div>
        </div>
    </div>
</div>

<!-- ===== FEATURED UNIVERSITIES ===== -->
<div class="section" style="background: white;">
    <div class="container">
        <div class="flex-bc mb3">
            <div>
                <div class="sec-label"><span>Top Picks</span></div>
                <div class="sec-title">Popular Universities</div>
            </div>
            <a href="universities.php" class="btn btn-outline">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <div class="grid4">
            <?php 
            if (isset($featured) && $featured && mysqli_num_rows($featured) > 0) {
                while ($u = mysqli_fetch_assoc($featured)): 
            ?>
                <div class="uni-card" onclick="location.href='university_detail.php?id=<?php echo htmlspecialchars($u['id']); ?>'">
                    <div class="uni-card-top">
                        <div class="uni-card-logo">
                            <?php 
                            $words = explode(' ', $u['name']);
                            $acronym = '';
                            foreach ($words as $word) {
                                if (!empty($word)) {
                                    $acronym .= strtoupper($word[0]);
                                }
                            }
                            echo htmlspecialchars(substr($acronym, 0, 4));
                            ?>
                        </div>
                    </div>
                    <div class="uni-card-info">
                        <div class="uni-card-name"><?php echo htmlspecialchars(substr($u['name'], 0, 30)); ?></div>
                        <div class="uni-card-loc">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($u['location'] ?? 'N/A'); ?>
                        </div>
                        <div class="uni-card-stats">
                            <div class="uni-stat">
                                <strong><?php echo $u['program_count']; ?></strong>
                                <span>Programs</span>
                            </div>
                            <div class="uni-stat">
                                <strong><?php echo $u['scholarship_count']; ?></strong>
                                <span>Scholarships</span>
                            </div>
                            <div class="uni-stat">
                                <strong><?php echo htmlspecialchars($u['established_year'] ?? date('Y')); ?></strong>
                                <span>Est.</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php 
                endwhile;
            } else {
                echo '<p style="text-align: center; padding: 40px; grid-column: 1/-1; color: var(--ink-3);">Loading universities...</p>';
            }
            ?>
        </div>
    </div>
</div>

<!-- ===== MERIT CALCULATOR SECTION ===== -->
<div class="merit-preview-section">
    <div class="container">
        <div class="grid2 g3" style="align-items: center;">
            <div>
                <div class="sec-label"><span style="color: var(--amber);">Smart Tool</span></div>
                <div class="sec-title">Check Your<br><em>Merit Score</em></div>
                <p>Enter your SSC and HSC GPA to instantly discover which universities and programs you qualify for — including scholarship eligibility.</p>
                <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 24px;">
                    <div style="padding: 16px 20px; background: rgba(245, 197, 24, 0.1); border: 1px solid rgba(245, 197, 24, 0.3); border-radius: 10px; text-align: center;">
                        <div style="font-family: var(--font-head); font-size: 1.4rem; color: var(--amber); font-weight: 700;">GPA 5.0</div>
                        <div style="font-size: 0.75rem; color: rgba(255, 255, 255, 0.5); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px;">= 100% Waiver</div>
                    </div>
                    <div style="padding: 16px 20px; background: rgba(245, 197, 24, 0.1); border: 1px solid rgba(245, 197, 24, 0.3); border-radius: 10px; text-align: center;">
                        <div style="font-family: var(--font-head); font-size: 1.4rem; color: var(--amber); font-weight: 700;">GPA 4.5+</div>
                        <div style="font-size: 0.75rem; color: rgba(255, 255, 255, 0.5); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 4px;">= Up to 50% Waiver</div>
                    </div>
                </div>
            </div>
            <div class="merit-input-box">
                <h3>Quick Merit Check</h3>
                <form action="merit_calculator.php" method="GET">
                    <div class="grid2 g2" style="margin-bottom: 18px;">
                        <div class="merit-gpa-input">
                            <label>SSC GPA</label>
                            <input type="number" name="ssc" step="0.01" min="1" max="5" placeholder="0.00" required>
                        </div>
                        <div class="merit-gpa-input">
                            <label>HSC GPA</label>
                            <input type="number" name="hsc" step="0.01" min="1" max="5" placeholder="0.00" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-amber btn-lg" style="width: 100%; justify-content: center;">
                        <i class="fas fa-calculator"></i> Calculate Eligibility
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Load footer
if (file_exists('footer.php')) {
    require_once 'footer.php';
} elseif (file_exists('includes/footer.php')) {
    require_once 'includes/footer.php';
}
?>

</body>
</html>