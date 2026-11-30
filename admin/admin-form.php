<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_super_admin();

$id = (int)($_GET['id'] ?? 0);
$admin = null;

if ($id > 0) {
    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT id, name, email, phone, role, status FROM users WHERE id = ? AND role = ? LIMIT 1');
    $adminRole = 'admin';
    $stmt->bind_param('is', $id, $adminRole);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $conn->close();
    if (!$admin) {
        http_response_code(404);
        $pageTitle = 'Admin Not Found';
        require_once __DIR__ . '/../includes/header.php';
        ?>
        <main class="container py-5"><div class="card p-4"><h3>Admin Not Found</h3><p class="text-muted">The requested Admin account could not be located.</p><a class="btn btn-primary" href="admin-management.php">Back to Admin Management</a></div></main>
        <?php require_once __DIR__ . '/../includes/footer.php'; exit;
    }
}

$fields = [
    'name' => (string)($admin['name'] ?? ''),
    'email' => (string)($admin['email'] ?? ''),
    'phone' => (string)($admin['phone'] ?? ''),
    'password' => '',
    'confirm_password' => '',
    'status' => (string)($admin['status'] ?? '1'),
];
$errors = [];

if (empty($_SESSION['admin_form_token'])) {
    $_SESSION['admin_form_token'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['admin_form_token'] ?? '');
    if (!hash_equals($_SESSION['admin_form_token'] ?? '', $token)) {
        $errors[] = 'Invalid form submission.';
    }

    foreach (['name','email','phone','password','confirm_password','status'] as $key) {
        $fields[$key] = trim((string)($_POST[$key] ?? $fields[$key]));
    }

    if ($fields['name'] === '' || strlen($fields['name']) > 100) $errors[] = 'Full name is required and must be 100 characters or fewer.';
    if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 150) $errors[] = 'A valid email address is required.';
    if ($fields['phone'] === '' || strlen($fields['phone']) > 20) $errors[] = 'Phone number is required and must be 20 characters or fewer.';

    $status = $id > 0 ? ((int)$fields['status'] === 1 ? 1 : 0) : 1;

    if ($id <= 0) {
        if (strlen($fields['password']) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($fields['password'] !== $fields['confirm_password']) $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        $conn = getDbConnection();

        $duplicateSql = $id > 0
            ? 'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1'
            : 'SELECT id FROM users WHERE email = ? LIMIT 1';
        $duplicate = $conn->prepare($duplicateSql);
        if ($id > 0) {
            $duplicate->bind_param('si', $fields['email'], $id);
        } else {
            $duplicate->bind_param('s', $fields['email']);
        }
        $duplicate->execute();
        if ($duplicate->get_result()->fetch_assoc()) $errors[] = 'This email address is already in use.';
        $duplicate->close();

        if (!$errors) {
            if ($id > 0) {
                $update = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ?, status = ? WHERE id = ? AND role = ? LIMIT 1');
                $normalAdminRole = 'admin';
                $update->bind_param('sssiis', $fields['name'], $fields['email'], $fields['phone'], $status, $id, $normalAdminRole);
            } else {
                $passwordHash = password_hash($fields['password'], PASSWORD_DEFAULT);
                $normalAdminRole = 'admin';
                $status = 1;
                $insert = $conn->prepare('INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)');
                $insert->bind_param('sssssi', $fields['name'], $fields['email'], $fields['phone'], $passwordHash, $normalAdminRole, $status);
            }

            $success = $id > 0 ? $update->execute() : $insert->execute();
            if ($id > 0) $update->close(); else $insert->close();

            if ($success) {
                unset($_SESSION['admin_form_token']);
                $conn->close();
                $_SESSION['admin_management_message'] = $id > 0 ? 'Admin account updated successfully.' : 'Admin account created successfully.';
                header('Location: admin-management.php');
                exit;
            }
            $errors[] = $id > 0 ? 'Unable to update the Admin account.' : 'Unable to create the Admin account.';
        }
        $conn->close();
    }
}

$pageTitle = ($id > 0 ? 'Edit' : 'Add') . ' Admin';
require_once __DIR__ . '/../includes/header.php';

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>

<style>
.admin-form-page{display:flex;gap:24px;min-height:100vh;padding:24px;background:#f4f7fb}.admin-form-page .sidebar{width:248px;flex:0 0 248px;align-self:flex-start;position:sticky;top:24px;min-height:calc(100vh - 48px);padding:18px 14px;border-radius:20px;background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%)}.admin-form-page .sidebar-branding{display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid rgba(255,255,255,.18)}.admin-form-page .brand-mark-sm{width:42px;height:42px;padding:4px;border-radius:12px;background:#fff}.admin-form-page .brand-mark-sm img{width:34px;height:34px}.admin-form-page .brand-title{color:#fff;font-size:.82rem;font-weight:800}.admin-form-page .text-soft{color:rgba(232,244,255,.72)}.admin-form-page .sidebar-navigation{padding-top:10px}.admin-form-page .sidebar-nav{display:grid;gap:4px}.admin-form-page .nav-link-admin{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:rgba(235,246,255,.8);text-decoration:none;font-size:.92rem;font-weight:650}.admin-form-page .nav-link-admin i{width:20px;text-align:center}.admin-form-page .nav-link-admin:hover,.admin-form-page .nav-link-admin.active{color:#fff;background:rgba(255,255,255,.18)}.admin-form-page .sidebar-footer{margin-top:18px;padding-top:14px;border-top:1px solid rgba(255,255,255,.18)}.admin-form-page .main-panel{flex:1;min-width:0}.admin-form-hero{display:flex;justify-content:space-between;align-items:center;padding:24px 28px;margin-bottom:18px;border-radius:18px;color:#fff;background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%)}.admin-form-hero h2{margin:0;color:#fff}.admin-form-hero p{margin:6px 0 0;color:rgba(255,255,255,.78)}.admin-form-card{padding:24px;border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px rgba(31,54,88,.05)}.admin-form-card .form-label{font-weight:700}.admin-form-card .form-control,.admin-form-card .form-select{min-height:46px;border-radius:10px}html[data-theme="dark"] .admin-form-page{background:#0f172a}html[data-theme="dark"] .admin-form-card{background:#172235;border-color:#2c3a50}html[data-theme="dark"] .admin-form-card .form-control,html[data-theme="dark"] .admin-form-card .form-select{background:#1d2939;color:#e7edf8;border-color:#35445b}@media(max-width:767.98px){.admin-form-page{display:block;padding:12px}.admin-form-page .sidebar{display:none}.admin-form-hero{align-items:flex-start;flex-direction:column;gap:12px;padding:18px}.admin-form-hero .btn{width:100%}.admin-form-card{padding:16px}.admin-form-actions{display:grid;gap:10px}.admin-form-actions .btn{width:100%}}
</style>

<main class="container-fluid admin-root admin-form-page">
    <aside class="sidebar"><div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div><div class="sidebar-navigation"><nav class="sidebar-nav"><a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a><a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a><a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a><a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a><a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a><a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i> Testimonials</a><a href="admin-management.php" class="nav-link-admin active"><i class="bi bi-person-gear"></i> Admin Management</a><a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a></nav><div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a></div></div></aside>
    <section class="main-panel"><div class="admin-form-hero"><div><h2><?php echo $id > 0 ? 'Edit Admin' : 'Add Admin'; ?></h2><p><?php echo $id > 0 ? 'Update an authorized Admin account.' : 'Create a normal Admin account.'; ?></p></div><a href="admin-management.php" class="btn btn-outline-light">Back to Admin Management</a></div>
        <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?php echo e($error); ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="post" class="admin-form-card"><input type="hidden" name="admin_form_token" value="<?php echo e($_SESSION['admin_form_token']); ?>"><div class="row g-3"><div class="col-md-6"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="name" maxlength="100" required class="form-control" value="<?php echo e($fields['name']); ?>"></div><div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" maxlength="150" required class="form-control" value="<?php echo e($fields['email']); ?>"></div><div class="col-md-6"><label class="form-label">Phone <span class="text-danger">*</span></label><input type="text" name="phone" maxlength="20" required class="form-control" value="<?php echo e($fields['phone']); ?>"></div><?php if ($id > 0): ?><div class="col-md-6"><label class="form-label">Account Status</label><select name="status" class="form-select"><option value="1" <?php echo (int)$fields['status'] === 1 ? 'selected' : ''; ?>>Active</option><option value="0" <?php echo (int)$fields['status'] === 0 ? 'selected' : ''; ?>>Inactive</option></select></div><?php else: ?><div class="col-md-6"><label class="form-label">Role</label><input type="text" class="form-control" value="Admin" disabled></div><div class="col-md-6"><label class="form-label">Password <span class="text-danger">*</span></label><input type="password" name="password" minlength="8" maxlength="255" required class="form-control"></div><div class="col-md-6"><label class="form-label">Confirm Password <span class="text-danger">*</span></label><input type="password" name="confirm_password" minlength="8" maxlength="255" required class="form-control"></div><?php endif; ?><div class="col-12 admin-form-actions d-flex justify-content-end gap-2 mt-3"><a href="admin-management.php" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?php echo $id > 0 ? 'Update Admin' : 'Create Admin'; ?></button></div></div></form>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
