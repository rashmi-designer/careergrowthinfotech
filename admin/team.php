<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

if (empty($_SESSION['team_action_token'])) $_SESSION['team_action_token'] = bin2hex(random_bytes(24));
$message = (string)($_SESSION['team_message'] ?? '');
unset($_SESSION['team_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['team_action_token'] ?? '');
    if (!hash_equals($_SESSION['team_action_token'], $token)) {
        $message = 'Invalid form submission.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $action = (string)($_POST['action'] ?? '');
        $conn = getDbConnection();
        if ($id > 0 && $action === 'toggle') {
            $stmt = $conn->prepare('UPDATE team_members SET is_active = 1 - is_active WHERE id = ? AND is_ceo = 0 LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $message = 'Team member visibility updated.';
        } elseif ($id > 0 && $action === 'delete') {
            $stmt = $conn->prepare('SELECT photo FROM team_members WHERE id = ? AND is_ceo = 0 LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $photo = (string)($stmt->get_result()->fetch_assoc()['photo'] ?? '');
            $stmt->close();
            $stmt = $conn->prepare('DELETE FROM team_members WHERE id = ? AND is_ceo = 0 LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            if ($photo !== '') {
                $path = __DIR__ . '/../uploads/team/' . basename($photo);
                if (is_file($path)) @unlink($path);
            }
            $message = 'Team member deleted.';
        }
        $conn->close();
        $_SESSION['team_message'] = $message;
        header('Location: team.php');
        exit;
    }
}

$conn = getDbConnection();
$result = $conn->query('SELECT id, name, designation, photo, is_active, display_order FROM team_members WHERE is_ceo = 0 ORDER BY display_order ASC, id ASC');
$members = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$conn->close();
$pageTitle = 'Team Management - Admin';
require_once __DIR__ . '/../includes/header.php';
function team_e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<style>
.team-admin{display:flex;gap:24px;min-height:100vh;padding:24px;background:#f4f7fb}.team-admin .sidebar{width:248px;flex:0 0 248px;align-self:flex-start;position:sticky;top:24px;min-height:calc(100vh - 48px);padding:18px 14px;border-radius:20px;background:linear-gradient(155deg,#102c54,#16497f 56%,#0c8879 130%)}.team-admin .sidebar-branding{display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #ffffff2e}.team-admin .brand-mark-sm{width:42px;height:42px;padding:4px;border-radius:12px;background:#fff}.team-admin .brand-mark-sm img{width:34px;height:34px;object-fit:contain}.team-admin .brand-title{color:#fff;font-size:.82rem;font-weight:800}.team-admin .text-soft{color:#e8f4ffb8}.team-admin .sidebar-navigation{padding-top:10px}.team-admin .sidebar-nav{display:grid;gap:4px}.team-admin .nav-link-admin{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:#ebf6ffd1;text-decoration:none;font-size:.92rem;font-weight:650}.team-admin .nav-link-admin i{width:20px;text-align:center}.team-admin .nav-link-admin:hover,.team-admin .nav-link-admin.active{color:#fff;background:#ffffff2e}.team-admin .sidebar-footer{margin-top:18px;padding-top:14px;border-top:1px solid #ffffff2e}.team-admin .main-panel{flex:1;min-width:0}.team-admin .page-hero{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:24px 28px;margin-bottom:18px;border-radius:18px;color:#fff;background:linear-gradient(118deg,#102c54,#16497f 56%,#0c8879 130%)}.team-admin .page-hero h2{margin:0;color:#fff;font-size:1.55rem}.team-admin .page-hero p{margin:6px 0 0;color:#ffffffc7}.team-admin .table-card{overflow:hidden;border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px #1f36580d}.team-admin .table{margin:0}.team-admin .table th{color:#77849a;background:#fbfdff;font-size:.72rem;text-transform:uppercase}.team-admin .table td{vertical-align:middle}.team-admin .member-photo{width:48px;height:48px;border-radius:50%;object-fit:cover}.team-admin .fallback{display:inline-flex;align-items:center;justify-content:center;background:#eaf2ff;color:#2563eb;font-size:1.8rem}.team-admin .status{padding:5px 9px;border-radius:99px;font-size:.75rem;font-weight:700}.team-admin .active-status{background:#e7f8ef;color:#087e55}.team-admin .hidden-status{background:#fdeaea;color:#8a4a4a}html[data-theme="dark"] .team-admin{background:#0f172a}html[data-theme="dark"] .team-admin .table-card{background:#172235;border-color:#2c3a50}html[data-theme="dark"] .team-admin .table{--bs-table-bg:#172235;--bs-table-color:#d5deeb;--bs-table-border-color:#2c3a50}html[data-theme="dark"] .team-admin .table th{background:#1c2a40;color:#b6c4d6}@media(max-width:767.98px){.team-admin{display:block;padding:12px}.team-admin .sidebar{display:none}.team-admin .page-hero{align-items:flex-start;flex-direction:column;padding:18px}.team-admin .table-responsive{overflow-x:auto}.team-admin .table{min-width:680px}}
</style>
<main class="container-fluid admin-root team-admin">
<aside class="sidebar"><div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div><div class="sidebar-navigation"><nav class="sidebar-nav" aria-label="Sidebar navigation">
<a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i>Dashboard</a><a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i>Jobs</a><a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i>Applicants</a><a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i>Candidates</a><a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i>Contact Messages</a><a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i>Testimonials</a><a href="team.php" class="nav-link-admin active"><i class="bi bi-person-lines-fill"></i>Our Team</a><?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?><a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i>Admin Management</a><?php endif; ?><a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i>Settings</a>
</nav><div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i>Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i>Logout</a></div></div></aside>
<section class="main-panel"><?php $pageH1='Our Team';$pageSubtitle='Manage About page team profiles';require __DIR__.'/../includes/admin-header.php'; ?>
<div class="page-hero"><div><h2>Our Team</h2><p>Add team members, update profile photos and manage visibility.</p></div><a href="team-form.php" class="btn btn-light"><i class="bi bi-plus-lg me-1"></i>Add Team Member</a></div>
<?php if ($message !== ''): ?><div class="alert alert-info"><?php echo team_e($message); ?></div><?php endif; ?>
<div class="table-card"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Member</th><th>Designation</th><th>Visibility</th><th>Order</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php if (!$members): ?><tr><td colspan="5" class="text-center text-muted py-5">No team members yet.</td></tr><?php else: foreach ($members as $member): $photo=trim((string)$member['photo']); ?>
<tr><td><div class="d-flex align-items-center gap-2"><?php if ($photo !== '' && is_file(__DIR__.'/../uploads/team/'.basename($photo))): ?><img class="member-photo" src="../uploads/team/<?php echo team_e(basename($photo)); ?>" alt=""><?php else: ?><span class="member-photo fallback"><i class="bi bi-person-circle"></i></span><?php endif; ?><strong><?php echo team_e((string)$member['name']); ?></strong></div></td><td><?php echo team_e((string)$member['designation']); ?></td><td><span class="status <?php echo (int)$member['is_active']?'active-status':'hidden-status'; ?>"><?php echo (int)$member['is_active']?'Visible':'Hidden'; ?></span></td><td><?php echo (int)$member['display_order']; ?></td><td><div class="d-flex justify-content-end gap-1"><a class="btn btn-sm btn-outline-primary" href="team-form.php?id=<?php echo (int)$member['id']; ?>" aria-label="Edit member"><i class="bi bi-pencil"></i></a><form method="post"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm btn-outline-secondary" title="Toggle visibility"><i class="bi bi-eye<?php echo (int)$member['is_active']?'':'-slash'; ?>"></i></button></form><form method="post" onsubmit="return confirm('Delete this team member?')"><input type="hidden" name="team_action_token" value="<?php echo team_e($_SESSION['team_action_token']); ?>"><input type="hidden" name="id" value="<?php echo (int)$member['id']; ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" title="Delete member"><i class="bi bi-trash"></i></button></form></div></td></tr>
<?php endforeach; endif; ?></tbody></table></div></div></section></main>
<?php require_once __DIR__.'/../includes/footer.php'; ?>
