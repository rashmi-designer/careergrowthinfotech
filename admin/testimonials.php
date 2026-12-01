<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

if (empty($_SESSION['testimonial_action_token'])) {
    $_SESSION['testimonial_action_token'] = bin2hex(random_bytes(16));
}

$message = '';
$messageType = 'success';
if (!empty($_SESSION['testimonial_action_message'])) {
    $message = (string)$_SESSION['testimonial_action_message'];
    unset($_SESSION['testimonial_action_message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['testimonial_action_token'] ?? '');
    if (!hash_equals($_SESSION['testimonial_action_token'] ?? '', $token)) {
        $message = 'Invalid form submission.';
        $messageType = 'danger';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $action = trim((string)($_POST['action'] ?? ''));
        $conn = getDbConnection();

        if ($id > 0 && in_array($action, ['publish', 'unpublish', 'draft'], true)) {
            $status = $action === 'publish' ? 'published' : ($action === 'unpublish' ? 'unpublished' : 'draft');
            $stmt = $conn->prepare('UPDATE testimonials SET status = ? WHERE id = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('si', $status, $id);
                if ($stmt->execute()) {
                    $message = 'Testimonial status updated successfully.';
                } else {
                    $message = 'Unable to update testimonial status.';
                    $messageType = 'danger';
                }
                $stmt->close();
            }
        } elseif ($id > 0 && $action === 'delete') {
            $photo = '';
            $stmt = $conn->prepare('SELECT candidate_photo FROM testimonials WHERE id = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                $photo = (string)($row['candidate_photo'] ?? '');
                $stmt->close();
            }

            $stmt = $conn->prepare('DELETE FROM testimonials WHERE id = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $filename = basename($photo);
                    if ($filename !== '' && $filename === $photo) {
                        $referenced = false;
                        $refStmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM testimonials WHERE candidate_photo = ?');
                        if ($refStmt) {
                            $refStmt->bind_param('s', $filename);
                            $refStmt->execute();
                            $refRow = $refStmt->get_result()->fetch_assoc();
                            $referenced = (int)($refRow['cnt'] ?? 0) > 0;
                            $refStmt->close();
                        }
                        if (!$referenced) {
                            $uploadDir = realpath(__DIR__ . '/../uploads/testimonials');
                            $candidatePath = $uploadDir ? $uploadDir . DIRECTORY_SEPARATOR . $filename : '';
                            if ($candidatePath !== '' && is_file($candidatePath)) {
                                @unlink($candidatePath);
                            }
                        }
                    }
                    $message = 'Testimonial deleted successfully.';
                } else {
                    $message = 'Unable to delete testimonial.';
                    $messageType = 'danger';
                }
                $stmt->close();
            }
        } else {
            $message = 'Invalid testimonial action.';
            $messageType = 'danger';
        }

        $conn->close();
    }
}

$pageTitle = 'Testimonials Management - Admin';
require_once __DIR__ . '/../includes/header.php';

$conn = getDbConnection();
$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'published', 'draft', 'unpublished'], true)) {
    $statusFilter = '';
}

$where = [];
$params = [];
$types = '';
if ($q !== '') {
    $where[] = '(candidate_name LIKE ? OR company_name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($statusFilter !== '') {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$testimonials = [];
$sql = "SELECT id, candidate_name, candidate_photo, designation, company_name, rating, feedback, display_order, status, created_at, updated_at
        FROM testimonials $whereSql
        ORDER BY display_order ASC, created_at DESC, id DESC";
$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $testimonials[] = $row;
    }
    $stmt->close();
}
$conn->close();

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>

<style>
.testimonial-admin { display:flex; gap:24px; min-height:100vh; padding:24px; background:#f4f7fb; }
.testimonial-admin .sidebar { width:248px; flex:0 0 248px; align-self:flex-start; position:sticky; top:24px; min-height:calc(100vh - 48px); padding:18px 14px; border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%); box-shadow:0 18px 42px rgba(20,57,102,.22); }
.testimonial-admin .sidebar-branding { display:flex; align-items:center; gap:10px; padding-bottom:12px; border-bottom:1px solid rgba(255,255,255,.18); }
.testimonial-admin .brand-mark-sm { width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }
.testimonial-admin .brand-mark-sm img { width:34px; height:34px; object-fit:contain; }
.testimonial-admin .brand-title { color:#fff; font-size:.82rem; font-weight:800; }
.testimonial-admin .text-soft { color:rgba(232,244,255,.72); }
.testimonial-admin .sidebar-navigation { padding-top:10px; }
.testimonial-admin .sidebar-nav { display:grid; gap:4px; }
.testimonial-admin .nav-link-admin { display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); text-decoration:none; font-size:.92rem; font-weight:650; }
.testimonial-admin .nav-link-admin i { width:20px; text-align:center; }
.testimonial-admin .nav-link-admin:hover,
.testimonial-admin .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); }
.testimonial-admin .sidebar-footer { margin-top:18px; padding-top:14px; border-top:1px solid rgba(255,255,255,.18); }
.testimonial-admin .main-panel { flex:1 1 auto; min-width:0; }
.testimonial-admin .page-hero { display:flex; align-items:center; justify-content:space-between; gap:18px; padding:24px 28px; margin-bottom:18px; border-radius:18px; color:#fff; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); }
.testimonial-admin .page-hero h2 { margin:0; color:#fff; font-size:1.55rem; }
.testimonial-admin .page-hero p { margin:6px 0 0; color:rgba(255,255,255,.78); }
.testimonial-admin .controls-card,
.testimonial-admin .table-card { border:1px solid #e4ebf4; border-radius:16px; background:#fff; box-shadow:0 9px 26px rgba(31,54,88,.05); }
.testimonial-admin .controls-card { padding:16px; margin-bottom:16px; }
.testimonial-admin .filter-link { display:inline-flex; align-items:center; min-height:38px; padding:8px 12px; border:1px solid #dfe7f1; border-radius:9px; color:#536178; text-decoration:none; }
.testimonial-admin .filter-link.active { color:#fff; border-color:#2563eb; background:#2563eb; }
.testimonial-admin .testimonial-avatar { width:48px; height:48px; border-radius:50%; object-fit:cover; border:2px solid #e7eef7; }
.testimonial-admin .testimonial-avatar-fallback { display:inline-flex; align-items:center; justify-content:center; background:#eaf2ff; color:#2563eb; font-weight:800; }
.testimonial-admin .status-badge { display:inline-flex; padding:5px 9px; border-radius:999px; font-size:.72rem; font-weight:800; text-transform:capitalize; }
.testimonial-admin .status-published { color:#087e55; background:#e7f8ef; }
.testimonial-admin .status-draft { color:#7b5e16; background:#fff4d6; }
.testimonial-admin .status-unpublished { color:#8a4a4a; background:#fdeaea; }
.testimonial-admin .action-row { display:flex; flex-wrap:wrap; gap:5px; }
.testimonial-admin .action-row .btn { width:34px; height:34px; padding:0; display:inline-flex; align-items:center; justify-content:center; }
.testimonial-admin .action-row .testimonial-edit-btn { color:#fff; border-color:#2563eb; background:#2563eb; }
.testimonial-admin .action-row .testimonial-edit-btn i { width:1em; height:1em; display:inline-flex; align-items:center; justify-content:center; line-height:1; font-size:.875rem; color:inherit; opacity:1; transform:none; }
.testimonial-admin .action-row .testimonial-edit-btn:hover,
.testimonial-admin .action-row .testimonial-edit-btn:focus,
.testimonial-admin .action-row .testimonial-edit-btn:active,
.testimonial-admin .action-row .testimonial-edit-btn:focus-visible { color:#fff; border-color:#1748af; background:#1748af; box-shadow:0 0 0 3px rgba(37,99,235,.18); }
.testimonial-admin .action-row .testimonial-edit-btn i,
.testimonial-admin .action-row .testimonial-edit-btn:hover i,
.testimonial-admin .action-row .testimonial-edit-btn:focus i,
.testimonial-admin .action-row .testimonial-edit-btn:active i,
.testimonial-admin .action-row .testimonial-edit-btn:focus-visible i { color:#fff; opacity:1; transform:none; }
.testimonial-admin .table-card { overflow:hidden; }
.testimonial-admin .table { margin:0; }
.testimonial-admin .table th { color:#77849a; background:#fbfdff; font-size:.72rem; text-transform:uppercase; }
.testimonial-admin .table td { vertical-align:middle; }
html[data-theme="dark"] .testimonial-admin { background:#0f172a; }
html[data-theme="dark"] .testimonial-admin .controls-card,
html[data-theme="dark"] .testimonial-admin .table-card { background:#172235; border-color:#2c3a50; }
html[data-theme="dark"] .testimonial-admin .table { --bs-table-bg:#172235; --bs-table-color:#d5deeb; --bs-table-border-color:#2c3a50; }
html[data-theme="dark"] .testimonial-admin .table th { background:#1c2a40; color:#b6c4d6; }
html[data-theme="dark"] .testimonial-admin .filter-link { color:#cbd5e1; border-color:#35445b; }
@media (max-width:767.98px) {
    .testimonial-admin { display:block; padding:12px; }
    .testimonial-admin .sidebar { display:none; }
    .testimonial-admin .page-hero { align-items:flex-start; flex-direction:column; padding:18px; }
    .testimonial-admin .page-hero .btn { width:100%; }
    .testimonial-admin .controls-card { padding:12px; }
    .testimonial-admin .filter-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); }
    .testimonial-admin .filter-link { justify-content:center; }
    .testimonial-admin .table-card { overflow-x:hidden; }
    .testimonial-admin .table-responsive { overflow-x:auto; }
    .testimonial-admin .table { min-width:760px; }
}
</style>

<main class="container-fluid admin-root testimonial-admin">
    <aside class="sidebar">
        <div class="sidebar-branding">
            <a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo"></a>
            <div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div>
        </div>
        <div class="sidebar-navigation">
            <nav class="sidebar-nav" aria-label="Sidebar navigation">
                <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a>
                <a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a>
                <a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a>
                <a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
                <a href="testimonials.php" class="nav-link-admin active"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
                <a href="team.php" class="nav-link-admin"><i class="bi bi-person-lines-fill"></i> Our Team</a>
                <?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?>
                <a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i> Admin Management</a>
                <?php endif; ?>
                <a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
            </nav>
            <div class="sidebar-footer">
                <a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a>
                <a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>
    </aside>

    <section class="main-panel">
        <?php $pageH1 = 'Testimonials'; $pageSubtitle = 'Manage candidate testimonials'; require_once __DIR__ . '/../includes/admin-header.php'; ?>
        <div class="page-hero">
            <div><h2>Testimonials</h2><p>Publish and organize candidate stories for the Home Page.</p></div>
            <a href="testimonial-form.php" class="btn btn-light"><i class="bi bi-plus-lg me-1"></i> Add Testimonial</a>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?>"><?php echo e($message); ?></div>
        <?php endif; ?>

        <div class="controls-card">
            <form method="get" class="row g-2 align-items-center">
                <div class="col-lg-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" class="form-control" placeholder="Search name or company" value="<?php echo e($q); ?>">
                    </div>
                </div>
                <div class="col-lg-6 filter-row d-flex gap-2 justify-content-lg-end">
                    <?php foreach ([['','All'],['published','Published'],['draft','Draft'],['unpublished','Unpublished']] as $filter): ?>
                        <a class="filter-link <?php echo $statusFilter === $filter[0] ? 'active' : ''; ?>" href="testimonials.php?<?php echo $q !== '' ? 'q=' . rawurlencode($q) . '&amp;' : ''; ?>status=<?php echo rawurlencode($filter[0]); ?>"><?php echo e($filter[1]); ?></a>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>

        <div class="table-card">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Candidate</th><th>Designation</th><th>Company</th><th>Rating</th><th>Status</th><th>Order</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (!$testimonials): ?>
                        <tr><td colspan="7" class="text-center text-muted py-5">No testimonials found.</td></tr>
                    <?php else: foreach ($testimonials as $testimonial):
                        $photo = trim((string)$testimonial['candidate_photo']);
                        $initial = strtoupper(substr((string)$testimonial['candidate_name'], 0, 1));
                    ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($photo !== '' && is_file(__DIR__ . '/../uploads/testimonials/' . basename($photo))): ?>
                                        <img class="testimonial-avatar" src="<?php echo e('../uploads/testimonials/' . basename($photo)); ?>" alt="">
                                    <?php else: ?>
                                        <span class="testimonial-avatar testimonial-avatar-fallback" aria-hidden="true"><?php echo e($initial); ?></span>
                                    <?php endif; ?>
                                    <strong><?php echo e((string)$testimonial['candidate_name']); ?></strong>
                                </div>
                            </td>
                            <td><?php echo e((string)($testimonial['designation'] ?? '—')); ?></td>
                            <td><?php echo e((string)($testimonial['company_name'] ?? '—')); ?></td>
                            <td><span class="text-warning"><i class="bi bi-star-fill"></i></span> <?php echo (int)$testimonial['rating']; ?>/5</td>
                            <td><span class="status-badge status-<?php echo e((string)$testimonial['status']); ?>"><?php echo e((string)$testimonial['status']); ?></span></td>
                            <td><?php echo (int)$testimonial['display_order']; ?></td>
                            <td>
                                <div class="action-row justify-content-end">
                                    <a class="btn btn-outline-info" href="testimonial-preview.php?id=<?php echo (int)$testimonial['id']; ?>" title="Preview" aria-label="Preview testimonial"><i class="bi bi-eye"></i></a>
                                    <a class="btn btn-outline-primary testimonial-edit-btn" href="testimonial-form.php?id=<?php echo (int)$testimonial['id']; ?>" title="Edit" aria-label="Edit testimonial"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <?php if ($testimonial['status'] !== 'published'): ?>
                                        <form method="post" class="d-inline"><input type="hidden" name="testimonial_action_token" value="<?php echo e($_SESSION['testimonial_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$testimonial['id']; ?>"><input type="hidden" name="action" value="publish"><button class="btn btn-outline-success" type="submit" title="Publish" aria-label="Publish testimonial"><i class="bi bi-check-circle"></i></button></form>
                                    <?php else: ?>
                                        <form method="post" class="d-inline"><input type="hidden" name="testimonial_action_token" value="<?php echo e($_SESSION['testimonial_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$testimonial['id']; ?>"><input type="hidden" name="action" value="unpublish"><button class="btn btn-outline-secondary" type="submit" title="Unpublish" aria-label="Unpublish testimonial"><i class="bi bi-eye-slash"></i></button></form>
                                    <?php endif; ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this testimonial permanently?');"><input type="hidden" name="testimonial_action_token" value="<?php echo e($_SESSION['testimonial_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$testimonial['id']; ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-outline-danger" type="submit" title="Delete" aria-label="Delete testimonial"><i class="bi bi-trash"></i></button></form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
