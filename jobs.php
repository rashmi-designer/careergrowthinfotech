<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/includes/job-categories.php';

$pageTitle = 'Jobs - Career Grow Infotech';

$conn = getDbConnection();

$search = trim((string)($_GET['search'] ?? $_GET['keyword'] ?? ''));
$jobTypeFilter = trim((string)($_GET['job_type'] ?? ''));
$categoryFilter = trim((string)($_GET['category'] ?? ''));
$locationFilter = trim((string)($_GET['location'] ?? ''));
$experienceFilter = trim((string)($_GET['experience'] ?? ''));
$salaryFilter = trim((string)($_GET['salary'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;
$publicStatus = 'active';

$jobTypes = [];
$locations = [];
$experiences = [];
$categories = cg_job_category_names();

$metaStmt = $conn->prepare("SELECT DISTINCT job_type FROM jobs WHERE LOWER(TRIM(status)) = LOWER(TRIM(?)) AND job_type IS NOT NULL AND job_type <> '' ORDER BY job_type ASC");
if ($metaStmt) {
    $metaStmt->bind_param('s', $publicStatus);
    $metaStmt->execute();
    $metaResult = $metaStmt->get_result();
    while ($row = $metaResult->fetch_assoc()) {
        $jobTypes[] = (string)($row['job_type'] ?? '');
    }
    $metaStmt->close();
}

$locationStmt = $conn->prepare("SELECT DISTINCT location FROM jobs WHERE LOWER(TRIM(status)) = LOWER(TRIM(?)) AND location IS NOT NULL AND location <> '' ORDER BY location ASC");
if ($locationStmt) {
    $locationStmt->bind_param('s', $publicStatus);
    $locationStmt->execute();
    $locationResult = $locationStmt->get_result();
    while ($row = $locationResult->fetch_assoc()) {
        $locations[] = (string)($row['location'] ?? '');
    }
    $locationStmt->close();
}

$experienceStmt = $conn->prepare("SELECT DISTINCT experience_level FROM jobs WHERE LOWER(TRIM(status)) = LOWER(TRIM(?)) AND experience_level IS NOT NULL AND experience_level <> '' ORDER BY experience_level ASC");
if ($experienceStmt) {
    $experienceStmt->bind_param('s', $publicStatus);
    $experienceStmt->execute();
    $experienceResult = $experienceStmt->get_result();
    while ($row = $experienceResult->fetch_assoc()) {
        $experiences[] = (string)($row['experience_level'] ?? '');
    }
    $experienceStmt->close();
}

$where = ['LOWER(TRIM(status)) = LOWER(TRIM(?))'];
$params = [$publicStatus];
$types = 's';

if ($search !== '') {
    $isMultiWord = preg_match('/\s/', $search) === 1;
    if ($isMultiWord) {
        $where[] = '(
            LOWER(COALESCE(title, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(category, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(company, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(description, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(skills_required, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(location, \'\')) LIKE LOWER(?)
            OR LOWER(COALESCE(job_type, \'\')) LIKE LOWER(?)
        )';
        $like = '%' . $search . '%';
        for ($i = 0; $i < 7; $i++) {
            $params[] = $like;
        }
        $types .= 'sssssss';
    } else {
        $where[] = '(
            LOWER(COALESCE(title, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(category, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(company, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(description, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(skills_required, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(location, \'\')) REGEXP LOWER(?)
            OR LOWER(COALESCE(job_type, \'\')) REGEXP LOWER(?)
        )';
        $escapedSearch = preg_quote(strtolower($search), '/');
        $keywordPattern = '(^|[^a-z0-9])' . $escapedSearch . '([^a-z0-9]|$)';
        for ($i = 0; $i < 7; $i++) {
            $params[] = $keywordPattern;
        }
        $types .= 'sssssss';
    }
}

if ($jobTypeFilter !== '') {
    $where[] = 'job_type = ?';
    $params[] = $jobTypeFilter;
    $types .= 's';
}

if ($categoryFilter !== '') {
    $where[] = 'category = ?';
    $params[] = $categoryFilter;
    $types .= 's';
}

if ($locationFilter !== '') {
    $where[] = 'location = ?';
    $params[] = $locationFilter;
    $types .= 's';
}

if ($experienceFilter !== '') {
    $where[] = 'experience_level = ?';
    $params[] = $experienceFilter;
    $types .= 's';
}

if ($salaryFilter !== '') {
    if ($salaryFilter === 'below_10') {
        $where[] = '(salary_max IS NOT NULL AND salary_max < 10000)';
    } elseif ($salaryFilter === '10_20') {
        $where[] = '(salary_max IS NOT NULL AND salary_max >= 10000 AND salary_min < 20000)';
    } elseif ($salaryFilter === '20_30') {
        $where[] = '(salary_max IS NOT NULL AND salary_max >= 20000 AND salary_min < 30000)';
    } elseif ($salaryFilter === '30_50') {
        $where[] = '(salary_max IS NOT NULL AND salary_max >= 30000 AND salary_min < 50000)';
    } elseif ($salaryFilter === '50_plus') {
        $where[] = '(salary_min IS NOT NULL AND salary_min >= 50000)';
    }
}

$whereSql = 'WHERE ' . implode(' AND ', $where);
$countSql = 'SELECT COUNT(*) FROM jobs ' . $whereSql;
$countStmt = $conn->prepare($countSql);
$totalJobs = 0;
if ($countStmt) {
    if (!empty($params)) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult->fetch_row();
    $totalJobs = (int)($countRow[0] ?? 0);
    $countStmt->close();
}

$totalPages = max(1, (int)ceil($totalJobs / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$jobs = [];
$sql = 'SELECT id, title, company, category, location, job_type, experience_level, salary_min, salary_max, last_date, created_at FROM jobs ' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?';
$stmt = $conn->prepare($sql);
if ($stmt) {
    $bindValues = $params;
    $bindValues[] = $perPage;
    $bindValues[] = $offset;
    $bindTypes = $types . 'ii';
    $stmt->bind_param($bindTypes, ...$bindValues);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $jobs[] = $row;
    }
    $stmt->close();
}

$conn->close();

if (!function_exists('cg_get_job_company_name')) {
    function cg_get_job_company_name(mixed $value): string
    {
        $company = trim((string)($value ?? ''));
        return $company !== '' ? $company : 'Career Grow Infotech';
    }
}

if (!function_exists('cg_format_money')) {
    function cg_format_money(?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return 'Not disclosed';
        }

        $amount = (float)$value;
        if ($amount <= 0) {
            return 'Not disclosed';
        }

        return '₹' . number_format($amount, 0, '.', ',');
    }
}

if (!function_exists('cg_format_date')) {
    function cg_format_date(?string $value, string $fallback = 'N/A'): string
    {
        if ($value === null || trim($value) === '') {
            return $fallback;
        }

        $timestamp = strtotime((string)$value);
        if ($timestamp === false) {
            return $fallback;
        }

        return date('d M Y', $timestamp);
    }
}

$hasFilters = $search !== '' || $jobTypeFilter !== '' || $locationFilter !== '' || $experienceFilter !== '' || $categoryFilter !== '' || $salaryFilter !== '';
if ($categoryFilter !== '') {
    $emptyStateTitle = 'Didn\'t Find the Right Opportunity?';
    $emptyStateText = 'We couldn\'t find a job matching your search right now. Don\'t worry! Get in touch with our team, and we\'ll be happy to help you explore suitable career opportunities.';
} else {
    $emptyStateTitle = $hasFilters ? 'Didn\'t Find the Right Opportunity?' : 'No jobs available right now';
    $emptyStateText = $hasFilters
        ? 'We couldn\'t find a job matching your search right now. Don\'t worry! Get in touch with our team, and we\'ll be happy to help you explore suitable career opportunities.'
        : 'New openings will appear here as soon as Career Grow Infotech publishes them.';
}
?>

<style>
    .jobs-page-shell {
        padding-top: 3rem;
        padding-bottom: 4rem;
    }

    .jobs-hero {
        background: rgba(13, 110, 253, 0.04);
        border: 1px solid rgba(13, 110, 253, 0.1);
        border-radius: 1.25rem;
        padding: 1.5rem 1.25rem;
        margin-bottom: 1.5rem;
    }

    .jobs-hero .eyebrow {
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--cg-primary);
        font-size: 0.72rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .jobs-hero h1 {
        margin: 0;
        font-size: clamp(2rem, 4vw, 3rem);
        font-weight: 800;
        letter-spacing: -0.04em;
        color: var(--cg-accent);
    }

    .jobs-hero p {
        color: var(--cg-muted);
        margin-top: 0.75rem;
        max-width: 42rem;
    }

    .jobs-toolbar {
        background: var(--cg-white);
        border: 1px solid var(--cg-border);
        border-radius: 1rem;
        padding: 1rem;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.03);
        margin-bottom: 1.5rem;
    }

    .jobs-toolbar .form-control,
    .jobs-toolbar .form-select {
        min-height: 48px;
        border-radius: 0.8rem;
        border-color: rgba(13, 110, 253, 0.12);
    }

    .home-cta-btn {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.55rem;
        min-height: 2.9rem;
        padding: 0.8rem 1.35rem;
        border-radius: 0.8rem;
        border: 1px solid var(--cg-primary);
        font-size: 0.95rem;
        font-weight: 700;
        line-height: 1.1;
        letter-spacing: 0.01em;
        text-align: center;
        background: linear-gradient(135deg, var(--cg-primary), #1d78ff 56%, #0d63dd);
        color: var(--cg-white);
        box-shadow: 0 12px 26px rgba(13, 110, 253, 0.18);
        transition: transform 0.22s ease, box-shadow 0.22s ease, background-color 0.22s ease, border-color 0.22s ease, color 0.22s ease, filter 0.22s ease;
        overflow: hidden;
        white-space: nowrap;
        will-change: transform, box-shadow;
    }

    /* Specific transparent outline button on the Jobs page: set its background to #0d6efd without affecting other buttons. */
    .jobs-page-shell a.btn.btn-outline-primary[href="contact.php"] {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
    }

    .jobs-page-shell a.btn.btn-outline-primary[href="contact.php"] {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
    }

    /* Ensure any outline-style buttons on Jobs page (transparent by default)
       render with the brand blue background and white text so they remain
       visible. Scoped to `.jobs-page-shell` only and targets only anchors
       using Bootstrap outline classes used on this page. */
    .jobs-page-shell a.btn.btn-outline-primary,
    .jobs-page-shell a.btn.btn-outline-secondary,
    .jobs-page-shell a.btn.btn-outline-light {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
    }

    .jobs-page-shell a.btn.btn-outline-primary:hover,
    .jobs-page-shell a.btn.btn-outline-primary:focus,
    .jobs-page-shell a.btn.btn-outline-primary:active,
    .jobs-page-shell a.btn.btn-outline-secondary:hover,
    .jobs-page-shell a.btn.btn-outline-secondary:focus,
    .jobs-page-shell a.btn.btn-outline-secondary:active,
    .jobs-page-shell a.btn.btn-outline-light:hover,
    .jobs-page-shell a.btn.btn-outline-light:focus,
    .jobs-page-shell a.btn.btn-outline-light:active {
        background: linear-gradient(135deg, #0b5acc, #126df3 58%, #0d63dd) !important;
        border-color: #0b5acc !important;
        color: #ffffff ;
        transform: translateY(-2px);
        box-shadow: 0 16px 32px rgba(13, 110, 253, 0.26) !important;
        filter: saturate(1.06) !important;
    }

    .home-cta-btn::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(120deg, transparent 0%, rgba(255, 255, 255, 0.91) 35%, transparent 65%);
        transform: translateX(-120%);
        transition: transform 0.7s ease;
    }

    .home-cta-btn:hover::before,
    .home-cta-btn:focus::before,
    .home-cta-btn:active::before {
        transform: translateX(120%);
    }

    .home-cta-btn:hover,
    .home-cta-btn:focus,
    .home-cta-btn:active {
        background: linear-gradient(135deg, #0b5acc, #126df3 58%, #0d63dd);
        border-color: #0b5acc;
        color: var(--cg-white);
        transform: translateY(-2px);
        box-shadow: 0 16px 32px rgba(13, 110, 253, 0.26);
        filter: saturate(1.06);
    }

    .home-cta-btn .bi,
    .home-cta-btn i {
        transition: transform 0.22s ease;
    }

    .home-cta-btn:hover .bi,
    .home-cta-btn:focus .bi,
    .home-cta-btn:hover i,
    .home-cta-btn:focus i {
        transform: translateX(3px);
    }

    .home-cta-btn:focus-visible {
        outline: 3px solid rgba(151, 204, 255, 0.92);
        outline-offset: 3px;
    }

    @media (max-width: 767.98px) {
        .home-cta-btn {
            min-height: 2.75rem;
            padding: 0.75rem 1.1rem;
            font-size: 0.9rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .home-cta-btn,
        .home-cta-btn::before,
        .home-cta-btn .bi,
        .home-cta-btn i {
            transition: none !important;
            animation: none !important;
        }

        .home-cta-btn:hover,
        .home-cta-btn:focus,
        .home-cta-btn:active {
            transform: none;
        }
    }

    .job-card {
        background: var(--cg-white);
        border: 1px solid var(--cg-border);
        border-radius: 1rem;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.04);
        padding: 1.25rem;
        margin-bottom: 1rem;
    }

    .job-company {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--cg-primary);
        background: rgba(13, 110, 253, 0.06);
        padding: 0.38rem 0.6rem;
        border-radius: 999px;
        margin-bottom: 0.75rem;
    }

    .job-card h3 {
        margin: 0;
        font-size: clamp(1.2rem, 2vw, 1.65rem);
        line-height: 1.3;
        letter-spacing: -0.02em;
    }

    .job-card h3 a {
        color: var(--cg-accent);
    }

    .job-card h3 a:hover,
    .job-card h3 a:focus {
        color: var(--cg-primary);
    }

    .job-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.9rem 1.2rem;
        margin-top: 1rem;
        color: var(--cg-muted);
        font-size: 0.93rem;
    }

    .job-meta span {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
    }

    .job-meta i {
        color: var(--cg-primary);
        font-size: 0.95rem;
    }

    .job-card .badge {
        border-radius: 999px;
        padding: 0.48rem 0.8rem;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }

    /* Specific View Details button: set only this jobs page button to #0d6efd. */
    .jobs-page-shell a.home-cta-btn.view-details-btn {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
    }

    .job-card .badge-soft {
        background: rgba(13, 110, 253, 0.08);
        color: var(--cg-primary);
    }

    .job-card .salary {
        margin-top: 1rem;
        font-weight: 700;
        color: var(--cg-accent);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .job-card .salary i {
        color: var(--cg-primary);
    }

    .job-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.85rem;
        flex-wrap: wrap;
        margin-top: 1.2rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(15, 23, 42, 0.06);
    }

    .job-status {
        color: var(--cg-muted);
        font-size: 0.85rem;
    }

    .job-actions .btn {
        min-width: 150px;
    }

    .job-actions .home-cta-btn {
        min-width: 150px;
    }

    .empty-state {
        background: var(--cg-white);
        border: 1px solid var(--cg-border);
        border-radius: 1rem;
        padding: 2rem 1.5rem;
        text-align: center;
        box-shadow: 0 10px 22px rgba(15, 23, 42, 0.03);
    }

    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: var(--cg-accent);
        font-weight: 700;
    }

    .empty-state p {
        color: var(--cg-muted);
        margin-bottom: 1rem;
    }

    .page-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1rem;
        color: var(--cg-muted);
        font-size: 0.92rem;
    }

    .pagination {
        justify-content: center;
        margin-top: 1.5rem;
    }

    .pagination .page-link {
        color: var(--cg-accent);
        border-color: rgba(13, 110, 253, 0.12);
        border-radius: 0.75rem;
        margin: 0 0.25rem;
        padding: 0.6rem 0.9rem;
    }

    .pagination .page-item.active .page-link {
        background-color: var(--cg-primary);
        border-color: var(--cg-primary);
        color: var(--cg-white);
    }

    /* Jobs page pagination: non-selected page numbers should be white with dark text
       (keep layout/spacing unchanged; subtle border for contrast) */
    .jobs-page-shell .pagination .page-item:not(.active) .page-link {
        background: #ffffff !important;
        border: 1px solid rgba(15, 23, 42, 0.06) !important;
        color: #212529 !important;
    }

    /* Apply Now: force white text only for Apply links on Jobs page. Uses href
       attribute to avoid affecting other `.home-cta-btn` instances. */
    .jobs-page-shell a.home-cta-btn[href^="candidate/apply.php?job_id="] {
        color: #ffffff !important;
    }
    .jobs-page-shell a.home-cta-btn[href^="candidate/apply.php?job_id="]:hover,
    .jobs-page-shell a.home-cta-btn[href^="candidate/apply.php?job_id="]:focus,
    .jobs-page-shell a.home-cta-btn[href^="candidate/apply.php?job_id="]:active {
        color: #ffffff !important;
    }

    @media (max-width: 767.98px) {
        .jobs-page-shell {
            padding-top: 2rem;
            padding-bottom: 3rem;
        }

        .job-actions {
            align-items: stretch;
        }

        .job-actions .btn {
            flex: 1 1 100%;
        }

        .page-toolbar {
            flex-direction: column;
            align-items: flex-start;
        }

        .empty-state {
            padding: 1.35rem 1rem;
            border-radius: 0.85rem;
        }

        .empty-state h3 {
            font-size: 1.25rem;
            line-height: 1.35;
        }

        .empty-state p {
            max-width: 32rem;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.65;
        }

        .empty-state-contact-btn {
            width: 100%;
            max-width: 260px;
            min-height: 48px;
            white-space: normal;
        }
    }
</style>

<main class="container jobs-page-shell">
    <div class="row justify-content-center">
        <div class="col-xl-10">
            <div class="jobs-hero">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3">
                    <div>
                        <div class="eyebrow">Career Opportunities</div>
                        <h1>Find the right role for your next step</h1>
                    </div>
                    <a href="index.php" class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill text-decoration-none">
                        <i class="bi bi-briefcase me-2"></i>Career Grow Infotech
                    </a>
                </div>
                <p>Explore current openings from Career Grow Infotech and discover roles that match your skills, location, and career goals.</p>
            </div>

            <div class="jobs-toolbar">
                <form method="get" class="row g-3 align-items-center">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label visually-hidden" for="search">Search jobs</label>
                        <input id="search" type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search title, company, skills, category or location">
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label visually-hidden" for="jobType">Job type</label>
                        <select id="jobType" name="job_type" class="form-select">
                            <option value="">All job types</option>
                            <?php foreach ($jobTypes as $type): ?>
                                <option value="<?php echo htmlspecialchars((string)$type, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $jobTypeFilter === (string)$type ? 'selected' : ''; ?>><?php echo htmlspecialchars((string)$type, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label visually-hidden" for="category">Category</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $categoryFilter === $category ? 'selected' : ''; ?>><?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label visually-hidden" for="location">Location</label>
                        <select id="location" name="location" class="form-select">
                            <option value="">All locations</option>
                            <?php foreach ($locations as $location): ?>
                                <option value="<?php echo htmlspecialchars((string)$location, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $locationFilter === (string)$location ? 'selected' : ''; ?>><?php echo htmlspecialchars((string)$location, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label class="form-label visually-hidden" for="experience">Experience</label>
                        <select id="experience" name="experience" class="form-select">
                            <option value="">All experience</option>
                            <?php foreach ($experiences as $experience): ?>
                                <option value="<?php echo htmlspecialchars((string)$experience, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $experienceFilter === (string)$experience ? 'selected' : ''; ?>><?php echo htmlspecialchars((string)$experience, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-12 d-flex gap-2">
                        <button type="submit" class="home-cta-btn flex-fill">Search</button>
                        <a href="jobs.php" class="home-cta-btn">Clear</a>
                    </div>
                </form>
            </div>

            <?php if ($totalJobs === 0): ?>
                <div class="empty-state" role="status">
                    <h3><?php echo htmlspecialchars($emptyStateTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p><?php echo htmlspecialchars($emptyStateText, ENT_QUOTES, 'UTF-8'); ?></p>
                    <a href="contact.php" class="home-cta-btn empty-state-contact-btn"><i class="bi bi-envelope me-2" aria-hidden="true"></i>Contact Our Team</a>
                </div>
            <?php else: ?>
                <div class="page-toolbar">
                    <div>Showing <?php echo (int)count($jobs); ?> of <?php echo (int)$totalJobs; ?> active opportunities</div>
                    <div><?php echo htmlspecialchars(ucfirst((string)$publicStatus), ENT_QUOTES, 'UTF-8'); ?> roles</div>
                </div>

                <?php foreach ($jobs as $job): ?>
                    <?php
                    $jobId = (int)($job['id'] ?? 0);
                    $jobTitle = (string)($job['title'] ?? '');
                    $jobLocation = (string)($job['location'] ?? '');
                    $jobType = (string)($job['job_type'] ?? '');
                    $experience = (string)($job['experience_level'] ?? '');
                    $salaryMin = isset($job['salary_min']) && $job['salary_min'] !== null ? (string)$job['salary_min'] : null;
                    $salaryMax = isset($job['salary_max']) && $job['salary_max'] !== null ? (string)$job['salary_max'] : null;
                    $salaryText = $salaryMin !== null || $salaryMax !== null
                        ? (cg_format_money($salaryMin) . ($salaryMax !== null && trim((string)$salaryMax) !== '' && (float)$salaryMin > 0 ? ' - ' . cg_format_money($salaryMax) : ''))
                        : 'Salary not disclosed';
                    $cardCompany = cg_get_job_company_name($job['company'] ?? '');
                    ?>
                    <article class="job-card">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
                            <div class="flex-grow-1">
                                <span class="job-company"><?php echo htmlspecialchars($cardCompany, ENT_QUOTES, 'UTF-8'); ?></span>
                                <h3><a href="job-details.php?id=<?php echo $jobId; ?>"><?php echo htmlspecialchars($jobTitle, ENT_QUOTES, 'UTF-8'); ?></a></h3>
                            </div>
                            <?php if ($jobType !== ''): ?>
                                <span class="badge badge-soft"><?php echo htmlspecialchars($jobType, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="job-meta">
                            <span><i class="bi bi-geo-alt"></i><?php echo htmlspecialchars($jobLocation, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($experience !== ''): ?>
                                <span><i class="bi bi-person-workspace"></i><?php echo htmlspecialchars($experience, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($job['category'])): ?>
                                <span><i class="bi bi-grid"></i><?php echo htmlspecialchars((string)$job['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($job['last_date'])): ?>
                                <span><i class="bi bi-calendar3"></i>Last date: <?php echo htmlspecialchars(cg_format_date((string)$job['last_date']), ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="salary">
                            <i class="bi bi-currency-rupee"></i>
                            <?php echo htmlspecialchars($salaryText, ENT_QUOTES, 'UTF-8'); ?>
                        </div>

                        <div class="job-actions">
                            <div class="job-status">
                                <i class="bi bi-clock-history me-1"></i>Posted <?php echo htmlspecialchars(cg_format_date((string)($job['created_at'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="job-details.php?id=<?php echo $jobId; ?>" class="home-cta-btn view-details-btn">View Details</a>
                                <a href="candidate/apply.php?job_id=<?php echo $jobId; ?>" class="home-cta-btn">Apply Now</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Job pages">
                        <ul class="pagination">
                            <?php
                            $prevPage = max(1, $page - 1);
                            $nextPage = min($totalPages, $page + 1);
                            $queryString = http_build_query([
                                'search' => $search,
                                'job_type' => $jobTypeFilter,
                                'category' => $categoryFilter,
                                'location' => $locationFilter,
                                'experience' => $experienceFilter,
                                'salary' => $salaryFilter,
                            ]);
                            ?>
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="jobs.php?page=<?php echo $prevPage; ?><?php echo $queryString !== '' ? '&' . $queryString : ''; ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <li class="page-item <?php echo $pageNumber === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="jobs.php?page=<?php echo $pageNumber; ?><?php echo $queryString !== '' ? '&' . $queryString : ''; ?>"><?php echo (int)$pageNumber; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="jobs.php?page=<?php echo $nextPage; ?><?php echo $queryString !== '' ? '&' . $queryString : ''; ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
