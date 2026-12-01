<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_once __DIR__ . '/../includes/job-categories.php'; // Load job categories
require_admin();

$pageTitle = 'Edit Job - Admin';

// Validate ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    $job = null;
} else {
    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT id, title, company, description, skills_required, location, job_type, category, experience_level, salary_min, salary_max, openings, last_date, status FROM jobs WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $job = $res->fetch_assoc();
        $stmt->close();
    } else {
        $job = null;
    }
    $conn->close();
}

// If not found, show not found state
if (empty($job)) {
    ?>
    <main class="container py-5">
        <div class="card p-4">
            <h3>Job Not Found</h3>
            <p class="text-muted">The requested job could not be located. It may have been removed.</p>
            <a href="jobs.php" class="btn btn-primary">Back to Jobs Management</a>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// initialize fields from DB
$fields = [
    'title' => (string)($job['title'] ?? ''),
    'company' => (string)($job['company'] ?? ''),
    'description' => (string)($job['description'] ?? ''),
    'skills_required' => (string)($job['skills_required'] ?? ''),
    'location' => (string)($job['location'] ?? ''),
    'job_type' => (string)($job['job_type'] ?? ''),
    'category' => (string)($job['category'] ?? ''),
    'experience_level' => (string)($job['experience_level'] ?? ''),
    'salary_min' => (string)($job['salary_min'] ?? ''),
    'salary_max' => (string)($job['salary_max'] ?? ''),
    'openings' => (string)($job['openings'] ?? '1'),
    'last_date' => (string)($job['last_date'] ?? ''),
    'status' => (string)($job['status'] ?? 'active')
];

$errors = [];

// CSRF token
if (empty($_SESSION['edit_job_token'])) {
    $_SESSION['edit_job_token'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['edit_job_token'] ?? '';
    if (!hash_equals($_SESSION['edit_job_token'] ?? '', (string)$token)) {
        $errors[] = 'Invalid form submission.';
    }

    // Collect submitted values (do not trust ID in POST)
    foreach ($fields as $k => $v) {
        $fields[$k] = trim((string)($_POST[$k] ?? $v));
    }

    // Server-side validation
    if ($fields['title'] === '') { $errors[] = 'Job title is required.'; }
    if ($fields['company'] === '') { $errors[] = 'Company name is required.'; }
    if ($fields['location'] === '') { $errors[] = 'Location is required.'; }
    if ($fields['job_type'] === '') { $errors[] = 'Job type is required.'; }
    if ($fields['category'] === '') { $errors[] = 'Category is required.'; }
    elseif (!cg_is_valid_job_category($fields['category'])) { $errors[] = 'Please select a valid job category.'; }
    if ($fields['experience_level'] === '') { $errors[] = 'Experience level is required.'; }
    if ($fields['openings'] === '' || !ctype_digit($fields['openings'])) { $errors[] = 'Vacancies must be a number.'; }
    // Validate status against expected values
    $allowedStatuses = ['active', 'inactive'];
    if (!in_array($fields['status'], $allowedStatuses, true)) { $errors[] = 'Invalid status selected.'; }

    // The category is already validated against the centralized category helper above.

    if (empty($errors)) {
        $conn = getDbConnection();
            $sql = "UPDATE jobs SET title = ?, company = ?, description = ?, skills_required = ?, location = ?, job_type = ?, category = ?, experience_level = ?, salary_min = NULLIF(?,''), salary_max = NULLIF(?,''), openings = ?, last_date = ?, status = ? WHERE id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
                $types = 'ssssssssssissi';
                $bindParams = [
                    $fields['title'],
                    $fields['company'],
                    $fields['description'],
                    $fields['skills_required'],
                    $fields['location'],
                    $fields['job_type'],
                    $fields['category'],
                    $fields['experience_level'],
                    $fields['salary_min'],
                    $fields['salary_max'],
                    (int)$fields['openings'],
                    $fields['last_date'],
                    $fields['status'],
                    $id
                ];
            $stmt->bind_param($types, ...$bindParams);
            $ok = $stmt->execute();
            if ($ok) {
                $stmt->close();
                $conn->close();
                $_SESSION['job_status_message'] = 'Job Updated Successfully. The job details have been updated successfully.';
                $_SESSION['job_status_type'] = 'success';
                unset($_SESSION['edit_job_token']);
                header('Location: jobs.php');
                exit;
            } else {
                $errors[] = 'Failed to update job. Please try again.';
                $stmt->close();
                $conn->close();
            }
        } else {
            $errors[] = 'Failed to prepare update statement.';
            $conn->close();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';

function val(array $fields, string $key): string { return htmlspecialchars($fields[$key] ?? '', ENT_QUOTES, 'UTF-8'); }
?>

<style>
.edit-job-page { display:flex; gap:24px; padding:24px; background:var(--cg-bg,#f4f7fb); min-height:100vh; }
.edit-job-page .main-panel { flex:1; min-width:0; padding:0 4px 24px; }
.edit-job-page .sidebar { width:248px; flex:0 0 248px; padding:18px 14px; border:1px solid rgba(255,255,255,.14); border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%); color:#fff; }
.edit-job-page .brand-wrap { display:flex; align-items:center; gap:10px; }
.edit-job-page .brand-wrap > div { min-width:0; }
.edit-job-page .brand-mark-sm { flex:0 0 42px; width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }
.edit-job-page .brand-title { color:#fff; font-size:.82rem; font-weight:800; }
.edit-job-page .brand-subtitle { color:rgba(232,244,255,.72); font-size:.7rem; }
.edit-job-page .sidebar-nav { display:grid; gap:4px; margin-top:10px !important; }
.edit-job-page .nav-link-admin { position:relative; display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); font-size:.92rem; font-weight:650; text-decoration:none; }
.edit-job-page .nav-link-admin i { width:20px; text-align:center; }
.edit-job-page .nav-link-admin:hover,.edit-job-page .nav-link-admin:focus,.edit-job-page .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); }
.edit-job-page .sidebar-footer { margin-top:20px; padding-top:14px; border-top:1px solid #2c3a50; }
.edit-job-page .sidebar-footer .nav-link-admin { display:block; }
.edit-job-page .job-form-hero { display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; padding:26px 28px; margin-bottom:24px; border-radius:18px; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); box-shadow:0 12px 28px rgba(20,57,102,.14); }
.edit-job-page .job-form-hero h2 { color:#fff; font-size:clamp(1.5rem,2.5vw,2rem); font-weight:750; }
.edit-job-page .job-form-hero .text-soft { color:#d2e5f5; margin-top:6px; }
.edit-job-page .job-form-hero .btn { color:#fff; border-color:rgba(255,255,255,.35); background:rgba(255,255,255,.1); }
.edit-job-page .section { background:var(--cg-white); border:1px solid var(--cg-border); padding:24px; border-radius:16px; box-shadow:0 6px 22px rgba(15,23,42,.04); }
.edit-job-page .section + .section { margin-top:20px; }
.edit-job-page .section h5 { display:flex; align-items:center; gap:10px; padding-bottom:16px; margin:0; border-bottom:1px solid var(--cg-border); color:var(--cg-text); font-size:1.05rem; font-weight:700; }
.edit-job-page .section h5 i { display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:10px; background:rgba(13,110,253,.08); color:var(--cg-primary); }
.edit-job-page .form-label { font-size:.88rem; font-weight:600; margin-bottom:8px; }
.edit-job-page .form-control,.edit-job-page .form-select { min-height:46px; border-radius:10px; font-size:.92rem; }
.edit-job-page .required { color:#d63384; }
.edit-job-page .job-form-actions { padding:18px 24px; border:1px solid var(--cg-border); border-radius:14px; background:var(--cg-white); }
html[data-theme="dark"] .edit-job-page{background:#0f172a;color:var(--cg-text,#e5e7eb)}
html[data-theme="dark"] .edit-job-page .section,html[data-theme="dark"] .edit-job-page .job-form-actions{background:var(--cg-white,#1f2937);border-color:var(--cg-border,#374151)}
html[data-theme="dark"] .edit-job-page .form-control,html[data-theme="dark"] .edit-job-page .form-select{background:#0f172a;color:var(--cg-text,#e5e7eb);border-color:var(--cg-border,#374151)}
@media (max-width:1199.98px) {.edit-job-page{padding:16px}.edit-job-page .sidebar{display:none}}
@media (max-width:767.98px){.edit-job-page{display:block;padding:12px}.edit-job-page .main-panel{padding:0 0 20px}.edit-job-page .job-form-hero{padding:20px}.edit-job-page .section{padding:18px}.edit-job-page .job-form-actions{padding:16px}}
</style>

<main class="container-fluid admin-root edit-job-page">
    <aside class="sidebar">
        <div class="sidebar-branding brand-wrap">
            <span class="brand-mark brand-mark-sm"><a href="dashboard.php" aria-label="Admin dashboard"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo" width="34" height="34" loading="lazy"></a></span>
            <div><div class="brand-title">Career Grow Infotech</div><div class="brand-subtitle">Admin Portal</div></div>
        </div>
        <div class="sidebar-navigation">
            <nav class="sidebar-nav" aria-label="Sidebar navigation">
                <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="jobs.php" class="nav-link-admin active"><i class="bi bi-briefcase"></i> Jobs</a>
                <a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a>
                <a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a>
                <a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
                <a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
                <a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
                <?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?>
                <a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i> Admin Management</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a>
                <a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </aside>

    <section class="main-panel">
        <?php
        $pageH1 = 'Edit Job';
        $pageSubtitle = 'Update job posting details';
        require_once __DIR__ . '/../includes/admin-header.php';
        ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $e) { echo '<div>' . htmlspecialchars($e, ENT_QUOTES, 'UTF-8') . '</div>'; } ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="edit_job_token" value="<?php echo htmlspecialchars($_SESSION['edit_job_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

            <div class="section">
                <h5>Basic Information</h5>
                <div class="row g-3 mt-2">
                    <div class="col-md-8">
                        <label class="form-label">Job Title <span class="required">*</span></label>
                        <input name="title" value="<?php echo val($fields,'title'); ?>" class="form-control" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">Company Name <span class="required">*</span></label>
                        <input name="company" value="<?php echo val($fields,'company'); ?>" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Location <span class="required">*</span></label>
                        <input name="location" value="<?php echo val($fields,'location'); ?>" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Job Type <span class="required">*</span></label>
                        <select name="job_type" class="form-select" required>
                            <option value="">Select job type</option>
                            <?php $types = ['Full Time','Part Time','Contract','Internship','Remote']; foreach($types as $t): ?>
                                <option value="<?php echo htmlspecialchars($t,ENT_QUOTES,'UTF-8'); ?>" <?php if ($fields['job_type']===$t) echo 'selected'; ?>><?php echo htmlspecialchars($t,ENT_QUOTES,'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Category <span class="required">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="">Select category</option>
                            <?php foreach (cg_job_category_names() as $categoryName): ?>
                                <option value="<?php echo htmlspecialchars($categoryName,ENT_QUOTES,'UTF-8'); ?>" <?php if ($fields['category']===$categoryName) echo 'selected'; ?>><?php echo htmlspecialchars($categoryName,ENT_QUOTES,'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Experience Level <span class="required">*</span></label>
                        <select name="experience_level" class="form-select" required>
                            <option value="">Select experience</option>
                            <?php $exps = ['Fresher','0-1','1-3','3-5','5-8','8+']; foreach($exps as $e): ?>
                                <option value="<?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8'); ?>" <?php if ($fields['experience_level']===$e) echo 'selected'; ?>><?php echo htmlspecialchars($e,ENT_QUOTES,'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Vacancies <span class="required">*</span></label>
                        <input name="openings" value="<?php echo val($fields,'openings'); ?>" class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Last Date</label>
                        <input type="date" name="last_date" value="<?php echo val($fields,'last_date'); ?>" class="form-control">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Status <span class="required">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" <?php if ($fields['status']==='active') echo 'selected'; ?>>Active</option>
                            <option value="inactive" <?php if ($fields['status']==='inactive') echo 'selected'; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="section">
                <h5>Compensation</h5>
                <div class="row g-3 mt-2">
                    <div class="col-md-3">
                        <label class="form-label">Salary Min</label>
                        <input name="salary_min" value="<?php echo val($fields,'salary_min'); ?>" class="form-control" placeholder="e.g. 15000">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Salary Max</label>
                        <input name="salary_max" value="<?php echo val($fields,'salary_max'); ?>" class="form-control" placeholder="e.g. 30000">
                    </div>
                </div>
            </div>

            <div class="section">
                <h5>Details</h5>
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <label class="form-label">Job Description</label>
                        <textarea name="description" class="form-control" rows="6"><?php echo val($fields,'description'); ?></textarea>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Skills / Qualifications</label>
                        <input name="skills_required" value="<?php echo val($fields,'skills_required'); ?>" class="form-control" placeholder="Comma separated skills">
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end align-items-center gap-3 flex-wrap mt-3 job-form-actions">
                <a href="jobs.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Job</button>
            </div>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
