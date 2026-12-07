<?php require_once __DIR__ . '/includes/header.php'; ?>
<?php
require_once __DIR__ . '/includes/db.php';
$teamConnection = getDbConnection();
$ceoResult = $teamConnection->query('SELECT name, designation, photo, bio FROM team_members WHERE is_active = 1 AND is_ceo = 1 ORDER BY display_order ASC, id ASC LIMIT 1');
$ceoMember = $ceoResult ? $ceoResult->fetch_assoc() : null;
$teamStmt = $teamConnection->prepare('SELECT name, designation, photo, bio FROM team_members WHERE is_active = 1 AND is_ceo = 0 ORDER BY display_order ASC, id ASC');
$teamMembers = [];
if ($teamStmt) {
    $teamStmt->execute();
    $teamRows = $teamStmt->get_result();
    $teamMembers = $teamRows ? $teamRows->fetch_all(MYSQLI_ASSOC) : [];
    $teamStmt->close();
}
$teamConnection->close();
require_once __DIR__ . '/includes/navbar.php';
?>

<style>
    .about-hero {
        background:
            radial-gradient(circle at 82% 38%, rgba(255, 255, 255, 0.38), transparent 25%),
            radial-gradient(circle at 100% 0%, rgba(13, 110, 253, 0.32), transparent 36%),
            linear-gradient(118deg, #f9fbff 0%, #edf4ff 32%, #c9e0ff 67%, #82b8ff 100%);
        border: 1px solid rgba(13, 110, 253, 0.16);
        border-radius: 1.5rem;
        overflow: hidden;
        box-shadow: 0 18px 42px rgba(13, 110, 253, 0.08);
    }

    .about-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.55rem 0.9rem;
        border-radius: 999px;
        background: rgba(13, 110, 253, 0.08);
        color: var(--cg-primary);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
    }

    .about-hero-card {
        background: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(13, 110, 253, 0.08);
        border-radius: 1.1rem;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
    }

    .about-value {
        border-radius: 1rem;
        border: 1px solid var(--cg-border);
        background: var(--cg-white);
        box-shadow: var(--cg-shadow-soft);
        height: 100%;
    }

    .about-team-card {
        position: relative;
        height: 100%;
        padding: 1.75rem 1.25rem;
        text-align: center;
        background: var(--cg-white);
        border: 1px solid var(--cg-border);
        border-radius: 1rem;
        box-shadow: var(--cg-shadow-soft);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    }

    .about-team-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 50%;
        width: 3.5rem;
        height: 3px;
        border-radius: 0 0 999px 999px;
        background: var(--team-accent, #0d6efd);
        transform: translateX(-50%);
        opacity: 0.72;
        transition: width 0.22s ease, opacity 0.22s ease;
    }

    .about-team-card:hover {
        transform: translateY(-5px);
        background: color-mix(in srgb, var(--team-accent, #0d6efd) 9%, #e8eef7);
        border-color: color-mix(in srgb, var(--team-accent, #0d6efd) 62%, #334155);
        box-shadow: 0 18px 36px color-mix(in srgb, var(--team-accent, #0d6efd) 22%, transparent);
    }

    .about-team-card:hover::before {
        width: 6rem;
        opacity: 1;
    }

    .about-team-panel {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        padding: 2.25rem 1rem;
        border: 1px solid rgba(13, 110, 253, 0.16);
        border-radius: 1.75rem;
        background:
            radial-gradient(circle at 100% 0%, rgba(91, 151, 255, 0.15), transparent 26rem),
            radial-gradient(circle at 0% 100%, rgba(80, 194, 208, 0.1), transparent 24rem),
            linear-gradient(145deg, #fbfdff 0%, #eff5ff 55%, #f7fbff 100%);
        box-shadow: 0 24px 60px rgba(30, 78, 140, 0.12);
    }

    .about-team-panel::before,
    .about-team-panel::after {
        content: "";
        position: absolute;
        z-index: -1;
        width: 15rem;
        height: 15rem;
        border: 1px solid rgba(13, 110, 253, 0.1);
        border-radius: 50%;
        pointer-events: none;
    }

    .about-team-panel::before { top: -8rem; right: -6rem; }
    .about-team-panel::after { bottom: -10rem; left: -7rem; width: 19rem; height: 19rem; }

    .about-team-panel > * {
        position: relative;
        z-index: 1;
    }

    @media (min-width: 768px) {
        .about-team-panel { padding: 3.5rem 2.5rem; }
    }

    .about-team-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 96px;
        height: 96px;
        margin-bottom: 1rem;
        border-radius: 50%;
        overflow: hidden;
        background: linear-gradient(145deg, #eaf3ff, #cfe2ff);
        color: var(--avatar-icon, #3978c5);
        font-size: 4.8rem;
        line-height: 1;
        vertical-align: middle;
    }

    .about-team-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    .about-team-grid .about-team-avatar {
        color: var(--team-accent, #3978c5);
        background: linear-gradient(145deg, color-mix(in srgb, var(--team-accent, #3978c5) 8%, white), color-mix(in srgb, var(--team-accent, #3978c5) 18%, white));
    }

    .about-team-heading .about-team-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 0.85rem;
        border: 1px solid rgba(13, 110, 253, 0.12);
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.72);
        box-shadow: 0 5px 16px rgba(31, 74, 126, 0.06);
        letter-spacing: 0.1em;
    }

    .about-team-heading .about-team-eyebrow::before {
        content: "";
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 50%;
        background: #0d6efd;
        box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.1);
    }

    .about-team-heading h2 {
        letter-spacing: -0.035em;
    }

    .about-team-heading > p:last-child {
        max-width: 42rem;
        margin-right: auto;
        margin-left: auto;
    }

    .about-team-card--ceo > p:last-child {
        max-width: 42rem;
        margin-right: auto;
        margin-left: auto;
        font-size: 1.05rem;
        line-height: 1.75;
    }

    .about-team-avatar--woman { --avatar-icon: #9a63bd; }
    .about-team-avatar--warm { --avatar-icon: #e58b52; }
    .about-team-avatar--teal { --avatar-icon: #239a94; }
    .about-team-avatar--navy { --avatar-icon: #344b79; }
    .about-team-avatar--rose { --avatar-icon: #cf6d81; }
    .about-team-avatar--gold { --avatar-icon: #c18a1e; }

    .about-team-card--ceo {
    width: min(100%, 800px);
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    margin: 0 auto;
    padding: 2.5rem 2rem;
    background: linear-gradient(145deg, rgba(255,255,255,0.98), rgba(236,245,255,0.96));
    border-color: #cfe2ff;
    box-shadow: 0 18px 44px rgba(35, 91, 164, 0.12);
}

    .about-team-card--ceo::before {
        width: 8rem;
        height: 4px;
        opacity: 1;
        background: linear-gradient(90deg, #0d6efd, #49b7c9);
    }

    .about-team-card--ceo .about-team-avatar {
        box-shadow: 0 0 0 8px rgba(13, 110, 253, 0.07), 0 12px 25px rgba(13, 110, 253, 0.12);
    }

    .about-team-card--ceo .about-team-avatar {
        width: 112px;
        height: 112px;
        font-size: 1.75rem;
    }

    .about-team-card--ceo .about-team-avatar i {
        font-size: 4.8rem;
    }

    .about-team-grid > div:nth-child(8n + 1) .about-team-card { --team-accent: #3978c5; }
    .about-team-grid > div:nth-child(8n + 2) .about-team-card { --team-accent: #9a63bd; }
    .about-team-grid > div:nth-child(8n + 3) .about-team-card { --team-accent: #239a94; }
    .about-team-grid > div:nth-child(8n + 4) .about-team-card { --team-accent: #344b79; }
    .about-team-grid > div:nth-child(8n + 5) .about-team-card { --team-accent: #c18a1e; }
    .about-team-grid > div:nth-child(8n + 6) .about-team-card { --team-accent: #e58b52; }
    .about-team-grid > div:nth-child(8n + 7) .about-team-card { --team-accent: #cf6d81; }
    .about-team-grid > div:nth-child(8n + 8) .about-team-card { --team-accent: #7650dc; }

    html[data-theme="dark"] .about-team-card {
        background: rgba(17, 24, 39, 0.9);
        border-color: rgba(148, 163, 184, 0.18);
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
    }

    html[data-theme="dark"] .about-team-panel {
        background: linear-gradient(145deg, rgba(15, 23, 42, 0.98), rgba(17, 24, 39, 0.96));
        border-color: rgba(148, 163, 184, 0.2);
        box-shadow: 0 18px 42px rgba(0, 0, 0, 0.35);
    }

    html[data-theme="dark"] .about-team-card--ceo {
        background: linear-gradient(145deg, rgba(30, 41, 59, 0.98), rgba(17, 24, 39, 0.96));
    }

    html[data-theme="dark"] .about-team-card--ceo {
        border-color: rgba(96, 165, 250, 0.32);
        box-shadow: 0 18px 44px rgba(0, 0, 0, 0.4);
    }

    html[data-theme="dark"] .about-team-card:hover {
        background: color-mix(in srgb, var(--team-accent, #3b82f6) 18%, #111827);
        border-color: color-mix(in srgb, var(--team-accent, #3b82f6) 65%, #1e293b);
    }

    html[data-theme="dark"] .about-team-card h3,
    html[data-theme="dark"] .about-team-card h4 {
        color: #f8fafc;
    }

    html[data-theme="dark"] .about-team-heading .about-team-eyebrow {
        color: #bfdbfe;
        background: rgba(30, 41, 59, 0.86);
        border-color: rgba(96, 165, 250, 0.2);
    }

    html[data-theme="dark"] .about-team-grid .about-team-avatar {
        background: linear-gradient(145deg, rgba(37, 99, 235, 0.16), rgba(30, 64, 175, 0.26));
    }

    @media (prefers-reduced-motion: reduce) {
        .about-team-card,
        .about-team-card::before { transition: none; }
        .about-team-card:hover { transform: none; }
    }

    html[data-theme="dark"] .about-team-avatar {
        color: #bfdbfe;
        background: linear-gradient(145deg, rgba(37, 99, 235, 0.25), rgba(30, 64, 175, 0.35));
    }

    .about-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        border-radius: 50%;
    }

    .about-icon--blue { background: #dbeafe; color: #0d6efd; }
    .about-icon--orange { background: #fff0e7; color: #f06b19; }
    .about-icon--purple { background: #eee9ff; color: #7650dc; }
    .about-icon--green { background: #e2f4ee; color: #009874; }

    .about-check--blue { color: #0d6efd; }
    .about-check--orange { color: #f06b19; }

    .about-timeline {
        position: relative;
        border-left: 2px solid rgba(13, 110, 253, 0.18);
        padding-left: 1.5rem;
    }

    .about-timeline-item {
        position: relative;
        padding-bottom: 1.5rem;
    }

    .about-timeline-item:last-child {
        padding-bottom: 0;
    }

    .about-timeline-item::before {
        content: "";
        position: absolute;
        left: -1.95rem;
        top: 0.3rem;
        width: 0.9rem;
        height: 0.9rem;
        border-radius: 50%;
        background: var(--cg-primary);
        box-shadow: 0 0 0 5px rgba(13, 110, 253, 0.12);
    }

    .about-cta-banner {
        background: linear-gradient(112deg, #fbfdff 0%, #edf5ff 52%, #d9eaff 100%);
        border: 1px solid #c7ddfb;
        border-radius: 1.5rem;
        box-shadow: 0 18px 40px rgba(26, 82, 151, 0.12);
    }

    .about-cta-banner .text-white-50 {
        color: #466687 !important;
    }

    .about-cta-banner h2 {
        color: #102b50;
    }

    .about-cta-banner .btn-light {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .about-cta-banner .btn-light:hover,
    .about-cta-banner .btn-light:focus {
        background: #0a58ca;
        border-color: #0a58ca;
        color: #ffffff;
        box-shadow: 0 10px 20px rgba(10, 88, 202, 0.24);
        transform: translateY(-2px);
    }

    .about-cta-banner .btn-outline-light {
        border-color: #0d6efd;
        color: #0a58ca;
        transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .about-cta-banner .btn-outline-light:hover,
    .about-cta-banner .btn-outline-light:focus {
        background: #0a58ca;
        border-color: #0a58ca;
        color: #ffffff;
        box-shadow: 0 10px 20px rgba(10, 88, 202, 0.24);
        transform: translateY(-2px);
    }

    /* Ensure outline buttons on the About page render with #0d6efd background by default
       without altering hover/focus/active interactions. Scoped to About page selectors only. */
    .about-hero .btn-outline-primary {
        background-color: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
    }

    .about-cta-banner .btn-outline-light {
        /* set initial background to match requested color while preserving existing hover rules */
        background-color: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
    }

    /* Public/Candidate dark mode overrides for the two requested About-page sections only. */
    html[data-theme="dark"] .about-hero {
        background:
            radial-gradient(circle at 82% 38%, rgba(255, 255, 255, 0.08), transparent 25%),
            radial-gradient(circle at 100% 0%, rgba(13, 110, 253, 0.22), transparent 36%),
            linear-gradient(118deg, rgba(15, 23, 42, 0.98) 0%, rgba(17, 24, 39, 0.96) 38%, rgba(15, 23, 42, 0.92) 100%) !important;
        border-color: rgba(148, 163, 184, 0.2) !important;
        box-shadow: 0 20px 46px rgba(0, 0, 0, 0.4) !important;
    }

    html[data-theme="dark"] .about-hero h1,
    html[data-theme="dark"] .about-hero h3,
    html[data-theme="dark"] .about-hero h6,
    html[data-theme="dark"] .about-value h5,
    html[data-theme="dark"] .about-hero .fw-semibold,
    html[data-theme="dark"] .about-hero .text-dark,
    html[data-theme="dark"] .about-hero .d-flex.align-items-center.gap-2 {
        color: #f8fafc !important;
    }

    html[data-theme="dark"] .about-hero .text-muted,
    html[data-theme="dark"] .about-hero small,
    html[data-theme="dark"] .about-value .text-muted,
    html[data-theme="dark"] .about-hero .small,
    html[data-theme="dark"] .about-hero p,
    html[data-theme="dark"] .about-hero .about-hero-card p,
    html[data-theme="dark"] .about-hero .about-hero-card small,
    html[data-theme="dark"] .about-hero .d-flex.align-items-center.gap-2 {
        color: #dfe7f4 !important;
    }

    html[data-theme="dark"] .about-badge {
        background: rgba(13, 110, 253, 0.12) !important;
        color: #dfeeff !important;
        border: 1px solid rgba(120, 168, 255, 0.2) !important;
    }

    html[data-theme="dark"] .about-hero-card {
        background: rgba(17, 24, 39, 0.9) !important;
        border-color: rgba(148, 163, 184, 0.18) !important;
        box-shadow: 0 18px 40px rgba(2, 6, 23, 0.5) !important;
    }

    html[data-theme="dark"] .about-value {
        background: rgba(17, 24, 39, 0.9) !important;
        border-color: rgba(148, 163, 184, 0.18) !important;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35) !important;
    }

    html[data-theme="dark"] .about-icon--blue { background: rgba(59, 130, 246, 0.12) !important; color: #8ec5ff !important; }
    html[data-theme="dark"] .about-icon--orange { background: rgba(249, 115, 22, 0.12) !important; color: #fbbf8d !important; }
    html[data-theme="dark"] .about-icon--purple { background: rgba(168, 85, 247, 0.12) !important; color: #d9b8ff !important; }
    html[data-theme="dark"] .about-icon--green { background: rgba(16, 185, 129, 0.12) !important; color: #9fe7cc !important; }

    html[data-theme="dark"] .about-check--blue,
    html[data-theme="dark"] .about-check--orange {
        color: var(--cg-primary) !important;
    }

    html[data-theme="dark"] .about-cta-banner {
        background: linear-gradient(112deg, rgba(15, 23, 42, 0.96) 0%, rgba(17, 24, 39, 0.96) 52%, rgba(17, 24, 39, 0.92) 100%) !important;
        border-color: rgba(148, 163, 184, 0.16) !important;
        box-shadow: 0 18px 40px rgba(0, 0, 0, 0.42) !important;
    }

    html[data-theme="dark"] .about-cta-banner h2 {
        color: #f8fafc !important;
    }

    html[data-theme="dark"] .about-cta-banner .text-white-50,
    html[data-theme="dark"] .about-cta-banner p,
    html[data-theme="dark"] .about-cta-banner .text-white-50.mb-0 {
        color: #dfe7f4 !important;
    }

    html[data-theme="dark"] .about-cta-banner .btn-light {
        background-color: var(--cg-primary) !important;
        border-color: var(--cg-primary) !important;
        color: var(--cg-white) !important;
        box-shadow: 0 10px 22px rgba(13, 110, 253, 0.24) !important;
    }

    html[data-theme="dark"] .about-cta-banner .btn-outline-light {
        background-color: transparent !important;
        border-color: rgba(148, 163, 184, 0.28) !important;
        color: var(--cg-white) !important;
    }

    html[data-theme="dark"] .about-cta-banner .btn-outline-light:hover,
    html[data-theme="dark"] .about-cta-banner .btn-outline-light:focus {
        background: #0a58ca !important;
        border-color: #0a58ca !important;
        color: var(--cg-white) !important;
        box-shadow: 0 10px 20px rgba(10, 88, 202, 0.3) !important;
        transform: translateY(-2px);
    }

    @media (max-width: 767.98px) {
        html[data-theme="dark"] .about-hero .d-flex.flex-wrap,
        html[data-theme="dark"] .about-cta-banner .d-flex.flex-wrap {
            gap: 0.75rem;
        }
    }

</style>

<main>
    <section class="py-5 py-lg-6">
        <div class="container">
            <div class="about-hero p-3 p-lg-4">
                <div class="row g-4 align-items-center p-2 p-lg-4">
                    <div class="col-lg-7">
                        <div class="p-3 p-lg-4">
                            <span class="about-badge"><i class="bi bi-stars" aria-hidden="true"></i> About us</span>
                            <h1 class="display-5 fw-bold mt-3 mb-3">Helping talent and employers grow together.</h1>
                            <p class="text-muted fs-5 mb-4">Career Grow Infotech Pvt. Ltd. is a forward-focused recruitment and career support brand helping professionals discover the right opportunities and helping organizations hire with confidence.</p>
                            <div class="d-flex flex-wrap gap-3">
                                <a href="jobs.php" class="btn btn-primary">Explore jobs</a>
                                <a href="contact.php" class="btn btn-outline-primary">Talk to our team</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="about-hero-card p-4">
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div>
                                    <p class="text-uppercase text-primary fw-semibold small mb-1">Our mission</p>
                                    <h3 class="mb-0 fw-bold">Career clarity. Better hiring.</h3>
                                </div>
                                <div class="about-icon about-icon--blue" style="width: 54px; height: 54px;">
                                    <i class="bi bi-graph-up-arrow fs-4" aria-hidden="true"></i>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="d-flex align-items-center gap-3 border rounded-4 p-3">
                                        <div class="about-icon about-icon--blue" style="width: 42px; height: 42px;">
                                            <i class="bi bi-briefcase-fill" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1 fw-semibold">Opportunity matching</h6>
                                            <small class="text-muted">Aligning skills, goals and role requirements.</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex align-items-center gap-3 border rounded-4 p-3">
                                        <div class="about-icon about-icon--purple" style="width: 42px; height: 42px;">
                                            <i class="bi bi-people-fill" aria-hidden="true"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1 fw-semibold">Talent-first approach</h6>
                                            <small class="text-muted">Supporting both job seekers and employers.</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5" aria-labelledby="about-team-heading">
        <div class="container">
            <div class="about-team-panel">
            <div class="about-team-heading text-center mb-4 mb-lg-5">
                <p class="about-team-eyebrow text-uppercase text-primary fw-semibold small mb-3">Dedicated professionals</p>
                <h2 class="fw-bold mb-2" id="about-team-heading">Meet Our Team</h2>
                <p class="text-muted mb-0">A committed team helping people and businesses move forward.</p>
            </div>

            <?php if ($ceoMember): ?>
            <div class="about-team-card about-team-card--ceo mb-4 mb-lg-5">
                <div class="about-team-avatar" aria-hidden="true">
                    <?php if (!empty($ceoMember['photo'])): ?>
                        <img src="uploads/team/<?php echo htmlspecialchars(basename((string)$ceoMember['photo']), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)$ceoMember['name'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <i class="bi bi-person-circle"></i>
                    <?php endif; ?>
                </div>
                <h3 class="h4 fw-bold mb-3"><?php echo htmlspecialchars((string)$ceoMember['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="text-uppercase text-primary fw-semibold small mb-3"><?php echo htmlspecialchars((string)$ceoMember['designation'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php if (!empty($ceoMember['bio'])): ?>
                    <p class="text-muted mb-0"><?php echo nl2br(htmlspecialchars((string)$ceoMember['bio'], ENT_QUOTES, 'UTF-8')); ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="row g-3 g-lg-4 about-team-grid">
                <?php foreach ($teamMembers as $teamMember): ?>
                <div class="col-6 col-md-4 col-lg-3"><article class="about-team-card"><div class="about-team-avatar" aria-hidden="true"><?php if (!empty($teamMember['photo'])): ?><img src="uploads/team/<?php echo htmlspecialchars(basename((string)$teamMember['photo']), ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php else: ?><i class="bi bi-person-circle"></i><?php endif; ?></div><h4 class="h6 fw-bold mb-1"><?php echo htmlspecialchars((string)$teamMember['name'], ENT_QUOTES, 'UTF-8'); ?></h4><p class="text-muted small mb-0"><?php echo htmlspecialchars((string)$teamMember['designation'], ENT_QUOTES, 'UTF-8'); ?></p></article></div>
                <?php endforeach; ?>
            </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <p class="text-uppercase text-primary fw-semibold small mb-2">Who we are</p>
                    <h2 class="fw-bold mb-3">A recruitment partner built around trust, clarity and growth.</h2>
                    <p class="text-muted mb-3">We believe the right opportunity is not just about the job description; it is about fit, long-term potential, and a stronger future for both the candidate and the employer.</p>
                    <p class="text-muted mb-4">From identifying strong talent to connecting businesses with capable professionals, our process is shaped by market understanding, personalized guidance and a commitment to meaningful placement outcomes.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-2 text-dark fw-semibold">
                            <i class="bi bi-check-circle-fill about-check--blue" aria-hidden="true"></i>
                            Candidate-focused support
                        </div>
                        <div class="d-flex align-items-center gap-2 text-dark fw-semibold">
                            <i class="bi bi-check-circle-fill about-check--orange" aria-hidden="true"></i>
                            Employer-ready hiring approach
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="about-value p-4 h-100">
                                <div class="about-icon about-icon--blue mb-3" style="width: 52px; height: 52px;">
                                    <i class="bi bi-lightbulb fs-4" aria-hidden="true"></i>
                                </div>
                                <h5 class="fw-semibold mb-2">Insight-driven</h5>
                                <p class="text-muted small">We work with a practical understanding of industry needs and candidate expectations.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="about-value p-4 h-100">
                                <div class="about-icon about-icon--orange mb-3" style="width: 52px; height: 52px;">
                                    <i class="bi bi-shield-check fs-4" aria-hidden="true"></i>
                                </div>
                                <h5 class="fw-semibold mb-2">Reliable support</h5>
                                <p class="text-muted small">Transparent, consistent assistance throughout the hiring and job-search journey.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="about-value p-4 h-100">
                                <div class="about-icon about-icon--purple mb-3" style="width: 52px; height: 52px;">
                                    <i class="bi bi-people fs-4" aria-hidden="true"></i>
                                </div>
                                <h5 class="fw-semibold mb-2">People-first</h5>
                                <p class="text-muted small">We invest in human connections and long-term career growth, not just quick placements.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="about-value p-4 h-100">
                                <div class="about-icon about-icon--green mb-3" style="width: 52px; height: 52px;">
                                    <i class="bi bi-globe2 fs-4" aria-hidden="true"></i>
                                </div>
                                <h5 class="fw-semibold mb-2">Growth mindset</h5>
                                <p class="text-muted small">We continuously adapt to changing business needs, candidate goals and market trends.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 pb-6">
        <div class="container">
            <div class="about-cta-banner text-white p-4 p-lg-5">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <p class="text-uppercase fw-semibold small mb-2 text-white-50">Let's grow together</p>
                        <h2 class="fw-bold mb-2">Your next opportunity or your next great hire starts here.</h2>
                        <p class="text-white-50 mb-0">Whether you are searching for a role or hiring for your team, Career Grow Infotech helps make the next step clearer.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="d-flex flex-wrap justify-content-lg-end gap-3">
                            <a href="jobs.php" class="btn btn-light">View jobs</a>
                            <a href="contact.php" class="btn btn-outline-light">Contact us</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
