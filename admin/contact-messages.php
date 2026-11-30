<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

$contactFlashMessage = $_SESSION['contact_message_flash'] ?? '';
$contactFlashType = $_SESSION['contact_message_type'] ?? 'success';
if ($contactFlashMessage !== '') {
    unset($_SESSION['contact_message_flash'], $_SESSION['contact_message_type']);
}

$pageTitle = 'Contact Messages - Admin';
require_once __DIR__ . '/../includes/header.php';

$conn = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_contact_message') {
    $deleteId = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;

    if ($deleteId <= 0) {
        $_SESSION['contact_message_flash'] = 'Unable to delete this message. Please try again.';
        $_SESSION['contact_message_type'] = 'danger';
        header('Location: contact-messages.php');
        exit;
    }

    $deleteStmt = $conn->prepare('DELETE FROM contact_messages WHERE id = ? LIMIT 1');
    $deleteSucceeded = false;
    if ($deleteStmt) {
        $deleteStmt->bind_param('i', $deleteId);
        $deleteSucceeded = $deleteStmt->execute();
        $deleteStmt->close();
    }

    if ($deleteSucceeded) {
        $_SESSION['contact_message_flash'] = 'The contact message has been deleted successfully.';
        $_SESSION['contact_message_type'] = 'success';
        header('Location: contact-messages.php');
        exit;
    }

    $_SESSION['contact_message_flash'] = 'Unable to delete this message. Please try again.';
    $_SESSION['contact_message_type'] = 'danger';
    header('Location: contact-messages.php?id=' . urlencode((string)$deleteId));
    exit;
}

// Handle mark as read when viewing a message
$detailId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($detailId > 0) {
    // Mark this message as read
    $readStmt = $conn->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?');
    if ($readStmt) {
        $readStmt->bind_param('i', $detailId);
        $readStmt->execute();
        $readStmt->close();
    }
}

// Fetch all messages
$messages = [];
$sql = 'SELECT id, name, email, phone, subject, message, created_at, is_read FROM contact_messages ORDER BY created_at DESC';

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    $stmt->close();
}

// Count unread messages
$unreadCount = 0;
$countStmt = $conn->prepare('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
if ($countStmt) {
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult->fetch_row();
    $unreadCount = (int)($countRow[0] ?? 0);
    $countStmt->close();
}

// Fetch selected message details
$selectedMessage = null;
if ($detailId > 0) {
    $detailSql = 'SELECT id, name, email, phone, subject, message, created_at, is_read FROM contact_messages WHERE id = ?';
    $detailStmt = $conn->prepare($detailSql);
    if ($detailStmt) {
        $detailStmt->bind_param('i', $detailId);
        $detailStmt->execute();
        $detailResult = $detailStmt->get_result();
        $selectedMessage = $detailResult->fetch_assoc();
        $detailStmt->close();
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
        flex-wrap: wrap;
    }

    .card-panel {
        background: var(--cg-white);
        border: 1px solid var(--cg-border);
        border-radius: 1rem;
        padding: 1.25rem;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.04);
        margin-bottom: 1rem;
    }

    .page-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.78rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--cg-primary);
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .unread-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.25rem 0.6rem;
        border-radius: 0.4rem;
        font-size: 0.7rem;
        font-weight: 700;
        background: rgba(13, 110, 253, 0.15);
        color: var(--cg-primary);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .user-pill {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        background: rgba(13,110,253,0.04);
        border: 1px solid rgba(13,110,253,0.06);
        border-radius: 999px;
        padding: 0.5rem 0.8rem;
    }

    .avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: rgba(13,110,253,0.08);
        color: var(--cg-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
    }

    .detail-item {
        border: 1px solid var(--cg-border);
        border-radius: 0.75rem;
        padding: 0.9rem;
        background: rgba(13,110,253,0.02);
    }

    .detail-item .label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--cg-muted);
        margin-bottom: 0.35rem;
    }

    .message-box {
        white-space: pre-wrap;
        line-height: 1.7;
        color: var(--cg-text);
        margin: 0;
    }

    .table-wrap {
        overflow-x: auto;
    }

    .table {
        margin-bottom: 0;
        width: 100%;
    }

    .message-row.unread {
        background-color: rgba(13, 110, 253, 0.05);
    }

    .message-row.unread td:first-child,
    .message-row.unread td:nth-child(4) {
        font-weight: 700;
        color: var(--cg-text);
    }

    .message-row.read td {
        color: var(--cg-text);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.3rem 0.55rem;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 700;
        background: rgba(13,110,253,0.08);
        color: var(--cg-primary);
    }

    .read-status {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .read-status.unread {
        color: var(--cg-primary);
    }

    .read-status.unread::before {
        content: '●';
    }

    .read-status.read {
        color: var(--cg-muted);
    }

    .detail-actions {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .btn-close-modal {
        background: linear-gradient(180deg, #475569 0%, #334155 100%);
        border: 1px solid rgba(51, 65, 85, 0.95);
        color: #ffffff;
        border-radius: 0.625rem;
        padding: 0.5rem 1rem;
        font-weight: 600;
        transition: background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .btn-close-modal:hover,
    .btn-close-modal:focus,
    .btn-close-modal:active {
        background: linear-gradient(180deg, #334155 0%, #1e293b 100%);
        border-color: rgba(30, 41, 59, 0.95);
        color: #ffffff;
        box-shadow: 0 0 0 0.2rem rgba(71, 85, 105, 0.18);
        transform: translateY(-1px);
    }

    .btn-danger-soft {
        background: #fff1f2;
        border: 1px solid rgba(220, 38, 38, 0.2);
        color: #b42318;
    }

    .btn-danger-soft:hover,
    .btn-danger-soft:focus {
        background: #fee4e2;
        border-color: rgba(220, 38, 38, 0.3);
        color: #991b1b;
    }

    .cg-confirm-modal {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        z-index: 1200;
    }

    .cg-confirm-modal.visible {
        display: flex;
    }

    .cg-confirm-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.64);
    }

    .cg-confirm-dialog {
        position: relative;
        z-index: 1201;
        width: min(100%, 420px);
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 1rem;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
        padding: 1.25rem;
    }

    .cg-confirm-dialog h4 {
        color: #0f172a;
        margin-bottom: 0.5rem;
    }

    .cg-confirm-dialog p {
        color: #475569;
        margin-bottom: 1rem;
        line-height: 1.6;
    }

    .cg-confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    @media (max-width: 991.98px) {
        .admin-root {
            flex-direction: column;
            padding: 1rem;
        }

        .sidebar {
            width: 100%;
            position: static;
        }
    }

    @media (max-width: 575.98px) {
        .detail-actions,
        .cg-confirm-actions {
            width: 100%;
        }

        .detail-actions .btn,
        .cg-confirm-actions .btn {
            flex: 1 1 100%;
        }
    }
/* Shared admin visual language: presentation-only overrides. */
.admin-root { gap:24px; padding:24px; background:#f4f7fb; }.admin-root .sidebar { width:248px; min-height:calc(100vh - 48px); height:auto; align-self:flex-start; padding:18px 14px; border:1px solid rgba(255,255,255,.14); border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%) !important; box-shadow:0 18px 42px rgba(20,57,102,.22); }.sidebar .brand-wrap { gap:10px; padding:4px 8px 10px; border-color:rgba(255,255,255,.18); }.sidebar .brand-wrap > div { min-width:0; display:flex; flex-direction:column; justify-content:center; line-height:1.15; }.sidebar .brand-mark-sm { display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }.sidebar .brand-title { color:#fff; font-size:.82rem; font-weight:800; letter-spacing:-.02em; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }.sidebar .brand-subtitle { color:rgba(232,244,255,.72); font-size:.7rem; line-height:1.2; margin-top:2px; }.sidebar .sidebar-nav { gap:4px; margin-top:10px; }.sidebar .nav-link-admin { position:relative; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); font-size:.92rem; font-weight:650; transition:background .2s ease,color .2s ease,transform .2s ease; }.sidebar .nav-link-admin i { width:20px; font-size:1.08rem; text-align:center; }.sidebar .nav-link-admin:hover,.sidebar .nav-link-admin:focus { color:#fff; background:rgba(255,255,255,.12); transform:translateX(2px); }.sidebar .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); box-shadow:inset 0 1px 0 rgba(255,255,255,.12); }.sidebar .nav-link-admin.active::before { content:""; position:absolute; left:0; width:4px; height:24px; border-radius:0 5px 5px 0; background:#54e2a6; }.sidebar .sidebar-footer { margin-top:10px; padding-top:14px; border-color:rgba(255,255,255,.18); }.sidebar .sidebar-footer .nav-link-admin:last-child { color:#ffd0cd; }.sidebar .sidebar-footer .nav-link-admin:last-child:hover { color:#fff; background:rgba(220,38,38,.2); }.main-panel .admin-topbar { min-height:73px; padding:4px 0 20px; margin-bottom:8px; border:0; }.main-panel .admin-topbar .title-area h1 { color:#12213d; font-size:1.65rem; letter-spacing:-.04em; }.main-panel .admin-topbar .subtitle { color:#77849a; }.main-panel .header-search,.main-panel .header-clock,.main-panel .dark-toggle,.main-panel .profile-control { border-color:#e0e8f2; border-radius:12px; box-shadow:0 5px 16px rgba(29,59,101,.04); }.main-panel .profile-control .avatar { color:#fff; background:linear-gradient(135deg,#1e40af,#3b82f6); }.card-panel { border-color:#e4ebf4; border-radius:17px; box-shadow:0 9px 26px rgba(31,54,88,.05); }.page-kicker { color:#2563eb; }.table thead th { color:#77849a; font-size:.72rem; letter-spacing:.06em; text-transform:uppercase; }.btn { border-radius:10px; }@media (max-width:991.98px) { .admin-root { padding:16px; gap:16px; }.admin-root .sidebar { width:100%; min-height:0; } }
.main-panel > .page-intro-panel { position:relative; overflow:hidden; border-color:transparent; color:#fff; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); box-shadow:0 18px 34px rgba(20,57,102,.18); }.main-panel > .page-intro-panel::after { content:""; position:absolute; right:48px; top:-88px; width:230px; height:230px; border:1px solid rgba(255,255,255,.15); border-radius:50%; }.main-panel > .page-intro-panel > * { position:relative; z-index:1; }.main-panel > .page-intro-panel .page-kicker { color:#c7ece4; }.main-panel > .page-intro-panel h2 { color:#fff; }.main-panel > .page-intro-panel p,.main-panel > .page-intro-panel .text-muted { color:rgba(235,247,255,.82) !important; }.main-panel > .page-intro-panel .unread-badge { color:#d8fff0; background:rgba(255,255,255,.14); }
</style>

<main class="container-fluid admin-root">
    <aside class="sidebar">
        <div class="sidebar-branding brand-wrap">
            <span class="brand-mark brand-mark-sm">
                <a href="dashboard.php" aria-label="Admin dashboard"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo" width="34" height="34" loading="lazy"></a>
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
                <a href="contact-messages.php" class="nav-link-admin active"><i class="bi bi-envelope-paper"></i> Contact Messages</a>
                <a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i> Testimonials</a>
                <a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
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
        $pageH1 = 'Contact Messages';
        $pageSubtitle = 'Review inbound inquiries and recruitment-related messages';
        require_once __DIR__ . '/../includes/admin-header.php';
        ?>

        <?php if ($contactFlashMessage !== ''): ?>
            <div class="alert <?php echo $contactFlashType === 'danger' ? 'alert-danger' : 'alert-success'; ?> mx-3 mt-3 mb-0" role="alert" aria-live="polite">
                <div class="fw-semibold mb-1"><?php echo $contactFlashType === 'danger' ? 'Unable to Delete Message' : 'Message Deleted Successfully'; ?></div>
                <div><?php echo htmlspecialchars($contactFlashMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
        <?php endif; ?>

        <div class="card-panel page-intro-panel">
            <div class="page-kicker"><i class="bi bi-envelope-paper"></i> Admin / Contact Messages</div>
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <h2 class="mb-1">Inbound Messages</h2>
                    <p class="mb-0 text-muted">Messages submitted through the public contact form are listed here.</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="fw-semibold text-muted"><?php echo htmlspecialchars((string)count($messages), ENT_QUOTES, 'UTF-8'); ?> total</div>
                    <?php if ($unreadCount > 0): ?>
                        <div class="unread-badge"><i class="bi bi-dot"></i> <?php echo htmlspecialchars((string)$unreadCount, ENT_QUOTES, 'UTF-8'); ?> unread</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($selectedMessage): ?>
            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-3">
                    <div>
                        <div class="page-kicker"><i class="bi bi-envelope-open"></i> Message Details</div>
                        <h3 class="mb-0">Message #<?php echo (int)($selectedMessage['id'] ?? 0); ?></h3>
                    </div>
                    <div class="detail-actions">
                        <a href="contact-messages.php" class="btn btn-outline-secondary">Back to Messages</a>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="label">Name</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars((string)($selectedMessage['name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="detail-item">
                        <div class="label">Email</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars((string)($selectedMessage['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="detail-item">
                        <div class="label">Phone</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars((string)($selectedMessage['phone'] ?? 'Not provided'), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="detail-item">
                        <div class="label">Subject</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars((string)($selectedMessage['subject'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="detail-item">
                        <div class="label">Date / Time</div>
                        <div class="fw-semibold"><?php echo htmlspecialchars((string)($selectedMessage['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                    </div>

                    <div class="detail-item">
                        <div class="label">Status</div>
                        <span class="read-status <?php echo ((int)($selectedMessage['is_read'] ?? 0)) === 0 ? 'unread' : 'read'; ?>">
                            <?php echo ((int)($selectedMessage['is_read'] ?? 0)) === 0 ? 'Unread' : 'Read'; ?>
                        </span>
                    </div>
                </div>

                <div class="detail-item mt-3">
                    <div class="label">Message</div>
                    <p class="message-box"><?php echo nl2br(htmlspecialchars((string)($selectedMessage['message'] ?? ''), ENT_QUOTES, 'UTF-8')); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="card-panel">
            <?php if (empty($messages)): ?>
                <div class="text-center py-4">
                    <div class="mb-2 fs-1 text-primary"><i class="bi bi-envelope"></i></div>
                    <h4>No contact messages yet</h4>
                    <p class="text-muted mb-0">Messages submitted through the public contact form will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Subject</th>
                                <th>Date / Time</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr class="message-row <?php echo ((int)($message['is_read'] ?? 0)) === 0 ? 'unread' : 'read'; ?>">
                                    <td><?php echo htmlspecialchars((string)($message['name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($message['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($message['phone'] ?? 'Not provided'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($message['subject'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars((string)($message['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <span class="read-status <?php echo ((int)($message['is_read'] ?? 0)) === 0 ? 'unread' : 'read'; ?>">
                                            <?php echo ((int)($message['is_read'] ?? 0)) === 0 ? 'Unread' : 'Read'; ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                                     <a href="contact-messages.php?id=<?php echo (int)($message['id'] ?? 0); ?>" 
                                                         class="btn btn-sm btn-primary view-message-btn"
                                                         data-id="<?php echo (int)($message['id'] ?? 0); ?>"
                                                         data-name="<?php echo htmlspecialchars((string)($message['name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                         data-email="<?php echo htmlspecialchars((string)($message['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                         data-subject="<?php echo htmlspecialchars((string)($message['subject'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                         data-created="<?php echo htmlspecialchars((string)($message['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>"
                                                         data-message="<?php echo htmlspecialchars((string)($message['message'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                         data-is-read="<?php echo (int)($message['is_read'] ?? 0); ?>"
                                                     >View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<!-- Modal for viewing full message (page-scoped, lightweight) -->
<div id="cg-message-modal" style="display:none;position:fixed;inset:0;z-index:1200;align-items:center;justify-content:center;padding:24px;"> 
    <div style="position:fixed;inset:0;background:rgba(0,0,0,0.45);" id="cg-modal-backdrop"></div>
    <div style="background:#fff;max-width:900px;width:100%;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,0.3);position:relative;z-index:1201;padding:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <div>
                <div id="cg-modal-subject" style="font-weight:800;font-size:1.05rem"></div>
                <div id="cg-modal-meta" style="font-size:0.9rem;color:#6b7280"></div>
            </div>
        </div>
        <div style="max-height:60vh;overflow:auto;padding-top:8px;">
            <div id="cg-modal-message" class="message-box"></div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:16px;">
            <button type="button" id="cg-modal-delete" class="btn btn-danger">
                <i class="bi bi-trash3"></i> Delete
            </button>
            <button type="button" id="cg-modal-close" class="btn btn-close-modal">Close</button>
        </div>
    </div>
</div>

<div id="cg-delete-confirm-modal" class="cg-confirm-modal" aria-hidden="true">
    <div class="cg-confirm-backdrop" id="cg-delete-confirm-backdrop"></div>
    <div class="cg-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="cg-delete-confirm-title">
        <h4 id="cg-delete-confirm-title">Delete Message?</h4>
        <p>Are you sure you want to delete this message?</p>
        <div class="cg-confirm-actions">
            <button type="button" class="btn btn-outline-secondary" id="cg-delete-cancel">Cancel</button>
            <form method="post" action="contact-messages.php" class="d-inline" id="cg-delete-form">
                <input type="hidden" name="action" value="delete_contact_message">
                <input type="hidden" name="message_id" id="cg-delete-message-id" value="0">
                <button type="submit" class="btn btn-danger" id="cg-delete-submit">
                    <i class="bi bi-trash3"></i> Delete
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    (function(){
        function nl2br(s){ return s.replace(/\r?\n/g,'<br>'); }
        const modal = document.getElementById('cg-message-modal');
        const backdrop = document.getElementById('cg-modal-backdrop');
        const closeBtn = document.getElementById('cg-modal-close');
        const deleteBtn = document.getElementById('cg-modal-delete');
        const subjectEl = document.getElementById('cg-modal-subject');
        const metaEl = document.getElementById('cg-modal-meta');
        const messageEl = document.getElementById('cg-modal-message');

        const deleteModal = document.getElementById('cg-delete-confirm-modal');
        const deleteBackdrop = document.getElementById('cg-delete-confirm-backdrop');
        const deleteCancelBtn = document.getElementById('cg-delete-cancel');
        const deleteMessageId = document.getElementById('cg-delete-message-id');
        let currentMessageId = null;

        function openModal(data){
            currentMessageId = data.id || null;
            subjectEl.textContent = data.subject || 'Message';
            metaEl.textContent = (data.name ? data.name + ' — ' : '') + (data.email ? data.email + ' • ' : '') + (data.created || '');
            messageEl.innerHTML = nl2br(data.message || '');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            if (data.href) {
                fetch(data.href, { credentials: 'same-origin' }).catch(()=>{});
            }
        }

        function closeModal(){
            modal.style.display='none';
            document.body.style.overflow='auto';
            deleteModal.classList.remove('visible');
            deleteModal.setAttribute('aria-hidden', 'true');
        }

        function closeDeleteModal(){
            deleteModal.classList.remove('visible');
            deleteModal.setAttribute('aria-hidden', 'true');
            if (currentMessageId) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function openDeleteModal(messageId){
            deleteMessageId.value = String(messageId || '0');
            deleteModal.classList.add('visible');
            deleteModal.setAttribute('aria-hidden', 'false');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        closeBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', closeModal);
        deleteCancelBtn.addEventListener('click', closeDeleteModal);
        deleteBackdrop.addEventListener('click', closeDeleteModal);
        deleteBtn.addEventListener('click', function () {
            if (currentMessageId) {
                openDeleteModal(currentMessageId);
            }
        });

        document.querySelectorAll('.view-message-btn').forEach(btn=>{
            btn.addEventListener('click', function(e){
                e.preventDefault();
                const data = {
                    id: this.getAttribute('data-id'),
                    name: this.getAttribute('data-name'),
                    email: this.getAttribute('data-email'),
                    subject: this.getAttribute('data-subject'),
                    created: this.getAttribute('data-created'),
                    message: this.getAttribute('data-message'),
                    href: this.getAttribute('href')
                };
                openModal(data);
            });
        });
    })();
</script>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
