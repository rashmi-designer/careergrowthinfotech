<?php

declare(strict_types=1);
session_start();

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

$pageTitle = 'Applicants - Admin';
require_once __DIR__ . '/../includes/header.php';

$conn = getDbConnection();

function safe_count(mysqli $conn, string $sql): int {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_row();
    $stmt->close();
    return (int)($row[0] ?? 0);
}

$statusValues = [];
$statusStmt = $conn->prepare('SELECT DISTINCT status FROM applications WHERE status IS NOT NULL AND status <> \"\" ORDER BY status ASC');
if ($statusStmt) {
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    while ($row = $statusResult->fetch_row()) {
        $statusValues[] = (string)$row[0];
    }
    $statusStmt->close();
}

$jobOptions = [];
$jobStmt = $conn->prepare('SELECT DISTINCT j.id, j.title FROM jobs j INNER JOIN applications a ON a.job_id = j.id ORDER BY j.title ASC');
if ($jobStmt) {
    $jobStmt->execute();
    $jobResult = $jobStmt->get_result();
    while ($row = $jobResult->fetch_assoc()) {
        $jobOptions[] = $row;
    }
    $jobStmt->close();
}

$kpis = [
    'total' => safe_count($conn, 'SELECT COUNT(*) FROM applications'),
    'pending' => 0,
    'shortlisted' => 0,
    'selected' => 0,
    'rejected' => 0,
];

// Count applications by status using prepared statement and GROUP BY
$statusCountStmt = $conn->prepare('SELECT status, COUNT(*) AS cnt FROM applications GROUP BY status');
if ($statusCountStmt) {
    $statusCountStmt->execute();
    $statusCountResult = $statusCountStmt->get_result();
    while ($row = $statusCountResult->fetch_assoc()) {
        $status = strtolower(trim((string)($row['status'] ?? '')));
        $count = (int)($row['cnt'] ?? 0);
        
        if (str_contains($status, 'new') || str_contains($status, 'applied')) {
            $kpis['pending'] += $count;
        } elseif (str_contains($status, 'shortlist')) {
            $kpis['shortlisted'] += $count;
        } elseif (str_contains($status, 'select') || str_contains($status, 'hire') || str_contains($status, 'offer')) {
            $kpis['selected'] += $count;
        } elseif (str_contains($status, 'reject')) {
            $kpis['rejected'] += $count;
        }
    }
    $statusCountStmt->close();
}

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$jobFilter = trim((string)($_GET['job_id'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
$types = '';

if ($search !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR j.title LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($statusFilter !== '') {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
    $types .= 's';
}

if ($jobFilter !== '') {
    $jobFilterId = (int)$jobFilter;
    $where[] = 'a.job_id = ?';
    $params[] = $jobFilterId;
    $types .= 'i';
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$countSql = "SELECT COUNT(*) FROM applications a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN jobs j ON j.id = a.job_id $whereSql";
$countStmt = $conn->prepare($countSql);
$totalApplications = 0;
if ($countStmt) {
    if (!empty($params)) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $countRow = $countResult->fetch_row();
    $totalApplications = (int)($countRow[0] ?? 0);
    $countStmt->close();
}

$totalPages = max(1, (int)ceil($totalApplications / $perPage));

$applications = [];
$sql = "SELECT a.id, a.user_id, a.job_id, a.resume, a.status, a.applied_at,
        u.name AS candidate_name, u.email AS candidate_email,
        j.title AS job_title, j.location AS job_location,
        j.id AS job_id_value
        FROM applications a
        LEFT JOIN users u ON u.id = a.user_id
        LEFT JOIN jobs j ON j.id = a.job_id
        $whereSql
        ORDER BY a.applied_at DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $bindTypes = $types . 'ii';
        $bindParams = array_merge($params, [$perPage, $offset]);
        $stmt->bind_param($bindTypes, ...$bindParams);
    } else {
        $stmt->bind_param('ii', $perPage, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $applications[] = $row;
    }
    $stmt->close();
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
    padding: 1.2rem 1.4rem;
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
    margin-bottom: 0.4rem;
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

.kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 0.9rem;
    margin-bottom: 1rem;
}

.kpi-card {
    padding: 1rem 1rem 0.9rem;
    border-radius: 0.9rem;
    border: 1px solid var(--cg-border);
    background: var(--cg-white);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
}

.kpi-card .meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.kpi-card .label {
    font-size: 0.8rem;
    color: var(--cg-muted);
    margin-bottom: 0.4rem;
}

.kpi-card .value {
    font-size: 1.5rem;
    font-weight: 800;
    line-height: 1.2;
    margin: 0;
}

.kpi-card .icon {
    width: 42px;
    height: 42px;
    border-radius: 0.75rem;
    background: #eaf1ff;
    color: #2763d7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
}

/* Use the same dashboard KPI palette for quick visual scanning. */
.kpi-card.kpi-green .icon { background: #e7f8f0; color: #08976b; }
.kpi-card.kpi-purple .icon { background: #f2ebff; color: #8856d8; }
.kpi-card.kpi-orange .icon { background: #fff3df; color: #d88020; }
.kpi-card.kpi-red .icon { background: #feeceb; color: #d64745; }

.toolbar-panel {
    padding: 1rem;
    margin-bottom: 1rem;
}

.toolbar-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.search-wrap {
    position: relative;
    flex: 1 1 250px;
    min-width: 0;
}

.search-wrap .bi {
    position: absolute;
    left: 0.8rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--cg-muted);
}

.search-wrap input {
    width: 100%;
    padding-left: 2.4rem;
    min-height: 44px;
}

.toolbar-row .form-select {
    min-height: 44px;
}

.result-count {
    margin-left: auto;
    color: var(--cg-muted);
    font-size: 0.85rem;
    white-space: nowrap;
}

.table-panel {
    padding: 0.2rem 0;
}

.table-wrap {
    width: 100%;
    overflow: auto;
}

.table {
    margin-bottom: 0;
}

.table thead th {
    background: rgba(13,110,253,0.02);
    color: var(--cg-muted);
    font-size: 0.76rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    padding: 0.9rem 1rem;
    border-bottom: 1px solid var(--cg-border);
}

.table tbody td {
    padding: 1rem;
    vertical-align: middle;
    border-bottom: 1px solid rgba(15, 23, 42, 0.04);
}

.table tbody tr:hover {
    background: rgba(13,110,253,0.02);
}

.applicant-cell {
    min-width: 240px;
}

.applicant-name {
    font-weight: 700;
    color: var(--cg-accent);
    line-height: 1.3;
}

.applicant-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    color: var(--cg-muted);
    font-size: 0.83rem;
    margin-top: 0.25rem;
}

.job-brief {
    color: var(--cg-accent);
    font-weight: 600;
}

.badge-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.42rem 0.7rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    white-space: nowrap;
}

.badge-status.pending {
    background: rgba(13,110,253,0.09);
    color: var(--cg-primary);
    border: 1px solid rgba(13,110,253,0.12);
}

.badge-status.shortlisted {
    background: rgba(25,135,84,0.09);
    color: #198754;
    border: 1px solid rgba(25,135,84,0.12);
}

.badge-status.selected {
    background: rgba(255,193,7,0.12);
    color: #b27900;
    border: 1px solid rgba(255,193,7,0.2);
}

.badge-status.rejected {
    background: rgba(220,53,69,0.08);
    color: #b02a37;
    border: 1px solid rgba(220,53,69,0.12);
}

.badge-status.default-state {
    background: rgba(108,117,125,0.08);
    color: var(--cg-muted);
    border: 1px solid rgba(108,117,125,0.12);
}

.table-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    white-space: nowrap;
}

.table-actions .btn {
    padding: 0.45rem 0.7rem;
    font-size: 0.8rem;
}

.empty-box {
    padding: 2.2rem 1.5rem;
    text-align: center;
    color: var(--cg-muted);
}

.empty-box .icon {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: rgba(13,110,253,0.06);
    color: var(--cg-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.8rem;
    font-size: 1.5rem;
}

.empty-box h4 {
    color: var(--cg-accent);
    margin-bottom: 0.35rem;
}

.pagination {
    justify-content: flex-end;
    margin: 1rem 1rem 1rem 0;
}

@media (max-width: 991.98px) {
    .admin-root {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        position: static;
    }

    .kpi-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 767.98px) {
    .toolbar-panel {
        padding: 0.8rem;
    }

    .toolbar-row {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.7rem;
        align-items: stretch;
    }

    .search-wrap,
    .toolbar-row .form-select,
    .toolbar-row .btn,
    .result-count {
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .search-wrap {
        flex: 1 1 auto;
    }

    .toolbar-row .btn {
        min-height: 46px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .result-count {
        margin-left: 0;
        text-align: left;
        white-space: normal;
        line-height: 1.45;
    }
}

@media (max-width: 425.98px) {
    .toolbar-panel {
        padding: 0.7rem;
    }

    .search-wrap input,
    .toolbar-row .form-select,
    .toolbar-row .btn {
        min-height: 46px;
        font-size: 0.95rem;
    }
}

@media (max-width: 575.98px) {
    .admin-root {
        padding: 1rem;
    }

    .topbar {
        flex-wrap: wrap;
    }

    .kpi-grid {
        grid-template-columns: 1fr;
    }
}
/* Shared admin visual language: presentation-only overrides. */
.admin-root { gap:24px; padding:24px; background:#f4f7fb; }.admin-root .sidebar { width:248px; min-height:calc(100vh - 48px); height:auto; align-self:flex-start; padding:18px 14px; border:1px solid rgba(255,255,255,.14); border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%) !important; box-shadow:0 18px 42px rgba(20,57,102,.22); }.sidebar .brand-wrap { gap:10px; padding:4px 8px 10px; border-color:rgba(255,255,255,.18); }.sidebar .brand-wrap > div { min-width:0; display:flex; flex-direction:column; justify-content:center; line-height:1.15; }.sidebar .brand-mark-sm { display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }.sidebar .brand-title { color:#fff; font-size:.82rem; font-weight:800; letter-spacing:-.02em; line-height:1.2; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }.sidebar .brand-subtitle { color:rgba(232,244,255,.72); font-size:.7rem; line-height:1.2; margin-top:2px; }.sidebar .sidebar-nav { gap:4px; margin-top:10px; }.sidebar .nav-link-admin { position:relative; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); font-size:.92rem; font-weight:650; transition:background .2s ease,color .2s ease,transform .2s ease; }.sidebar .nav-link-admin i { width:20px; font-size:1.08rem; text-align:center; }.sidebar .nav-link-admin:hover,.sidebar .nav-link-admin:focus { color:#fff; background:rgba(255,255,255,.12); transform:translateX(2px); }.sidebar .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); box-shadow:inset 0 1px 0 rgba(255,255,255,.12); }.sidebar .nav-link-admin.active::before { content:""; position:absolute; left:0; width:4px; height:24px; border-radius:0 5px 5px 0; background:#54e2a6; }.sidebar .sidebar-footer { margin-top:10px; padding-top:14px; border-color:rgba(255,255,255,.18); }.sidebar .sidebar-footer .nav-link-admin:last-child { color:#ffd0cd; }.sidebar .sidebar-footer .nav-link-admin:last-child:hover { color:#fff; background:rgba(220,38,38,.2); }.main-panel .admin-topbar { min-height:73px; padding:4px 0 20px; margin-bottom:8px; border:0; }.main-panel .admin-topbar .title-area h1 { color:#12213d; font-size:1.65rem; letter-spacing:-.04em; }.main-panel .admin-topbar .subtitle { color:#77849a; }.main-panel .header-search,.main-panel .header-clock,.main-panel .dark-toggle,.main-panel .profile-control { border-color:#e0e8f2; border-radius:12px; box-shadow:0 5px 16px rgba(29,59,101,.04); }.main-panel .profile-control .avatar { color:#fff; background:linear-gradient(135deg,#1e40af,#3b82f6); }.card-panel { border-color:#e4ebf4; border-radius:17px; box-shadow:0 9px 26px rgba(31,54,88,.05); }.header-panel { padding:22px 24px; }.page-kicker { color:#2563eb; }.header-panel h2 { color:#12213d; font-weight:800; }.table-panel .table thead th { color:#77849a; font-size:.72rem; letter-spacing:.06em; text-transform:uppercase; }.btn { border-radius:10px; }@media (max-width:991.98px) { .admin-root { padding:16px; gap:16px; }.admin-root .sidebar { width:100%; min-height:0; } }
.main-panel > .header-panel { position:relative; overflow:hidden; border-color:transparent; color:#fff; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); box-shadow:0 18px 34px rgba(20,57,102,.18); }.main-panel > .header-panel::after { content:""; position:absolute; right:48px; top:-88px; width:230px; height:230px; border:1px solid rgba(255,255,255,.15); border-radius:50%; }.main-panel > .header-panel > * { position:relative; z-index:1; }.main-panel > .header-panel .page-kicker { color:#c7ece4; }.main-panel > .header-panel h2 { color:#fff; }.main-panel > .header-panel p { color:rgba(235,247,255,.82); }.main-panel > .header-panel .text-primary { color:#d8fff0 !important; }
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
                <a href="applicants.php" class="nav-link-admin active"><i class="bi bi-people"></i> Applicants</a>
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
        $pageH1 = 'Applicants';
        $pageSubtitle = 'Manage candidate applications and recruitment workflow';
        require_once __DIR__ . '/../includes/admin-header.php';
        ?>

        <div class="card-panel header-panel">
            <div class="page-kicker"><i class="bi bi-people"></i> Admin / Applicants</div>
            <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <div>
                    <h2>Applicants</h2>
                    <p>Review and track candidate applications submitted across active job posts.</p>
                </div>
                <div class="fw-semibold text-primary"><?php echo htmlspecialchars((string)$kpis['total'], ENT_QUOTES, 'UTF-8'); ?> total applications</div>
            </div>
        </div>

        <div class="kpi-grid">
            <div class="kpi-card kpi-blue">
                <div class="meta">
                    <div>
                        <div class="label">Total Applications</div>
                        <p class="value"><?php echo htmlspecialchars((string)$kpis['total'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="icon"><i class="bi bi-file-earmark-text"></i></div>
                </div>
            </div>

            <div class="kpi-card kpi-orange">
                <div class="meta">
                    <div>
                        <div class="label">Pending</div>
                        <p class="value"><?php echo htmlspecialchars((string)$kpis['pending'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="icon"><i class="bi bi-hourglass-split"></i></div>
                </div>
            </div>

            <div class="kpi-card kpi-purple">
                <div class="meta">
                    <div>
                        <div class="label">Shortlisted</div>
                        <p class="value"><?php echo htmlspecialchars((string)$kpis['shortlisted'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="icon"><i class="bi bi-clipboard-check"></i></div>
                </div>
            </div>

            <div class="kpi-card kpi-green">
                <div class="meta">
                    <div>
                        <div class="label">Selected</div>
                        <p class="value"><?php echo htmlspecialchars((string)$kpis['selected'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="icon"><i class="bi bi-person-check"></i></div>
                </div>
            </div>

            <div class="kpi-card kpi-red">
                <div class="meta">
                    <div>
                        <div class="label">Rejected</div>
                        <p class="value"><?php echo htmlspecialchars((string)$kpis['rejected'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <div class="icon"><i class="bi bi-x-circle"></i></div>
                </div>
            </div>
        </div>

        <div class="card-panel toolbar-panel">
            <style>
            /* Scoped: make only the Apply and Reset buttons in the applicants toolbar have white text */
            .card-panel.toolbar-panel form.toolbar-row > button[type="submit"].btn.btn-outline-primary,
            .card-panel.toolbar-panel form.toolbar-row > a.btn.btn-outline-primary {
                color: #ffffff !important;
            }
            .card-panel.toolbar-panel form.toolbar-row > button[type="submit"].btn.btn-outline-primary:hover,
            .card-panel.toolbar-panel form.toolbar-row > button[type="submit"].btn.btn-outline-primary:focus,
            .card-panel.toolbar-panel form.toolbar-row > button[type="submit"].btn.btn-outline-primary:active,
            .card-panel.toolbar-panel form.toolbar-row > button[type="submit"].btn.btn-outline-primary:focus-visible,
            .card-panel.toolbar-panel form.toolbar-row > a.btn.btn-outline-primary:hover,
            .card-panel.toolbar-panel form.toolbar-row > a.btn.btn-outline-primary:focus,
            .card-panel.toolbar-panel form.toolbar-row > a.btn.btn-outline-primary:active,
            .card-panel.toolbar-panel form.toolbar-row > a.btn.btn-outline-primary:focus-visible {
                color: #ffffff !important;
            }
            </style>
            <form method="get" class="toolbar-row">
                <div class="search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" class="form-control" placeholder="Search by candidate name, email or job title">
                </div>

                <select name="status" class="form-select" aria-label="Filter by application status">
                    <option value="">Status</option>
                    <?php foreach ($statusValues as $statusValue): ?>
                        <option value="<?php echo htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8'); ?>" <?php if ($statusFilter === $statusValue) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($statusValue, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="job_id" class="form-select" aria-label="Filter by job">
                    <option value="">All jobs</option>
                    <?php foreach ($jobOptions as $jobOption): ?>
                        <option value="<?php echo (int)$jobOption['id']; ?>" <?php if ((string)$jobFilter === (string)$jobOption['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars((string)$jobOption['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-outline-primary">Apply</button>
                <a href="applicants.php" class="btn btn-outline-primary">Reset</a>

                <div class="result-count">Showing <?php echo count($applications); ?> of <?php echo $totalApplications; ?> results</div>
            </form>
        </div>

        <div class="card-panel table-panel">
            <?php if (empty($applications)): ?>
                <div class="empty-box">
                    <div class="icon"><i class="bi bi-people"></i></div>
                    <h4><?php echo ($search !== '' || $statusFilter !== '' || $jobFilter !== '') ? 'No matching applicants found' : 'No applications yet'; ?></h4>
                    <p class="mb-3"><?php echo ($search !== '' || $statusFilter !== '' || $jobFilter !== '') ? 'Adjust your filter selections and try again.' : 'Candidates have not applied to any jobs yet.'; ?></p>
                    <?php if ($search !== '' || $statusFilter !== '' || $jobFilter !== ''): ?>
                        <a href="applicants.php" class="btn btn-outline-primary">Clear Filters</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Candidate</th>
                                <th>Job</th>
                                <th>Status</th>
                                <th>Applied</th>
                                <th>Resume</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $application): ?>
                                <?php
                                    $statusLabel = trim((string)($application['status'] ?? ''));
                                    $normalizedStatus = strtolower($statusLabel);
                                    $badgeClass = 'default-state';
                                    if (str_contains($normalizedStatus, 'new') || str_contains($normalizedStatus, 'applied')) {
                                        $badgeClass = 'pending';
                                    } elseif (str_contains($normalizedStatus, 'shortlist')) {
                                        $badgeClass = 'shortlisted';
                                    } elseif (str_contains($normalizedStatus, 'select') || str_contains($normalizedStatus, 'hire') || str_contains($normalizedStatus, 'offer')) {
                                        $badgeClass = 'selected';
                                    } elseif (str_contains($normalizedStatus, 'reject')) {
                                        $badgeClass = 'rejected';
                                    }
                                ?>
                                <tr>
                                    <td class="applicant-cell">
                                        <div class="applicant-name"><?php echo htmlspecialchars((string)($application['candidate_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="applicant-meta">
                                            <span><i class="bi bi-envelope"></i> <?php echo htmlspecialchars((string)($application['candidate_email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="job-brief"><?php echo htmlspecialchars((string)($application['job_title'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="applicant-meta">
                                            <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars((string)($application['job_location'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-status <?php echo htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel !== '' ? $statusLabel : 'Unknown', ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars((string)($application['applied_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php if (!empty($application['resume'])): ?>
                                            <a href="../<?php echo htmlspecialchars((string)$application['resume'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">View Resume</a>
                                        <?php else: ?>
                                            <span class="text-muted">Not available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="table-actions">
                                            <a href="candidate-details.php?id=<?php echo (int)($application['user_id'] ?? 0); ?>&application_id=<?php echo (int)($application['id'] ?? 0); ?>" class="btn btn-sm btn-primary">View</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Applications pagination">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item"><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a></li>
                            <?php else: ?>
                                <li class="page-item disabled"><span class="page-link">Previous</span></li>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?php if ($p === $page) echo 'active'; ?>">
                                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $p])); ?>"><?php echo (int)$p; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                                <li class="page-item"><a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a></li>
                            <?php else: ?>
                                <li class="page-item disabled"><span class="page-link">Next</span></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
