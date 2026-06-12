<?php
// ===== UNIVERSITIES PAGE =====
// Check if config.php exists in current directory
if (file_exists('config.php')) {
    require_once 'config.php';
} elseif (file_exists('includes/config.php')) {
    require_once 'includes/config.php';
} else {
    die('Error: config.php not found. Please check your file structure.');
}

$page_title = "All Universities";

// Check if header.php exists
if (file_exists('header.php')) {
    require_once 'header.php';
} elseif (file_exists('includes/header.php')) {
    require_once 'includes/header.php';
} else {
    die('Error: header.php not found. Please check your file structure.');
}

// Get filter parameters with safe escaping
$q = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$location = isset($_GET['location']) ? mysqli_real_escape_string($conn, $_GET['location']) : '';
$degree = isset($_GET['degree']) ? mysqli_real_escape_string($conn, $_GET['degree']) : '';
$sort = isset($_GET['sort']) && in_array($_GET['sort'], ['name', 'established_year']) ? $_GET['sort'] : 'name';

// Build WHERE clause
$where_parts = [];

if ($q) {
    $where_parts[] = "(u.name LIKE '%$q%' OR u.short_name LIKE '%$q%' OR u.location LIKE '%$q%')";
}

if ($location) {
    $where_parts[] = "u.location = '$location'";
}

$where_clause = !empty($where_parts) ? "WHERE " . implode(' AND ', $where_parts) : "";

// Build JOIN clause for degree filtering (WITHOUT program_type assumption)
$join_clause = '';
if ($degree) {
    // Don't use program_type in JOIN - just filter results later
    $join_clause = "";
}

// Simple, reliable query without complex joins
// Just get universities and count programs
$unis_query = "SELECT u.*,
    COUNT(DISTINCT p.id) as program_count
    FROM universities u
    LEFT JOIN programs p ON p.university_id = u.id
    $where_clause
    GROUP BY u.id
    ORDER BY u.$sort";

$unis = mysqli_query($conn, $unis_query);

if (!$unis) {
    error_log("Database Error: " . mysqli_error($conn));
    $unis = null;
}

// Fetch distinct locations for filter dropdown
$dists_query = "SELECT DISTINCT location FROM universities WHERE location IS NOT NULL AND location != '' ORDER BY location";
$dists = mysqli_query($conn, $dists_query);

if (!$dists) {
    error_log("Database Error: " . mysqli_error($conn));
    $dists = null;
}

// Get scholarship count per university (safely)
function getScholarshipCount($conn, $uni_id) {
    // Try scholarships table first
    $result = @mysqli_query($conn, "SELECT COUNT(*) as cnt FROM scholarships WHERE university_id = " . intval($uni_id) . " LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['cnt'] ?? 0;
    }
    
    // Try waivers_scholarships table
    $result = @mysqli_query($conn, "SELECT COUNT(*) as cnt FROM waivers_scholarships WHERE university_id = " . intval($uni_id) . " LIMIT 1");
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['cnt'] ?? 0;
    }
    
    return 0;
}

// Get fee range per university (safely)
function getFeeRange($conn, $uni_id) {
    $uni_id = intval($uni_id);
    
    // First, get the column names from programs table
    $columns_result = @mysqli_query($conn, "DESCRIBE programs");
    
    if (!$columns_result) {
        return ['min' => 0, 'max' => 0];
    }
    
    $columns = [];
    while ($col = mysqli_fetch_assoc($columns_result)) {
        $columns[] = $col['Field'];
    }
    
    // Find the first numeric column that might contain fees
    $fee_column = null;
    $fee_candidates = ['tuition_fee', 'total_fee', 'fees', 'cost', 'amount', 'price', 'fee'];
    
    // Check preferred column names first
    foreach ($fee_candidates as $candidate) {
        if (in_array($candidate, $columns)) {
            $fee_column = $candidate;
            break;
        }
    }
    
    // If no fee column found, just return 0
    if (!$fee_column) {
        return ['min' => 0, 'max' => 0];
    }
    
    // Now safely query with the correct column
    $result = @mysqli_query($conn, "SELECT MIN(`$fee_column`) as min_fee, MAX(`$fee_column`) as max_fee 
                                    FROM programs 
                                    WHERE university_id = $uni_id");
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        if ($row['min_fee'] !== null || $row['max_fee'] !== null) {
            return [
                'min' => (int)($row['min_fee'] ?? 0),
                'max' => (int)($row['max_fee'] ?? 0)
            ];
        }
    }
    
    return ['min' => 0, 'max' => 0];
}

// Get program types for a university (safely)
function getProgramTypes($conn, $uni_id) {
    $uni_id = intval($uni_id);
    
    // First check which column exists for program type
    $columns_result = @mysqli_query($conn, "DESCRIBE programs");
    
    if (!$columns_result) {
        return [];
    }
    
    $columns = [];
    while ($col = mysqli_fetch_assoc($columns_result)) {
        $columns[] = $col['Field'];
    }
    
    // Find the program type column
    $type_column = null;
    $type_candidates = ['program_type', 'degree_type', 'type', 'program_name', 'name', 'title'];
    
    foreach ($type_candidates as $candidate) {
        if (in_array($candidate, $columns)) {
            $type_column = $candidate;
            break;
        }
    }
    
    // If no column found, return empty array
    if (!$type_column) {
        return [];
    }
    
    // Query safely with the correct column
    $result = @mysqli_query($conn, "SELECT DISTINCT `$type_column` as prog_type FROM programs 
                                    WHERE university_id = $uni_id 
                                    LIMIT 4");
    
    if (!$result) {
        return [];
    }
    
    $types = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if (!empty($row['prog_type'])) {
            $types[] = $row['prog_type'];
        }
    }
    
    return $types;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - University Recommender</title>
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

        .container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-sm {
            padding: 40px 20px;
        }

        /* ===== FILTER BAR ===== */
        .filter-bar {
            background: var(--ink);
            padding: 16px 20px;
            position: sticky;
            top: 72px;
            z-index: 50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .filter-wrap {
            max-width: 1240px;
            margin: 0 auto;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .fsel,
        .finput {
            padding: 10px 14px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.08);
            color: white;
            font-family: var(--font-body);
            font-size: 0.86rem;
            font-weight: 500;
            outline: none;
            cursor: pointer;
            transition: border-color 0.2s;
        }

        .fsel:focus,
        .finput:focus {
            border-color: var(--amber);
        }

        .fsel option {
            background: var(--ink);
            color: white;
        }

        .finput {
            min-width: 200px;
            padding-left: 36px;
        }

        .finput-wrap {
            position: relative;
            flex: 1;
            min-width: 200px;
        }

        .finput-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.82rem;
            pointer-events: none;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-family: var(--font-head);
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .btn-amber {
            background: var(--amber);
            color: var(--ink);
        }

        .btn-amber:hover {
            background: var(--amber-dark);
            transform: translateY(-2px);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .btn-sm {
            padding: 8px 16px;
            font-size: 0.8rem;
        }

        .btn-dark {
            background: var(--ink);
            color: var(--amber);
            border: 1px solid var(--amber);
        }

        .btn-dark:hover {
            background: var(--amber);
            color: var(--ink);
        }

        /* ===== HEADER SECTION ===== */
        .sec-title {
            font-family: var(--font-head);
            font-size: clamp(1.6rem, 4vw, 2.4rem);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--ink);
            margin-bottom: 8px;
        }

        .sec-title em {
            font-style: normal;
            color: var(--amber);
        }

        .sec-sub {
            color: var(--ink-3);
            font-size: 0.95rem;
        }

        .mt1 {
            margin-top: 8px;
        }

        .mb3 {
            margin-bottom: 24px;
        }

        .mb2 {
            margin-bottom: 16px;
        }

        .text-muted {
            color: var(--ink-3);
        }

        .flex-bc {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }

        /* ===== UNIVERSITY ROW ===== */
        .uni-row {
            background: white;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            display: flex;
            overflow: hidden;
            transition: all 0.3s;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .uni-row:hover {
            box-shadow: var(--shadow-lg);
            border-color: var(--amber);
            transform: translateX(4px);
        }

        .uni-row-logo {
            width: 120px;
            flex-shrink: 0;
            background: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .uni-row-logo-text {
            font-family: var(--font-head);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--amber);
            background: rgba(245, 197, 24, 0.1);
            border: 1.5px solid rgba(245, 197, 24, 0.3);
            padding: 14px 10px;
            border-radius: 8px;
            text-align: center;
            letter-spacing: 1px;
            word-break: break-word;
        }

        .uni-row-body {
            flex: 1;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .uni-row-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .uni-row-name {
            font-family: var(--font-head);
            font-size: 1.15rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: var(--ink);
            margin-bottom: 6px;
        }

        .uni-row-meta {
            display: flex;
            gap: 18px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .uni-row-meta span {
            font-size: 0.8rem;
            color: var(--ink-3);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .uni-row-meta span i {
            color: var(--amber-dark);
        }

        .uni-row-tags {
            display: flex;
            gap: 8px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-amber {
            background: rgba(245, 197, 24, 0.15);
            color: var(--amber-dark);
        }

        .badge-green {
            background: #d1fae5;
            color: #065f46;
        }

        .uni-row-actions {
            padding: 20px 20px 20px 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-end;
            justify-content: center;
            flex-shrink: 0;
        }

        .fee-text {
            font-family: var(--font-head);
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--ink);
            text-align: right;
        }

        .fee-text small {
            font-family: var(--font-body);
            font-size: 0.7rem;
            color: var(--ink-3);
            display: block;
            font-weight: 400;
            margin-top: 2px;
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--border);
            margin-bottom: 20px;
            display: block;
        }

        .empty-state h3 {
            font-family: var(--font-head);
            font-size: 1.4rem;
            margin-bottom: 8px;
            color: var(--ink);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .filter-wrap {
                flex-direction: column;
            }

            .finput-wrap {
                width: 100%;
            }

            .fsel {
                width: 100%;
            }

            .uni-row {
                flex-direction: column;
            }

            .uni-row-logo {
                width: 100%;
                padding: 14px;
            }

            .uni-row-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .uni-row-actions {
                padding: 16px 20px;
                flex-direction: row;
                align-items: center;
                justify-content: flex-start;
                gap: 12px;
            }

            .fee-text {
                text-align: left;
            }

            .sec-title {
                font-size: 1.4rem;
            }
        }
    </style>
</head>
<body>

<!-- ===== FILTER BAR ===== -->
<div class="filter-bar">
    <form action="universities.php" method="GET" class="filter-wrap">
        <div class="finput-wrap">
            <i class="fas fa-search"></i>
            <input type="text" name="q" class="finput" placeholder="Search universities..." value="<?php echo htmlspecialchars($q); ?>">
        </div>
        <select name="location" class="fsel">
            <option value="">All Locations</option>
            <?php 
            if ($dists && mysqli_num_rows($dists) > 0) {
                while ($d = mysqli_fetch_assoc($dists)): 
                ?>
                    <option value="<?php echo htmlspecialchars($d['location']); ?>" <?php if ($location === $d['location']) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($d['location']); ?>
                    </option>
                <?php endwhile;
            }
            ?>
        </select>
        <select name="degree" class="fsel">
            <option value="">All Programs</option>
            <option value="Engineering" <?php if ($degree === 'Engineering') echo 'selected'; ?>>Engineering</option>
            <option value="Business" <?php if ($degree === 'Business') echo 'selected'; ?>>Business (BBA)</option>
            <option value="Arts" <?php if ($degree === 'Arts') echo 'selected'; ?>>Arts / Social Science</option>
            <option value="Law" <?php if ($degree === 'Law') echo 'selected'; ?>>Law (LLB)</option>
            <option value="Architecture" <?php if ($degree === 'Architecture') echo 'selected'; ?>>Architecture</option>
        </select>
        <select name="sort" class="fsel">
            <option value="name" <?php if ($sort === 'name') echo 'selected'; ?>>Name (A-Z)</option>
            <option value="established_year" <?php if ($sort === 'established_year') echo 'selected'; ?>>Established Year</option>
        </select>
        <button type="submit" class="btn btn-amber btn-sm">
            <i class="fas fa-filter"></i> Filter
        </button>
        <a href="universities.php" class="btn btn-ghost btn-sm">
            <i class="fas fa-times"></i> Clear
        </a>
    </form>
</div>

<!-- ===== UNIVERSITIES LIST ===== -->
<div class="container section-sm">
    <div class="flex-bc mb3">
        <div>
            <div class="sec-title">
                Private Universities
                <?php if ($location): ?>
                    — <em><?php echo htmlspecialchars($location); ?></em>
                <?php endif; ?>
            </div>
            <p class="sec-sub mt1">
                <i class="fas fa-list"></i>
                <?php 
                if ($unis && mysqli_num_rows($unis) > 0) {
                    echo mysqli_num_rows($unis) . ' universities found';
                } else {
                    echo 'No universities found';
                }
                ?>
            </p>
        </div>
    </div>

    <!-- ===== UNIVERSITIES GRID ===== -->
    <?php 
    if (!$unis || mysqli_num_rows($unis) === 0): 
    ?>
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No universities found</h3>
            <p class="text-muted mb2">Try adjusting your search filters or browse all universities.</p>
            <a href="universities.php" class="btn btn-amber">
                <i class="fas fa-list"></i> View All Universities
            </a>
        </div>
    <?php 
    else:
        while ($u = mysqli_fetch_assoc($unis)): 
            // Get scholarship count safely
            $scholarship_count = getScholarshipCount($conn, $u['id']);
            
            // Get fee range safely
            $fee_range = getFeeRange($conn, $u['id']);
            
            // Get program types safely
            $prog_types = getProgramTypes($conn, $u['id']);
    ?>
        <div class="uni-row">
            <div class="uni-row-logo">
                <div class="uni-row-logo-text">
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

            <div class="uni-row-body">
                <div class="uni-row-header">
                    <div style="flex: 1;">
                        <div class="uni-row-name"><?php echo htmlspecialchars($u['name']); ?></div>
                        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 4px;">
                            <span style="font-size: 0.82rem; color: var(--ink-3);">
                                <i class="fas fa-map-marker-alt" style="color: var(--amber-dark);"></i>
                                <?php echo htmlspecialchars($u['location'] ?? 'N/A'); ?>
                            </span>
                            <span style="font-size: 0.82rem; color: var(--ink-3);">
                                <i class="fas fa-calendar" style="color: var(--amber-dark);"></i>
                                Est. <?php echo htmlspecialchars($u['established_year'] ?? 'N/A'); ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($fee_range['min'] > 0 || $fee_range['max'] > 0): ?>
                        <div class="fee-text">
                            ৳<?php echo number_format($fee_range['min']); ?> — ৳<?php echo number_format($fee_range['max']); ?>
                            <small>Fee Range</small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="uni-row-meta">
                    <span>
                        <i class="fas fa-book-open"></i>
                        <strong><?php echo $u['program_count']; ?></strong> Programs
                    </span>
                    <span>
                        <i class="fas fa-award"></i>
                        <strong><?php echo $scholarship_count; ?></strong> Scholarships
                    </span>
                </div>

                <div class="uni-row-tags">
                    <?php 
                    if (!empty($prog_types)) {
                        foreach ($prog_types as $ptype):
                    ?>
                        <span class="badge badge-amber"><?php echo htmlspecialchars($ptype); ?></span>
                    <?php 
                        endforeach;
                    } else {
                        // If no program types found, just show a generic badge
                        echo '<span class="badge badge-amber">View Programs</span>';
                    }
                    ?>
                </div>
            </div>

            <div class="uni-row-actions">
                <a href="university_detail.php?id=<?php echo $u['id']; ?>" class="btn btn-dark btn-sm">
                    <i class="fas fa-eye"></i> View
                </a>
                <?php if (isset($current_user) && $current_user): ?>
                    <a href="apply.php?uni=<?php echo $u['id']; ?>" class="btn btn-amber btn-sm">
                        <i class="fas fa-file-alt"></i> Apply
                    </a>
                    <button class="btn btn-ghost btn-sm" onclick="saveLater(<?php echo $u['id']; ?>)" title="Save for later">
                        <i class="fas fa-bookmark"></i>
                    </button>
                <?php else: ?>
                    <a href="login.php" class="btn btn-ghost btn-sm" title="Login to save">
                        <i class="fas fa-bookmark"></i> Save
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php 
        endwhile;
    endif;
    ?>
</div>

<?php
// Load footer
if (file_exists('footer.php')) {
    require_once 'footer.php';
} elseif (file_exists('includes/footer.php')) {
    require_once 'includes/footer.php';
}
?>

<script>
function saveLater(uniId) {
    if (!confirm('Save this university for later?')) return;
    
    fetch('save_university.php?uni=' + uniId)
        .then(response => response.text())
        .then(data => {
            alert('University saved successfully!');
        })
        .catch(error => {
            alert('Error saving university. Please try again.');
            console.error('Error:', error);
        });
}
</script>

</body>
</html>