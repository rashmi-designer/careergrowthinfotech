<?php

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

$pageTitle = 'Settings - Admin';
require_once __DIR__ . '/../includes/header.php';

// Settings page - currently only has Appearance (Dark Mode) which is handled client-side
// in admin-header.php using localStorage
$conn = getDbConnection();
$adminId = (int)($_SESSION['user_id'] ?? 0);
$adminRole = (string)($_SESSION['user_role'] ?? 'admin');
if (!in_array($adminRole, ['admin', 'super_admin'], true)) {
    $adminRole = 'admin';
}

$admin = null;
if ($adminId > 0) {
    $adminStmt = $conn->prepare('SELECT id, name, email, role, status FROM users WHERE id = ? AND role = ? LIMIT 1');
    if ($adminStmt) {
        $adminStmt->bind_param('is', $adminId, $adminRole);
        $adminStmt->execute();
        $result = $adminStmt->get_result();
        $admin = $result->fetch_assoc();
        $adminStmt->close();
    }
}

if (!$admin) {
    $conn->close();
    header('Location: login.php');
    exit;
}

$passwordErrors = [];
$passwordSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password_update'])) {
    $currentPassword = trim((string)($_POST['current_password'] ?? ''));
    $newPassword = trim((string)($_POST['new_password'] ?? ''));
    $confirmPassword = trim((string)($_POST['confirm_password'] ?? ''));

    if ($currentPassword === '') {
        $passwordErrors[] = 'Current password is required.';
    }
    if ($newPassword === '') {
        $passwordErrors[] = 'New password is required.';
    } elseif (strlen($newPassword) < 8) {
        $passwordErrors[] = 'New password must be at least 8 characters long.';
    }
    if ($confirmPassword === '') {
        $passwordErrors[] = 'Please confirm your new password.';
    }
    if ($newPassword !== '' && $confirmPassword !== '' && $newPassword !== $confirmPassword) {
        $passwordErrors[] = 'New password and confirmation do not match.';
    }

    if (empty($passwordErrors)) {
        $passwordCheckStmt = $conn->prepare('SELECT password FROM users WHERE id = ? AND role = ? LIMIT 1');
        if ($passwordCheckStmt) {
            $passwordCheckStmt->bind_param('is', $adminId, $adminRole);
            $passwordCheckStmt->execute();
            $passwordResult = $passwordCheckStmt->get_result();
            $existingUser = $passwordResult->fetch_assoc();
            $passwordCheckStmt->close();

            if (!$existingUser || !password_verify($currentPassword, (string)($existingUser['password'] ?? ''))) {
                $passwordErrors[] = 'Current password is incorrect.';
            }
        } else {
            $passwordErrors[] = 'Unable to verify your current password right now.';
        }
    }

    if (empty($passwordErrors)) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $passwordUpdateStmt = $conn->prepare('UPDATE users SET password = ? WHERE id = ? AND role = ? LIMIT 1');
        if ($passwordUpdateStmt) {
            $passwordUpdateStmt->bind_param('sis', $hashedPassword, $adminId, $adminRole);
            $passwordUpdated = $passwordUpdateStmt->execute();
            $passwordUpdateStmt->close();

            if ($passwordUpdated) {
                session_regenerate_id(true);
                $passwordSuccess = 'Your password was changed successfully.';
            } else {
                $passwordErrors[] = 'Unable to update your password right now.';
            }
        } else {
            $passwordErrors[] = 'Unable to update your password right now.';
        }
    }
}

$conn->close();
?>

<style>
.admin-root {
    min-height: 100vh;
    display: flex;
    align-items: stretch;
    gap: 1.5rem;
    padding: 1.5rem;
    background: linear-gradient(180deg, rgba(13,110,253,0.02), rgba(255,255,255,0));
}

.sidebar {
    width: 260px;
    background: var(--cg-white);
    border: 1px solid var(--cg-border);
    border-radius: 1rem;
    padding: 1rem;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.05);
    position: sticky;
    top: 1rem;
    height: fit-content;
}

.brand-wrap {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    padding: 0.25rem 0 1rem;
    border-bottom: 1px solid rgba(15, 23, 42, 0.04);
}

.sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
    margin-top: 1rem;
}

.nav-link-admin {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.7rem 0.8rem;
    border-radius: 0.65rem;
    font-weight: 600;
    color: var(--cg-accent);
    text-decoration: none;
}

.nav-link-admin:hover,
.nav-link-admin:focus {
    color: var(--cg-primary);
    background: rgba(13,110,253,0.04);
    text-decoration: none;
}

.nav-link-admin.active {
    background: rgba(13,110,253,0.07);
    color: var(--cg-primary);
}

.sidebar-footer {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid rgba(15, 23, 42, 0.04);
}

.main-panel {
    flex: 1 1 auto;
    min-width: 0;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.topbar-title h1 {
    font-size: clamp(1.5rem, 2vw, 2rem);
    margin: 0;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.topbar-subtitle {
    font-size: 0.9rem;
    color: var(--cg-muted);
}

.user-pill {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    background: var(--cg-white);
    border: 1px solid var(--cg-border);
    border-radius: 999px;
    padding: 0.5rem 0.8rem;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
}

.user-pill .avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(13,110,253,0.1);
    color: var(--cg-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.card-panel {
    background: var(--cg-white);
    border: 1px solid var(--cg-border);
    border-radius: 1rem;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.04);
}

.header-panel {
    padding: 1.1rem 1.4rem;
    margin-bottom: 1rem;
}

.page-kicker {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--cg-primary);
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.header-panel h2 {
    margin: 0;
    font-size: clamp(1.6rem, 2.4vw, 2.2rem);
    letter-spacing: -0.03em;
}

.header-panel p {
    color: var(--cg-muted);
    margin-top: 0.35rem;
}

.settings-layout {
    display: grid;
    gap: 1rem;
}

.settings-card {
    padding: 1.15rem 1.2rem;
}

.settings-card h3 {
    margin: 0 0 0.65rem;
    color: var(--cg-accent);
    font-size: 1.08rem;
}

.settings-card p {
    color: var(--cg-muted);
    margin-bottom: 1rem;
}

.settings-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1rem;
    border: 1px solid var(--cg-border);
    border-radius: 0.85rem;
    background: rgba(13,110,253,0.01);
}

.settings-option-text h4 {
    margin: 0 0 0.25rem;
    color: var(--cg-accent);
    font-size: 0.95rem;
    font-weight: 600;
}

.settings-option-text p {
    color: var(--cg-muted);
    margin: 0;
    font-size: 0.85rem;
}

@media (max-width: 991.98px) {
    .admin-root {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        position: static;
    }

    .settings-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 575.98px) {
    .admin-root {
        padding: 1rem;
    }

    .topbar {
        flex-wrap: wrap;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}
/* Shared admin visual language: presentation-only overrides. */
.admin-root { gap:24px; padding:24px; background:#f4f7fb; }.admin-root .sidebar { width:248px; min-height:calc(100vh - 48px); height:auto; align-self:flex-start; padding:18px 14px; border:1px solid rgba(255,255,255,.14); border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%) !important; box-shadow:0 18px 42px rgba(20,57,102,.22); }.sidebar .brand-wrap { gap:10px; padding:4px 8px 10px; border-color:rgba(255,255,255,.18); }.sidebar .brand-wrap > div { min-width:0; display:flex; flex-direction:column; justify-content:center; line-height:1.15; }.sidebar .brand-mark-sm { display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }.sidebar .brand-title { color:#fff; font-size:.82rem; font-weight:800; letter-spacing:-.02em; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }.sidebar .brand-subtitle { color:rgba(232,244,255,.72); font-size:.7rem; line-height:1.2; margin-top:2px; }.sidebar .sidebar-nav { gap:4px; margin-top:10px; }.sidebar .nav-link-admin { position:relative; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); font-size:.92rem; font-weight:650; transition:background .2s ease,color .2s ease,transform .2s ease; }.sidebar .nav-link-admin i { width:20px; font-size:1.08rem; text-align:center; }.sidebar .nav-link-admin:hover,.sidebar .nav-link-admin:focus { color:#fff; background:rgba(255,255,255,.12); transform:translateX(2px); }.sidebar .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); box-shadow:inset 0 1px 0 rgba(255,255,255,.12); }.sidebar .nav-link-admin.active::before { content:""; position:absolute; left:0; width:4px; height:24px; border-radius:0 5px 5px 0; background:#54e2a6; }.sidebar .sidebar-footer { margin-top:10px; padding-top:14px; border-color:rgba(255,255,255,.18); }.sidebar .sidebar-footer .nav-link-admin:last-child { color:#ffd0cd; }.sidebar .sidebar-footer .nav-link-admin:last-child:hover { color:#fff; background:rgba(220,38,38,.2); }.main-panel .admin-topbar { min-height:73px; padding:4px 0 20px; margin-bottom:8px; border:0; }.main-panel .admin-topbar .title-area h1 { color:#12213d; font-size:1.65rem; letter-spacing:-.04em; }.main-panel .admin-topbar .subtitle { color:#77849a; }.main-panel .header-search,.main-panel .header-clock,.main-panel .dark-toggle,.main-panel .profile-control { border-color:#e0e8f2; border-radius:12px; box-shadow:0 5px 16px rgba(29,59,101,.04); }.main-panel .profile-control .avatar { color:#fff; background:linear-gradient(135deg,#1e40af,#3b82f6); }.card-panel { border-color:#e4ebf4; border-radius:17px; box-shadow:0 9px 26px rgba(31,54,88,.05); }.header-panel { padding:22px 24px; }.page-kicker { color:#2563eb; }.header-panel h2 { color:#12213d; font-weight:800; }.settings-nav,.settings-card { border-radius:17px; }.btn { border-radius:10px; }@media (max-width:991.98px) { .admin-root { padding:16px; gap:16px; }.admin-root .sidebar { width:100%; min-height:0; } }
.main-panel > .header-panel { position:relative; overflow:hidden; border-color:transparent; color:#fff; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); box-shadow:0 18px 34px rgba(20,57,102,.18); }.main-panel > .header-panel::after { content:""; position:absolute; right:48px; top:-88px; width:230px; height:230px; border:1px solid rgba(255,255,255,.15); border-radius:50%; }.main-panel > .header-panel > * { position:relative; z-index:1; }.main-panel > .header-panel .page-kicker { color:#c7ece4; }.main-panel > .header-panel h2 { color:#fff; }.main-panel > .header-panel p { color:rgba(235,247,255,.82); }
</style>

<style>
/* Page-scoped fixes for Admin Settings only */
/* Ensure Dark Mode toggle text is visible in default and interactive states without changing behavior */
#themeToggleBtn,
#themeToggleBtn i,
#themeToggleBtn #themeLabel {
    color: #ffffff !important;
}
#themeToggleBtn:hover,
#themeToggleBtn:focus,
#themeToggleBtn:active,
#themeToggleBtn:hover i,
#themeToggleBtn:focus i,
#themeToggleBtn:active i,
#themeToggleBtn:hover #themeLabel,
#themeToggleBtn:focus #themeLabel,
#themeToggleBtn:active #themeLabel {
    color: #ffffff !important;
}

/* Target only the Reset button inside the Security settings card to make it solid brand blue */
.card-panel.settings-card form button[type="reset"] {
    background-color: #0d6efd !important;
    border-color: #0d6efd !important;
    color: #ffffff !important;
}
.card-panel.settings-card form button[type="reset"]:hover,
.card-panel.settings-card form button[type="reset"]:focus,
.card-panel.settings-card form button[type="reset"]:active {
    background-color: #0d6efd !important;
    border-color: #0d6efd !important;
    color: #ffffff !important;
}
</style>

<main class="container-fluid admin-root">
    <aside class="sidebar">
        <div class="sidebar-branding brand-wrap">
            <span class="brand-mark brand-mark-sm">
                <img src="../assets/images/logo.webp" alt="Career Grow Infotech logo" width="34" height="34" loading="lazy">
            </span>
            <div>
                <div class="brand-title">Career Grow Infotech</div>
                <div class="brand-subtitle">Admin Portal</div>
            </div>
        </div>

        <div class="sidebar-navigation">
            <nav class="sidebar-nav" aria-label="Sidebar navigation">
                <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a>
                <a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a>
                <a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a>
                <a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a>
                <a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
                <a href="settings.php" class="nav-link-admin active"><i class="bi bi-gear"></i> Settings</a>
                <a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
                <a href="team.php" class="nav-link-admin"><i class="bi bi-person-lines-fill"></i> Our Team</a>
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
        $pageH1 = 'Settings';
        $pageSubtitle = 'Manage your preferences and security settings';
        require_once __DIR__ . '/../includes/admin-header.php';
        ?>

        <div class="card-panel header-panel">
            <div class="page-kicker"><i class="bi bi-sliders"></i> Admin / Settings</div>
            <div>
                <h2>Settings</h2>
                <p>Customize your preferences for the Career Grow Infotech admin portal.</p>
            </div>
        </div>

        <div class="settings-layout">
            <div class="card-panel settings-card">
                <h3><i class="bi bi-palette me-2" style="color: var(--cg-primary);"></i>Appearance</h3>
                <p>Adjust the visual appearance and theme of the admin portal.</p>

                <div class="settings-option">
                    <div class="settings-option-text">
                        <h4>Dark Mode</h4>
                        <p>Toggle between light and dark theme for the admin interface</p>
                    </div>
                    <button class="btn btn-sm" id="themeToggleBtn" style="min-width: 90px;">
                        <i class="bi bi-moon-fill me-2"></i><span id="themeLabel">Enable</span>
                    </button>
                </div>
            </div>
        </div>

        <script>
        // Dark Mode toggle for Settings page
        function getAdminTheme() {
            try {
                return localStorage.getItem('admin-theme') || 'light';
            } catch (e) {
                return 'light';
            }
        }

        function updateThemeLabel() {
            const currentTheme = getAdminTheme();
            const label = document.getElementById('themeLabel');
            const btn = document.getElementById('themeToggleBtn');
            
            if (currentTheme === 'dark') {
                label.textContent = 'Disable';
                btn.className = 'btn btn-sm btn-primary';
            } else {
                label.textContent = 'Enable';
                btn.className = 'btn btn-sm btn-outline-primary';
            }
        }

        // Initialize label on page load
        updateThemeLabel();

        // Theme toggle handler
        document.getElementById('themeToggleBtn').addEventListener('click', function(){
            const currentTheme = getAdminTheme();
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            try {
                localStorage.setItem('admin-theme', newTheme);
            } catch (e) {
                // localStorage may be unavailable; theme still works for current session
            }
            
            if (newTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-theme');
            }
            
            updateThemeLabel();
        });
        </script>

        <div class="card-panel settings-card" style="margin-top: 1rem;">
            <h3><i class="bi bi-shield-lock me-2" style="color: var(--cg-primary);"></i>Security</h3>
            <p>Update your password for the current administrator account.</p>

            <?php if (!empty($passwordErrors)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php foreach ($passwordErrors as $error): ?>
                        <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($passwordSuccess)): ?>
                <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($passwordSuccess, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="password_update" value="1">
                <div class="form-grid">
                    <div class="form-field full">
                        <label class="form-label" for="current-password">Current Password</label>
                        <input class="form-control" id="current-password" type="password" name="current_password" placeholder="Enter your current password" required>
                    </div>

                    <div class="form-field full">
                        <label class="form-label" for="new-password">New Password</label>
                        <input class="form-control" id="new-password" type="password" name="new_password" placeholder="Enter a new password" required>
                    </div>

                    <div class="form-field full">
                        <label class="form-label" for="confirm-password">Confirm New Password</label>
                        <input class="form-control" id="confirm-password" type="password" name="confirm_password" placeholder="Re-enter new password" required>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Update Password</button>
                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                </div>
            </form>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
