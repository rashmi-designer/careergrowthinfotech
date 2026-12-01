<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

if (empty($_SESSION['team_action_token'])) {
    $_SESSION['team_action_token'] = bin2hex(random_bytes(24));
}

$message = (string)($_SESSION['team_message'] ?? '');
$messageType = (string)($_SESSION['team_message_type'] ?? 'success');
unset($_SESSION['team_message'], $_SESSION['team_message_type']);

$isSuperAdmin = (($_SESSION['user_role'] ?? '') === 'super_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $permissionId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($permissionId !== false && $permissionId !== null) {
        $permissionConnection = getDbConnection();
        $permissionStmt = $permissionConnection->prepare('SELECT is_ceo FROM team_members WHERE id = ? LIMIT 1');
        if ($permissionStmt) {
            $permissionStmt->bind_param('i', $permissionId);
            $permissionStmt->execute();
            $permissionRow = $permissionStmt->get_result()->fetch_assoc();
            $permissionStmt->close();
            if ($permissionRow && (int)$permissionRow['is_ceo'] === 1 && !$isSuperAdmin) {
                $_SESSION['team_message'] = 'Only Super Admin may manage the CEO profile.';
                $_SESSION['team_message_type'] = 'danger';
                $permissionConnection->close();
                header('Location: team.php');
                exit;
            }
        }
        $permissionConnection->close();
    }

    $token = (string)($_POST['team_action_token'] ?? '');
    if (!isset($_SESSION['team_action_token']) || !hash_equals($_SESSION['team_action_token'], $token)) {
        $_SESSION['team_message'] = 'Invalid form submission.';
        $_SESSION['team_message_type'] = 'danger';
    } else {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $action = trim((string)($_POST['action'] ?? ''));

        if ($id === false || $id === null) {
            $_SESSION['team_message'] = 'Invalid team member.';
            $_SESSION['team_message_type'] = 'danger';
        } else {
            $conn = getDbConnection();

            $targetStmt = $conn->prepare('SELECT is_ceo, photo FROM team_members WHERE id = ? LIMIT 1');
            $targetIsCeo = 0;
            $targetPhoto = '';
            if ($targetStmt) {
                $targetStmt->bind_param('i', $id);
                $targetStmt->execute();
                $target = $targetStmt->get_result()->fetch_assoc();
                $targetStmt->close();
                if ($target) {
                    $targetIsCeo = (int)$target['is_ceo'];
                    $targetPhoto = (string)($target['photo'] ?? '');
                }
            }

            if ($targetIsCeo === 1 && !$isSuperAdmin) {
                $_SESSION['team_message'] = 'Only Super Admin may manage the CEO profile.';
                $_SESSION['team_message_type'] = 'danger';
            } elseif ($action === 'toggle') {
                $toggleSql = $targetIsCeo === 1
                    ? 'UPDATE team_members SET is_active = 1 - is_active WHERE id = ? AND is_ceo = 1 LIMIT 1'
                    : 'UPDATE team_members SET is_active = 1 - is_active WHERE id = ? AND is_ceo = 0 LIMIT 1';
                $stmt = $conn->prepare($toggleSql);
                if ($stmt) {
                    $stmt->bind_param('i', $id);
                    if ($stmt->execute()) {
                        $_SESSION['team_message'] = $stmt->affected_rows > 0
                            ? 'Team member visibility updated.'
                            : 'Team member was not found.';
                        $_SESSION['team_message_type'] = $stmt->affected_rows > 0 ? 'success' : 'danger';
                    } else {
                        $_SESSION['team_message'] = 'Unable to update team member visibility.';
                        $_SESSION['team_message_type'] = 'danger';
                    }
                    $stmt->close();
                } else {
                    $_SESSION['team_message'] = 'Unable to update team member visibility.';
                    $_SESSION['team_message_type'] = 'danger';
                }
            } elseif ($action === 'delete') {
                $deleteSql = $targetIsCeo === 1
                    ? 'DELETE FROM team_members WHERE id = ? AND is_ceo = 1 LIMIT 1'
                    : 'DELETE FROM team_members WHERE id = ? AND is_ceo = 0 LIMIT 1';
                $stmt = $conn->prepare($deleteSql);
                if ($stmt) {
                    $stmt->bind_param('i', $id);
                    if ($stmt->execute() && $stmt->affected_rows > 0) {
                        if ($targetPhoto !== '') {
                            $photoName = basename($targetPhoto);
                            $path = __DIR__ . '/../uploads/team/' . $photoName;
                            if ($photoName === $targetPhoto && is_file($path)) @unlink($path);
                        }
                        $_SESSION['team_message'] = $targetIsCeo === 1 ? 'CEO profile deleted.' : 'Team member deleted.';
                        $_SESSION['team_message_type'] = 'success';
                    } else {
                        $_SESSION['team_message'] = 'Team member was not found or could not be deleted.';
                        $_SESSION['team_message_type'] = 'danger';
                    }
                    $stmt->close();
                } else {
                    $_SESSION['team_message'] = 'Unable to delete team member.';
                    $_SESSION['team_message_type'] = 'danger';
                }
            } else {
                $_SESSION['team_message'] = 'Invalid team member action.';
                $_SESSION['team_message_type'] = 'danger';
            }

            $conn->close();
        }
    }

    header('Location: team.php');
    exit;
}

$pageTitle = 'Team Management - Admin';
require_once __DIR__ . '/../includes/header.php';

$q = trim((string)($_GET['q'] ?? ''));
if (mb_strlen($q) > 100) $q = mb_substr($q, 0, 100);
$statusFilter = trim((string)($_GET['status'] ?? ''));
if (!in_array($statusFilter, ['', 'active', 'inactive'], true)) $statusFilter = '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$perPage = 10;

$where = ['1 = 1'];
$params = [];
$types = '';

if ($q !== '') {
    $where[] = '(name LIKE ? OR designation LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($statusFilter !== '') {
    $where[] = 'is_active = ?';
    $activeValue = $statusFilter === 'active' ? 1 : 0;
    $params[] = $activeValue;
    $types .= 'i';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$conn = getDbConnection();
$countStmt = $conn->prepare("SELECT COUNT(*) FROM team_members $whereSql");
$totalMembers = 0;
if ($countStmt) {
    if ($params) $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $totalMembers = (int)$countStmt->get_result()->fetch_row()[0];
    $countStmt->close();
}

$totalPages = max(1, (int)ceil($totalMembers / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$members = [];
$listStmt = $conn->prepare("SELECT id, name, designation, photo, bio, is_ceo, is_active, display_order FROM team_members $whereSql ORDER BY is_ceo DESC, display_order ASC, id ASC LIMIT ? OFFSET ?");
if ($listStmt) {
    $bindTypes = $types . 'ii';
    $bindParams = array_merge($params, [$perPage, $offset]);
    $listStmt->bind_param($bindTypes, ...$bindParams);
    $listStmt->execute();
    $result = $listStmt->get_result();
    while ($row = $result->fetch_assoc()) $members[] = $row;
    $listStmt->close();
}
$conn->close();

function team_e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
.team-admin{display:flex;gap:24px;min-height:100vh;padding:24px;background:#f4f7fb}.team-admin .sidebar{width:248px;flex:0 0 248px;align-self:flex-start;position:sticky;top:24px;min-height:calc(100vh - 48px);padding:18px 14px;border-radius:20px;background:linear-gradient(155deg,#102c54,#16497f 56%,#0c8879 130%)}.team-admin .sidebar-branding{display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #ffffff2e}.team-admin .brand-mark-sm{width:42px;height:42px;padding:4px;border-radius:12px;background:#fff}.team-admin .brand-mark-sm img{width:34px;height:34px;object-fit:contain}.team-admin .brand-title{color:#fff;font-size:.82rem;font-weight:800}.team-admin .text-soft{color:#e8f4ffb8}.team-admin .sidebar-navigation{padding-top:10px}.team-admin .sidebar-nav{display:grid;gap:4px}.team-admin .nav-link-admin{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:#ebf6ffd1;text-decoration:none;font-size:.92rem;font-weight:650}.team-admin .nav-link-admin i{width:20px;text-align:center}.team-admin .nav-link-admin:hover,.team-admin .nav-link-admin.active{color:#fff;background:#ffffff2e}.team-admin .sidebar-footer{margin-top:18px;padding-top:14px;border-top:1px solid #ffffff2e}.team-admin .main-panel{flex:1;min-width:0}.team-admin .page-hero{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:24px 28px;margin-bottom:18px;border-radius:18px;color:#fff;background:linear-gradient(118deg,#102c54,#16497f 56%,#0c8879 130%)}.team-admin .page-hero h2{margin:0;color:#fff;font-size:1.55rem}.team-admin .page-hero p{margin:6px 0 0;color:#ffffffc7}.team-admin .table-card{overflow:hidden;border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px #1f36580d}.team-admin .table{margin:0}.team-admin .table th{color:#77849a;background:#fbfdff;font-size:.72rem;text-transform:uppercase}.team-admin .table td{vertical-align:middle}.team-admin .member-photo{width:48px;height:48px;border-radius:50%;object-fit:cover}.team-admin .fallback{display:inline-flex;align-items:center;justify-content:center;background:#eaf2ff;color:#2563eb;font-size:1.8rem}.team-admin .status{padding:5px 9px;border-radius:99px;font-size:.75rem;font-weight:700}.team-admin .active-status{background:#e7f8ef;color:#087e55}.team-admin .hidden-status{background:#fdeaea;color:#8a4a4a}.team-admin .controls-card{padding:16px;margin-bottom:16px;border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px #1f36580d}html[data-theme="dark"] .team-admin{background:#0f172a}html[data-theme="dark"] .team-admin .table-card,html[data-theme="dark"] .team-admin .controls-card{background:#172235;border-color:#2c3a50}html[data-theme="dark"] .team-admin .table{--bs-table-bg:#172235;--bs-table-color:#d5deeb;--bs-table-border-color:#2c3a50}html[data-theme="dark"] .team-admin .table th{background:#1c2a40;color:#b6c4d6}@media(max-width:767.98px){.team-admin{display:block;padding:12px}.team-admin .sidebar{display:none}.team-admin .page-hero{align-items:flex-start;flex-direction:column;padding:18px}.team-admin .controls-card{padding:12px}.team-admin .table-responsive{overflow-x:auto}.team-admin .table{min-width:680px}.team-admin .team-edit-btn { width:34px; height:34px; padding:0; display:inline-flex; align-items:center; justify-content:center; color:#fff; border-color:#2563eb; background:#2563eb; }.team-admin .team-edit-btn i { width:1em; height:1em; display:inline-flex; align-items:center; justify-content:center; line-height:1; font-size:.875rem; color:inherit; opacity:1; transform:none; }.team-admin .team-edit-btn:hover,.team-admin .team-edit-btn:focus,.team-admin .team-edit-btn:active,.team-admin .team-edit-btn:focus-visible { color:#fff; border-color:#1748af; background:#1748af; box-shadow:0 0 0 3px rgba(37,99,235,.18); }.team-admin .team-edit-btn i,.team-admin .team-edit-btn:hover i,.team-admin .team-edit-btn:focus i,.team-admin .team-edit-btn:active i,.team-admin .team-edit-btn:focus-visible i { color:#fff; opacity:1; transform:none; }
</style>
<style>
.team-admin .team-edit-btn,
.team-admin .team-edit-btn.btn { width:34px; height:34px; min-width:34px; padding:0; display:inline-flex; align-items:center; justify-content:center; color:#fff; border-color:#2563eb; background:#2563eb; }
.team-admin .team-edit-btn i,
.team-admin .team-edit-btn:hover i,
.team-admin .team-edit-btn:focus i,
.team-admin .team-edit-btn:active i,
.team-admin .team-edit-btn:focus-visible i { width:1em; height:1em; display:inline-flex; align-items:center; justify-content:center; line-height:1; font-size:.875rem; color:#fff; opacity:1; transform:none; }
.team-admin .team-edit-btn:hover,
.team-admin .team-edit-btn:focus,
.team-admin .team-edit-btn:active,
.team-admin .team-edit-btn:focus-visible { color:#fff; border-color:#1748af; background:#1748af; box-shadow:0 0 0 3px rgba(37,99,235,.18); }
</style>
<main class="container-fluid admin-root team-admin">
<aside class="sidebar"><div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div><div class="sidebar-navigation"><nav class="sidebar-nav" aria-label="Sidebar navigation">
<a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i>Dashboard</a><a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i>Jobs</a><a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i>Applicants</a><a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i>Candidates</a><a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i>Contact Messages</a><a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i>Testimonials</a><a href="team.php" class="nav-link-admin active"><i class="bi bi-person-lines-fill"></i>Our Team</a><?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?><a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i>Admin Management</a><?php endif; ?><a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i>Settings</a>
</nav><div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i>Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i>Logout</a></div></div></aside>
<section class="main-panel"><?php $pageH1='Our Team';$pageSubtitle='Manage About page team profiles';require __DIR__.'/../includes/admin-header.php'; ?>
<div class="page-hero"><div><h2>Our Team</h2><p>View CEO and team profiles; Super Admin manages CEO controls.</p></div><div class="d-flex flex-wrap gap-2"><?php if ($isSuperAdmin): ?><a href="team-form.php?ceo=1" class="btn btn-light"><i class="bi bi-person-badge me-1"></i>Add / Manage CEO</a><?php endif; ?><a href="team-form.php" class="btn btn-light"><i class="bi bi-plus-lg me-1"></i>Add Team Member</a></div></div>
<?php if ($message !== ''): ?><div class="alert alert-<?php echo team_e($messageType); ?>"><?php echo team_e($message); ?></div><?php endif; ?>
<div class="controls-card">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-lg-6">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" id="q" name="q" class="form-control" placeholder="Search by name or designation" value="<?php echo team_e($q); ?>" aria-label="Search team members">
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="team.php" class="btn btn-outline-secondary">Clear</a>
        </div>
    </form>
</div>
<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Designation</th>
                    <th>Visibility</th>
                    <th>Order</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$members): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">No team members yet.</td>
                    </tr>
                <?php else: foreach ($members as $member): $photo=trim((string)$member['photo']); ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($photo !== '' && is_file(__DIR__.'/../uploads/team/'.basename($photo))): ?>
                                    <img class="member-photo" src="../uploads/team/<?php echo team_e(basename($photo)); ?>" alt="">
                                <?php else: ?>
                                    <span class="member-photo fallback"><i class="bi bi-person-circle"></i></span>
                                <?php endif; ?>
                                <strong><?php echo team_e((string)$member['name']); ?></strong>
                            </div>
                        </td>
                        <td><?php echo team_e((string)$member['designation']); ?></td>
                        <td>
                            <span class="status <?php echo (int)$member['is_active']?'active-status':'hidden-status'; ?>">
                                <?php echo (int)$member['is_active']?'Visible':'Hidden'; ?>
                            </span>
                        </td>
                        <td><?php echo (int)$member['display_order']; ?></td>
                        <td>
                            <div class="d-flex justify-content-end gap-1">
                                <?php if ((int)$member['is_ceo'] === 1): ?>
                                    <?php if ($isSuperAdmin): ?>
                                        <a class="btn btn-sm btn-outline-primary team-edit-btn" href="team-form.php?id=<?php echo (int)$member['id']; ?>&amp;ceo=1" aria-label="Edit CEO profile"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                        <form method="post"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary" title="Toggle CEO visibility"><i class="bi bi-eye<?php echo (int)$member['is_active']?'':'-slash'; ?>"></i></button></form>
                                        <form method="post" onsubmit="return confirm('Delete the CEO profile?')"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" title="Delete CEO profile"><i class="bi bi-trash"></i></button></form>
                                    <?php else: ?>
                                        <span class="text-muted small">Super Admin only</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-outline-primary team-edit-btn" href="team-form.php?id=<?php echo (int)$member['id']; ?>" aria-label="Edit member"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                                    <form method="post"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary" title="Toggle visibility"><i class="bi bi-eye<?php echo (int)$member['is_active']?'':'-slash'; ?>"></i></button></form>
                                    <form method="post" onsubmit="return confirm('Delete this team member?')"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" title="Delete member"><i class="bi bi-trash"></i></button></form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<nav class="d-flex justify-content-end align-items-center flex-wrap gap-3 py-4" aria-label="Team pagination">
    <ul class="pagination mb-0">
        <?php if ($totalPages > 1): ?>
            <li class="page-item <?php echo $page === 1 ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo max(1, $page - 1); ?>&amp;q=<?php echo rawurlencode($q); ?>&amp;status=<?php echo rawurlencode($statusFilter); ?>" <?php echo $page === 1 ? 'tabindex="-1" aria-disabled="true"' : ''; ?>>Previous</a>
            </li>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>&amp;q=<?php echo rawurlencode($q); ?>&amp;status=<?php echo rawurlencode($statusFilter); ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo $page === $totalPages ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo min($totalPages, $page + 1); ?>&amp;q=<?php echo rawurlencode($q); ?>&amp;status=<?php echo rawurlencode($statusFilter); ?>" <?php echo $page === $totalPages ? 'tabindex="-1" aria-disabled="true"' : ''; ?>>Next</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
</section>
</main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
