<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_super_admin();

if (empty($_SESSION['admin_management_token'])) {
    $_SESSION['admin_management_token'] = bin2hex(random_bytes(16));
}

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['admin_management_token'] ?? '');
    if (!hash_equals($_SESSION['admin_management_token'] ?? '', $token)) {
        $message = 'Invalid form submission.';
        $messageType = 'danger';
    } else {
        $targetId = (int)($_POST['id'] ?? 0);
        $action = trim((string)($_POST['action'] ?? ''));

        if ($targetId <= 0 || !in_array($action, ['activate', 'deactivate'], true)) {
            $message = 'Invalid account action.';
            $messageType = 'danger';
        } else {
            $conn = getDbConnection();
            $stmt = $conn->prepare('SELECT id, role, status FROM users WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $targetId);
            $stmt->execute();
            $target = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$target || $target['role'] !== 'admin') {
                $message = 'Only normal Admin accounts can be activated or deactivated.';
                $messageType = 'danger';
            } elseif ($targetId === (int)($_SESSION['user_id'] ?? 0)) {
                $message = 'You cannot deactivate or modify your own Super Admin account.';
                $messageType = 'danger';
            } else {
                $newStatus = $action === 'activate' ? 1 : 0;
                $update = $conn->prepare('UPDATE users SET status = ? WHERE id = ? AND role = ? LIMIT 1');
                $adminRole = 'admin';
                $update->bind_param('iis', $newStatus, $targetId, $adminRole);
                if ($update->execute()) {
                    $_SESSION['admin_management_token'] = bin2hex(random_bytes(16));
                    $message = $newStatus === 1 ? 'Admin account activated.' : 'Admin account deactivated.';
                } else {
                    $message = 'Unable to update the account status.';
                    $messageType = 'danger';
                }
                $update->close();
            }
            $conn->close();
        }
    }
}

if (!empty($_SESSION['admin_management_message'])) {
    $message = (string)$_SESSION['admin_management_message'];
    unset($_SESSION['admin_management_message']);
}

$pageTitle = 'Admin Management - Admin';
require_once __DIR__ . '/../includes/header.php';

$conn = getDbConnection();
$q = trim((string)($_GET['q'] ?? ''));
$roleFilter = trim((string)($_GET['role'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

if (!in_array($roleFilter, ['', 'admin', 'super_admin'], true)) $roleFilter = '';
if (!in_array($statusFilter, ['', 'active', 'inactive'], true)) $statusFilter = '';

$where = ["role IN ('admin','super_admin')"];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($roleFilter !== '') {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
    $types .= 's';
}
if ($statusFilter !== '') {
    $where[] = 'status = ?';
    $statusValue = $statusFilter === 'active' ? 1 : 0;
    $params[] = $statusValue;
    $types .= 'i';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$countStmt = $conn->prepare("SELECT COUNT(*) FROM users $whereSql");
$total = 0;
if ($countStmt) {
    if ($params) $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $total = (int)$countStmt->get_result()->fetch_row()[0];
    $countStmt->close();
}
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) { $page = $totalPages; $offset = ($page - 1) * $perPage; }

$admins = [];
$listStmt = $conn->prepare("SELECT id, name, email, phone, role, status, created_at FROM users $whereSql ORDER BY role DESC, created_at DESC, id DESC LIMIT ? OFFSET ?");
if ($listStmt) {
    $bindTypes = $types . 'ii';
    $bindParams = array_merge($params, [$perPage, $offset]);
    $listStmt->bind_param($bindTypes, ...$bindParams);
    $listStmt->execute();
    $result = $listStmt->get_result();
    while ($row = $result->fetch_assoc()) $admins[] = $row;
    $listStmt->close();
}
$conn->close();

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>

<style>
.admin-management-page{display:flex;gap:24px;min-height:100vh;padding:24px;background:#f4f7fb}.admin-management-page .sidebar{width:248px;flex:0 0 248px;align-self:flex-start;position:sticky;top:24px;min-height:calc(100vh - 48px);padding:18px 14px;border-radius:20px;background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%);box-shadow:0 18px 42px rgba(20,57,102,.22)}.admin-management-page .sidebar-branding{display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,.18)}.admin-management-page .brand-mark-sm{width:42px;height:42px;padding:4px;border-radius:12px;background:#fff}.admin-management-page .brand-mark-sm img{width:34px;height:34px}.admin-management-page .brand-title{color:#fff;font-size:.82rem;font-weight:800}.admin-management-page .text-soft{color:rgba(232,244,255,.72)}.admin-management-page .sidebar-navigation{padding-top:10px}.admin-management-page .sidebar-nav{display:grid;gap:4px}.admin-management-page .nav-link-admin{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:rgba(235,246,255,.8);text-decoration:none;font-size:.92rem;font-weight:650}.admin-management-page .nav-link-admin i{width:20px;text-align:center}.admin-management-page .nav-link-admin:hover,.admin-management-page .nav-link-admin.active{color:#fff;background:rgba(255,255,255,.18)}.admin-management-page .sidebar-footer{margin-top:18px;padding-top:14px;border-top:1px solid rgba(255,255,255,.18)}.admin-management-page .main-panel{flex:1;min-width:0}.management-hero{display:flex;justify-content:space-between;align-items:center;gap:18px;padding:24px 28px;margin-bottom:18px;border-radius:18px;color:#fff;background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%)}.management-hero h2{margin:0;color:#fff}.management-hero p{margin:6px 0 0;color:rgba(255,255,255,.78)}.management-card{border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px rgba(31,54,88,.05)}.management-filters{padding:16px;margin-bottom:16px}.management-table{overflow:hidden}.management-table .table{margin:0}.management-table th{color:#77849a;background:#fbfdff;font-size:.72rem;text-transform:uppercase}.management-table td{vertical-align:middle}.role-badge,.status-badge{display:inline-flex;padding:5px 9px;border-radius:999px;font-size:.72rem;font-weight:800}.role-super_admin{color:#5b21b6;background:#ede9fe}.role-admin{color:#075fd7;background:#e7f0ff}.status-active{color:#087e55;background:#e7f8ef}.status-inactive{color:#8a4a4a;background:#fdeaea}.action-row{display:flex;justify-content:flex-end;gap:5px}.action-row .btn{width:34px;height:34px;padding:0;display:inline-flex;align-items:center;justify-content:center}.action-row .admin-edit-btn{color:#fff;border-color:#2563eb;background:#2563eb}.action-row .admin-edit-btn i{width:1em;height:1em;display:inline-flex;align-items:center;justify-content:center;line-height:1;font-size:.875rem;color:#fff;opacity:1;transform:none}.action-row .admin-edit-btn:hover,.action-row .admin-edit-btn:focus,.action-row .admin-edit-btn:active,.action-row .admin-edit-btn:focus-visible{color:#fff;border-color:#1748af;background:#1748af;box-shadow:0 0 0 3px rgba(37,99,235,.18)}.action-row .admin-edit-btn i,.action-row .admin-edit-btn:hover i,.action-row .admin-edit-btn:focus i,.action-row .admin-edit-btn:active i,.action-row .admin-edit-btn:focus-visible i{color:#fff;opacity:1;transform:none}html[data-theme="dark"] .admin-management-page{background:#0f172a}html[data-theme="dark"] .management-card{background:#172235;border-color:#2c3a50}html[data-theme="dark"] .management-table .table{--bs-table-bg:#172235;--bs-table-color:#d5deeb;--bs-table-border-color:#2c3a50}html[data-theme="dark"] .management-table th{background:#1c2a40;color:#b6c4d6}@media(max-width:767.98px){.admin-management-page{display:block;padding:12px}.admin-management-page .sidebar{display:none}.management-hero{align-items:flex-start;flex-direction:column;padding:18px}.management-hero .btn{width:100%}.management-filters{padding:12px}.management-table{overflow-x:auto}.management-table .table{min-width:760px}}
</style>

<main class="container-fluid admin-root admin-management-page">
    <aside class="sidebar">
        <div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div>
        <div class="sidebar-navigation"><nav class="sidebar-nav" aria-label="Sidebar navigation">
            <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a>
            <a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a>
            <a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a>
            <a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
            <a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
            <a href="admin-management.php" class="nav-link-admin active"><i class="bi bi-person-gear"></i> Admin Management</a>
            <a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
        </nav><div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a></div></div>
    </aside>

    <section class="main-panel">
        <?php $pageH1 = 'Admin Management'; $pageSubtitle = 'Manage Administrator accounts'; require_once __DIR__ . '/../includes/admin-header.php'; ?>
        <div class="management-hero"><div><h2>Admin Management</h2><p>Create and maintain authorized Admin accounts.</p></div><a href="admin-form.php" class="btn btn-light"><i class="bi bi-person-plus me-1"></i> Add Admin</a></div>
        <?php if ($message !== ''): ?><div class="alert alert-<?php echo $messageType === 'success' ? 'success' : 'danger'; ?>"><?php echo e($message); ?></div><?php endif; ?>

        <div class="management-card management-filters"><form method="get" class="row g-2"><div class="col-lg-5"><input type="search" name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Search name, email or phone"></div><div class="col-lg-2"><select name="role" class="form-select"><option value="">All roles</option><option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option><option value="super_admin" <?php echo $roleFilter === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option></select></div><div class="col-lg-2"><select name="status" class="form-select"><option value="">All statuses</option><option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option></select></div><div class="col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit">Search</button><a href="admin-management.php" class="btn btn-outline-secondary">Clear</a></div></form></div>

        <div class="management-card management-table"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Created</th><th class="text-end">Actions</th></tr></thead><tbody>
        <?php if (!$admins): ?><tr><td colspan="8" class="text-center text-muted py-5">No Admin accounts found.</td></tr><?php else: foreach ($admins as $admin): ?>
            <tr><td><?php echo (int)$admin['id']; ?></td><td><strong><?php echo e((string)$admin['name']); ?></strong></td><td><?php echo e((string)$admin['email']); ?></td><td><?php echo e((string)($admin['phone'] ?? '')); ?></td><td><span class="role-badge role-<?php echo e((string)$admin['role']); ?>"><?php echo e(str_replace('_',' ',ucwords((string)$admin['role'], '_'))); ?></span></td><td><span class="status-badge status-<?php echo (int)$admin['status'] === 1 ? 'active' : 'inactive'; ?>"><?php echo (int)$admin['status'] === 1 ? 'Active' : 'Inactive'; ?></span></td><td><?php echo e(date('d M Y', strtotime((string)$admin['created_at']))); ?></td><td><div class="action-row"><?php if ($admin['role'] === 'admin'): ?><a class="btn btn-outline-primary admin-edit-btn" href="admin-form.php?id=<?php echo (int)$admin['id']; ?>" title="Edit" aria-label="Edit Admin"><i class="bi bi-pencil" aria-hidden="true"></i></a><form method="post" class="d-inline" onsubmit="return confirm('Change this Admin account status?');"><input type="hidden" name="admin_management_token" value="<?php echo e($_SESSION['admin_management_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$admin['id']; ?>"><input type="hidden" name="action" value="<?php echo (int)$admin['status'] === 1 ? 'deactivate' : 'activate'; ?>"><button class="btn <?php echo (int)$admin['status'] === 1 ? 'btn-outline-danger' : 'btn-outline-success'; ?>" type="submit" title="<?php echo (int)$admin['status'] === 1 ? 'Deactivate' : 'Activate'; ?>" aria-label="<?php echo (int)$admin['status'] === 1 ? 'Deactivate' : 'Activate'; ?> Admin"><i class="bi <?php echo (int)$admin['status'] === 1 ? 'bi-pause-circle' : 'bi-play-circle'; ?>"></i></button></form><?php else: ?><span class="text-muted small">Protected</span><?php endif; ?></div></td></tr>
        <?php endforeach; endif; ?></tbody></table></div>
        <?php if ($totalPages > 1): ?><nav class="py-3"><ul class="pagination justify-content-center mb-0"><?php $query = ['q'=>$q,'role'=>$roleFilter,'status'=>$statusFilter]; $base = http_build_query(array_filter($query)); for($p=1;$p<=min($totalPages,10);$p++): ?><li class="page-item <?php echo $p === $page ? 'active' : ''; ?>"><a class="page-link" href="admin-management.php?page=<?php echo $p; ?><?php echo $base !== '' ? '&amp;'.$base : ''; ?>"><?php echo $p; ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
