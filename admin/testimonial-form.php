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
    $stmt = $conn->prepare('SELECT id, candidate_name, candidate_photo, designation, company_name, rating, feedback, display_order, status FROM testimonials WHERE id = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $testimonial = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
    $conn->close();

    if (!$testimonial) {
        http_response_code(404);
        $pageTitle = 'Testimonial Not Found - Admin';
        require_once __DIR__ . '/../includes/header.php';
        ?>
        <main class="container py-5"><div class="card p-4"><h3>Testimonial Not Found</h3><p class="text-muted">The requested testimonial could not be located.</p><a class="btn btn-primary" href="testimonials.php">Back to Testimonials</a></div></main>
        <?php require_once __DIR__ . '/../includes/footer.php'; exit;
    }
}

$fields = [
    'candidate_name' => (string)($testimonial['candidate_name'] ?? ''),
    'designation' => (string)($testimonial['designation'] ?? ''),
    'company_name' => (string)($testimonial['company_name'] ?? ''),
    'rating' => (string)($testimonial['rating'] ?? '5'),
    'feedback' => (string)($testimonial['feedback'] ?? ''),
    'display_order' => (string)($testimonial['display_order'] ?? '0'),
    'status' => (string)($testimonial['status'] ?? 'draft'),
];
$currentPhoto = (string)($testimonial['candidate_photo'] ?? '');
$errors = [];

if (empty($_SESSION['testimonial_form_token'])) {
    $_SESSION['testimonial_form_token'] = bin2hex(random_bytes(16));
}

function safePhotoDelete(string $photo): void {
    $filename = basename($photo);
    if ($filename === '' || $filename !== $photo) {
        return;
    }

    $dir = realpath(__DIR__ . '/../uploads/testimonials');
    if ($dir === false) {
        return;
    }

    $conn = getDbConnection();
    $stmt = $conn->prepare('SELECT COUNT(*) AS cnt FROM testimonials WHERE candidate_photo = ?');
    if ($stmt) {
        $stmt->bind_param('s', $filename);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ((int)($row['cnt'] ?? 0) > 0) {
            $conn->close();
            return;
        }
    }
    $conn->close();

    $path = $dir . DIRECTORY_SEPARATOR . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['testimonial_form_token'] ?? '');
    if (!hash_equals($_SESSION['testimonial_form_token'] ?? '', $token)) {
        $errors[] = 'Invalid form submission.';
    }

    foreach (array_keys($fields) as $key) {
        $fields[$key] = trim((string)($_POST[$key] ?? $fields[$key]));
    }

    if ($fields['candidate_name'] === '') $errors[] = 'Candidate name is required.';
    if (mb_strlen($fields['candidate_name']) > 150) $errors[] = 'Candidate name must be 150 characters or fewer.';
    if (mb_strlen($fields['designation']) > 150) $errors[] = 'Designation must be 150 characters or fewer.';
    if (mb_strlen($fields['company_name']) > 150) $errors[] = 'Company name must be 150 characters or fewer.';
    if ($fields['feedback'] === '') $errors[] = 'Feedback is required.';

    $rating = filter_var($fields['rating'], FILTER_VALIDATE_INT);
    if ($rating === false || $rating < 1 || $rating > 5) $errors[] = 'Rating must be between 1 and 5.';

    $displayOrder = filter_var($fields['display_order'], FILTER_VALIDATE_INT);
    if ($displayOrder === false || $displayOrder < 0) $errors[] = 'Display order must be a non-negative whole number.';

    if (!in_array($fields['status'], ['draft', 'published', 'unpublished'], true)) {
        $errors[] = 'Invalid testimonial status.';
    }

    $removePhoto = isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1';
    $newPhoto = '';

    if (isset($_FILES['candidate_photo']) && ($_FILES['candidate_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['candidate_photo'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'The photo upload failed.';
        } elseif (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $errors[] = 'Photo must be no larger than 2 MB.';
        } else {
            $originalName = (string)($file['name'] ?? '');
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: '';
            $allowedMimeMap = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'
            ];
            if (!in_array($extension, $allowedExtensions, true)) {
                $errors[] = 'Photo must be a JPG, JPEG, PNG or WebP file.';
            } elseif (!isset($allowedMimeMap[$extension]) || $mime !== $allowedMimeMap[$extension]) {
                $errors[] = 'The uploaded file MIME type does not match an allowed image type.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $errors[] = 'Invalid uploaded file.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/testimonials';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    $errors[] = 'Unable to prepare the photo upload directory.';
                } else {
                    $newPhoto = 'testimonial_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
                    $destination = $uploadDir . DIRECTORY_SEPARATOR . $newPhoto;
                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        $newPhoto = '';
                        $errors[] = 'Unable to save the uploaded photo.';
                    }
                }
            }
        }
    }

    if (!$errors) {
        $photoToSave = $currentPhoto;
        if ($removePhoto) {
            $photoToSave = '';
        }
        if ($newPhoto !== '') {
            $photoToSave = $newPhoto;
        }

        $conn = getDbConnection();
        if ($id > 0) {
            $stmt = $conn->prepare('UPDATE testimonials SET candidate_name = ?, candidate_photo = NULLIF(?, \'\'), designation = NULLIF(?, \'\'), company_name = NULLIF(?, \'\'), rating = ?, feedback = ?, display_order = ?, status = ? WHERE id = ? LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('ssssisisi', $fields['candidate_name'], $photoToSave, $fields['designation'], $fields['company_name'], $rating, $fields['feedback'], $displayOrder, $fields['status'], $id);
                if ($stmt->execute()) {
                    if (($removePhoto || $newPhoto !== '') && $currentPhoto !== '' && $currentPhoto !== $photoToSave) {
                        safePhotoDelete($currentPhoto);
                    }
                    unset($_SESSION['testimonial_form_token']);
                    $stmt->close();
                    $conn->close();
                    $_SESSION['testimonial_action_message'] = 'Testimonial updated successfully.';
                    header('Location: testimonials.php');
                    exit;
                }
                $errors[] = 'Unable to update testimonial.';
                $stmt->close();
            }
        } else {
            $stmt = $conn->prepare('INSERT INTO testimonials (candidate_name, candidate_photo, designation, company_name, rating, feedback, display_order, status) VALUES (?, NULLIF(?, \'\'), NULLIF(?, \'\'), NULLIF(?, \'\'), ?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssssisis', $fields['candidate_name'], $photoToSave, $fields['designation'], $fields['company_name'], $rating, $fields['feedback'], $displayOrder, $fields['status']);
                if ($stmt->execute()) {
                    unset($_SESSION['testimonial_form_token']);
                    $stmt->close();
                    $conn->close();
                    $_SESSION['testimonial_action_message'] = 'Testimonial added successfully.';
                    header('Location: testimonials.php');
                    exit;
                }
                $errors[] = 'Unable to add testimonial.';
                $stmt->close();
            }
        }
        $conn->close();

        if ($newPhoto !== '') {
            safePhotoDelete($newPhoto);
        }
    }
}

$pageTitle = ($id > 0 ? 'Edit' : 'Add') . ' Testimonial - Admin';
require_once __DIR__ . '/../includes/header.php';

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>

<style>
.testimonial-form-admin { display:flex; gap:24px; min-height:100vh; padding:24px; background:#f4f7fb; }
.testimonial-form-admin .sidebar { width:248px; flex:0 0 248px; align-self:flex-start; position:sticky; top:24px; min-height:calc(100vh - 48px); padding:18px 14px; border-radius:20px; background:linear-gradient(155deg,#102c54 0%,#16497f 56%,#0c8879 130%); }
.testimonial-form-admin .sidebar-branding { display:flex; align-items:center; gap:10px; padding-bottom:12px; border-bottom:1px solid rgba(255,255,255,.18); }
.testimonial-form-admin .brand-mark-sm { width:42px; height:42px; padding:4px; border-radius:12px; background:#fff; }
.testimonial-form-admin .brand-mark-sm img { width:34px; height:34px; object-fit:contain; }
.testimonial-form-admin .brand-title { color:#fff; font-size:.82rem; font-weight:800; }.testimonial-form-admin .text-soft { color:rgba(232,244,255,.72); }
.testimonial-form-admin .sidebar-navigation { padding-top:10px; }.testimonial-form-admin .sidebar-nav { display:grid; gap:4px; }
.testimonial-form-admin .nav-link-admin { display:flex; align-items:center; gap:12px; padding:11px 12px; border-radius:11px; color:rgba(235,246,255,.8); text-decoration:none; font-size:.92rem; font-weight:650; }
.testimonial-form-admin .nav-link-admin i { width:20px; text-align:center; }.testimonial-form-admin .nav-link-admin:hover,.testimonial-form-admin .nav-link-admin.active { color:#fff; background:rgba(255,255,255,.18); }
.testimonial-form-admin .sidebar-footer { margin-top:18px; padding-top:14px; border-top:1px solid rgba(255,255,255,.18); }.testimonial-form-admin .main-panel { flex:1; min-width:0; }
.testimonial-form-admin .form-hero { display:flex; justify-content:space-between; align-items:center; padding:24px 28px; margin-bottom:18px; border-radius:18px; background:linear-gradient(118deg,#102c54 0%,#16497f 56%,#0c8879 130%); color:#fff; }
.testimonial-form-admin .form-hero h2 { margin:0; color:#fff; }.testimonial-form-admin .form-hero p { margin:6px 0 0; color:rgba(255,255,255,.78); }
.testimonial-form-admin .form-card { padding:24px; border:1px solid #e4ebf4; border-radius:16px; background:#fff; box-shadow:0 9px 26px rgba(31,54,88,.05); }
.testimonial-form-admin .form-label { font-weight:700; }.testimonial-form-admin .form-control,.testimonial-form-admin .form-select { min-height:46px; border-radius:10px; }
.testimonial-form-admin textarea.form-control { min-height:150px; }.testimonial-form-admin .photo-preview { width:96px; height:96px; border-radius:50%; object-fit:cover; border:3px solid #e7eef7; }
.testimonial-form-admin .photo-fallback { display:inline-flex; align-items:center; justify-content:center; background:#eaf2ff; color:#2563eb; font-size:2rem; font-weight:800; }
html[data-theme="dark"] .testimonial-form-admin { background:#0f172a; }html[data-theme="dark"] .testimonial-form-admin .form-card { background:#172235; border-color:#2c3a50; }html[data-theme="dark"] .testimonial-form-admin .form-control,html[data-theme="dark"] .testimonial-form-admin .form-select { background:#1d2939; color:#e7edf8; border-color:#35445b; }
@media (max-width:767.98px) { .testimonial-form-admin { display:block; padding:12px; }.testimonial-form-admin .sidebar { display:none; }.testimonial-form-admin .form-hero { align-items:flex-start; flex-direction:column; gap:12px; padding:18px; }.testimonial-form-admin .form-hero .btn { width:100%; }.testimonial-form-admin .form-card { padding:16px; }.testimonial-form-admin .form-actions { display:grid; gap:10px; }.testimonial-form-admin .form-actions .btn { width:100%; } }
</style>

<main class="container-fluid admin-root testimonial-form-admin">
    <aside class="sidebar">
        <div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech logo"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div>
        <div class="sidebar-navigation">
            <nav class="sidebar-nav" aria-label="Sidebar navigation">
                <a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i> Dashboard</a><a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i> Jobs</a><a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i> Applicants</a><a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i> Candidates</a><a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i> Contact Messages</a><a href="testimonials.php" class="nav-link-admin active"><i class="bi bi-chat-square-quote"></i> Testimonials</a><a href="team.php" class="nav-link-admin"><i class="bi bi-person-lines-fill"></i> Our Team</a><?php if (($_SESSION['user_role'] ?? '') === 'super_admin'): ?><a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i> Admin Management</a><?php endif; ?><a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i> Settings</a>
            </nav>
            <div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i> Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i> Logout</a></div>
        </div>
    </aside>

    <section class="main-panel">
        <?php $pageH1 = $id > 0 ? 'Edit Testimonial' : 'Add Testimonial'; $pageSubtitle = 'Candidate testimonial details'; require_once __DIR__ . '/../includes/admin-header.php'; ?>
        <div class="form-hero"><div><h2><?php echo $id > 0 ? 'Edit Testimonial' : 'Add Testimonial'; ?></h2><p><?php echo $id > 0 ? 'Update the candidate testimonial.' : 'Create a new candidate testimonial.'; ?></p></div><a href="testimonials.php" class="btn btn-outline-light">Back to Testimonials</a></div>
        <?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $error): ?><div><?php echo e($error); ?></div><?php endforeach; ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form-card">
            <input type="hidden" name="testimonial_form_token" value="<?php echo e($_SESSION['testimonial_form_token']); ?>">
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Candidate Name <span class="text-danger">*</span></label><input type="text" name="candidate_name" maxlength="150" class="form-control" required value="<?php echo e($fields['candidate_name']); ?>"></div>
                <div class="col-md-6"><label class="form-label">Designation</label><input type="text" name="designation" maxlength="150" class="form-control" value="<?php echo e($fields['designation']); ?>"></div>
                <div class="col-md-6"><label class="form-label">Company</label><input type="text" name="company_name" maxlength="150" class="form-control" value="<?php echo e($fields['company_name']); ?>"></div>
                <div class="col-md-3"><label class="form-label">Rating <span class="text-danger">*</span></label><select name="rating" class="form-select"><?php for ($i=1;$i<=5;$i++): ?><option value="<?php echo $i; ?>" <?php echo (int)$fields['rating'] === $i ? 'selected' : ''; ?>><?php echo $i; ?> / 5</option><?php endfor; ?></select></div>
                <div class="col-md-3"><label class="form-label">Display Order</label><input type="number" name="display_order" min="0" class="form-control" value="<?php echo e($fields['display_order']); ?>"></div>
                <div class="col-md-12"><label class="form-label">Feedback <span class="text-danger">*</span></label><textarea name="feedback" class="form-control" required><?php echo e($fields['feedback']); ?></textarea></div>
                <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="draft" <?php echo $fields['status']==='draft'?'selected':''; ?>>Draft</option><option value="published" <?php echo $fields['status']==='published'?'selected':''; ?>>Published</option><option value="unpublished" <?php echo $fields['status']==='unpublished'?'selected':''; ?>>Unpublished</option></select></div>
                <div class="col-md-8"><label class="form-label">Candidate Photo</label><input type="file" name="candidate_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">JPG, JPEG, PNG or WebP. Maximum 2 MB.</div></div>
                <?php if ($currentPhoto !== ''): ?><div class="col-md-12"><div class="d-flex align-items-center gap-3"><img class="photo-preview" src="<?php echo e('../uploads/testimonials/' . basename($currentPhoto)); ?>" alt="Current testimonial photo"><div class="form-check"><input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="removePhoto"><label class="form-check-label" for="removePhoto">Remove existing photo</label></div></div></div><?php endif; ?>
                <div class="col-md-12 form-actions d-flex justify-content-end gap-2 mt-4"><a href="testimonials.php" class="btn btn-outline-secondary">Cancel</a><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> <?php echo $id > 0 ? 'Update Testimonial' : 'Add Testimonial'; ?></button></div>
            </div>
        </form>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
