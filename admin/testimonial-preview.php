<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$testimonial = null;

if ($id > 0) {
    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT id, candidate_name, candidate_photo, designation, company_name, rating, feedback, display_order, status, created_at, updated_at FROM testimonials WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $testimonial = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    $conn->close();
}

if (!$testimonial) {
    http_response_code(404);
    $pageTitle = 'Testimonial Not Found - Admin';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <main class="container py-5"><div class="card p-4"><h3>Testimonial Not Found</h3><p class="text-muted">The requested testimonial could not be located.</p><a class="btn btn-primary" href="testimonials.php">Back to Testimonials</a></div></main>
    <?php require_once __DIR__ . '/../includes/footer.php'; exit;
}

$pageTitle = 'Preview Testimonial - Admin';
require_once __DIR__ . '/../includes/header.php';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$photo = trim((string)$testimonial['candidate_photo']);
$photoPath = $photo !== '' && is_file(__DIR__ . '/../uploads/testimonials/' . basename($photo))
    ? '../uploads/testimonials/' . basename($photo)
    : '';
$initial = strtoupper(substr((string)$testimonial['candidate_name'], 0, 1));
?>

<style>
.preview-admin { display:flex; gap:24px; min-height:100vh; padding:24px; background:#f4f7fb; }
.preview-admin .sidebar { width:248px; flex:0 0 248px; align-self:flex-start; position:sticky; top:24px; min-height:calc(100vh - 48px); padding:18px 14px; border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%); }
.preview-admin .sidebar-branding { display:flex; align-items:center; gap:10px; padding-bottom:12px; border-bottom:1px solid rgba(255,255,255,.18); }
.preview-admin .brand-mark-sm { width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }.preview-admin .brand-mark-sm img { width:34px; height:34px; object-fit:contain; }
.preview-admin .brand-title { color:#fff; font-size:.82rem; font-weight:800; }.preview-admin .text-soft { color:rgba(232,244,255,.72); }
.preview-admin .sidebar-navigation { padding-top:10px; }.preview-admin .sidebar-nav { display:grid; gap:4px; }.preview-admin .nav-link-admin { display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); text-decoration:none; font-size:.92rem; font-weight:650; }.preview-admin .nav-link-admin i { width:20px; text-align:center; }.preview-admin .nav-link-admin:hover,.preview-admin .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); }.preview-admin .sidebar-footer { margin-top:18px; padding-top:14px; border-top:1px solid rgba(255,255,255,.18); }
.preview-admin .main-panel { flex:1; min-width:0; }.preview-admin .preview-hero { display:flex; justify-content:space-between; align-items:center; padding:24px 28px; margin-bottom:18px; border-radius:18px; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); color:#fff; }.preview-admin .preview-hero h2 { margin:0; color:#fff; }.preview-admin .preview-card { max-width:760px; margin:0 auto; padding:32px; border:1px solid #e4ebf4; border-radius:18px; background:#fff; box-shadow:0 16px 42px rgba(31,54,88,.08); }.preview-admin .preview-photo,.preview-admin .preview-fallback { width:96px; height:96px; border-radius:50%; object-fit:cover; border:3px solid #e7eef7; }.preview-admin .preview-fallback { display:inline-flex; align-items:center; justify-content:center; background:#eaf2ff; color:#2563eb; font-size:2rem; font-weight:800; }.preview-admin .feedback { color:#536178; font-size:1.05rem; line-height:1.75; white-space:pre-wrap; }.preview-admin .status-badge { display:inline-flex; padding:5px 9px; border-radius:999px; font-size:.72rem; font-weight:800; text-transform:capitalize; }.preview-admin .status-published { color:#087e55; background:#e7f8ef; }.preview-admin .status-draft { color:#7b5e16; background:#fff4d6; }.preview-admin .status-unpublished { color:#8a4a4a; background:#fdeaea; }
html[data-theme="dark"] .preview-admin { background:#0f172a; }html[data-theme="dark"] .preview-admin .preview-card { background:#172235; border-color:#2c3a50; }html[data-theme="dark"] .preview-admin .feedback { color:#cbd5e1; }
@media (max-width:767.98px) { .preview-admin { display:block; padding:12px; }.preview-admin .sidebar { display:none; }.preview-admin .preview-hero { align-items:flex-start; flex-direction:column; gap:12px; padding:18px; }.preview-admin .preview-hero .btn { width:100%; }.preview-admin .preview-card { padding:18px; }.preview-admin .preview-actions { display:grid; gap:10px; }.preview-admin .preview-actions .btn { width:100%; } }
</style>

<main class="container-fluid admin-root preview-admin">
    <aside class="sidebar">
        <div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div>
        <div class="sidebar-navigation">
            <nav class="sidebar-nav" aria-label="Sidebar navigation">
                <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a>
                <a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a>
                <a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a>
                <a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
                <a href="testimonials.php" class="nav-link-admin active"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
                <?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?>
                <a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i> Admin Management</a>
                <?php endif; ?>
                <a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
            </nav>
            <div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a></div>
        </div>
    </aside>

    <section class="main-panel">
        <?php $pageH1 = 'Preview Testimonial'; $pageSubtitle = 'Review testimonial details'; require_once __DIR__ . '/../includes/admin-header.php'; ?>
        <div class="preview-hero"><div><h2>Testimonial Preview</h2></div><a href="testimonials.php" class="btn btn-outline-light">Back to Testimonials</a></div>
        <article class="preview-card">
            <div class="d-flex align-items-center gap-3 mb-4">
                <?php if ($photoPath !== ''): ?><img class="preview-photo" src="<?php echo e($photoPath); ?>" alt="<?php echo e((string)$testimonial['candidate_name']); ?>"><?php else: ?><span class="preview-fallback" aria-hidden="true"><?php echo e($initial); ?></span><?php endif; ?>
                <div><h4 class="mb-1"><?php echo e((string)$testimonial['candidate_name']); ?></h4><div class="text-muted"><?php echo e((string)($testimonial['designation'] ?? '')); ?><?php if (!empty($testimonial['designation']) && !empty($testimonial['company_name'])): ?> · <?php endif; ?><?php echo e((string)($testimonial['company_name'] ?? '')); ?></div></div>
            </div>
            <div class="d-flex flex-wrap gap-3 mb-3"><div><strong>Rating:</strong> <span class="text-warning"><i class="bi bi-star-fill"></i></span> <?php echo (int)$testimonial['rating']; ?>/5</div><div><strong>Display order:</strong> <?php echo (int)$testimonial['display_order']; ?></div><div><span class="status-badge status-<?php echo e((string)$testimonial['status']); ?>"><?php echo e((string)$testimonial['status']); ?></span></div></div>
            <div class="feedback mb-4"><?php echo e((string)$testimonial['feedback']); ?></div>
            <div class="preview-actions d-flex justify-content-end gap-2"><a href="testimonials.php" class="btn btn-outline-secondary">Close</a><a href="testimonial-form.php?id=<?php echo (int)$testimonial['id']; ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Edit</a></div>
        </article>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
