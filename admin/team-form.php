<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin-auth.php';
require_admin();

if (empty($_SESSION['team_form_token'])) {
    $_SESSION['team_form_token'] = bin2hex(random_bytes(24));
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$id = ($id === false || $id === null) ? 0 : (int)$id;
$manageCeo = ((string)($_GET['ceo'] ?? '') === '1');
$isSuperAdmin = (($_SESSION['user_role'] ?? '') === 'super_admin');

if ($manageCeo && !$isSuperAdmin) {
    http_response_code(403);
    exit('Only Super Admin may manage the CEO profile.');
}

$member = [
    'name' => '',
    'designation' => 'Chief Executive Officer',
    'photo' => '',
    'bio' => '',
    'is_ceo' => $manageCeo ? 1 : 0,
    'is_active' => 1,
    'display_order' => 0,
];

$conn = getDbConnection();
if ($manageCeo && $id === 0) {
    $existingCeo = $conn->prepare('SELECT id, name, designation, photo, bio, is_ceo, is_active, display_order FROM team_members WHERE is_ceo = 1 ORDER BY id ASC LIMIT 1');
    if ($existingCeo) {
        $existingCeo->execute();
        $existingCeoRow = $existingCeo->get_result()->fetch_assoc();
        $existingCeo->close();
        if ($existingCeoRow) {
            $id = (int)$existingCeoRow['id'];
            $member = $existingCeoRow;
        }
    }
}

if ($id > 0) {
    $ceoWhere = $manageCeo ? 'is_ceo = 1' : 'is_ceo = 0';
    $stmt = $conn->prepare("SELECT id, name, designation, photo, bio, is_ceo, is_active, display_order FROM team_members WHERE id = ? AND $ceoWhere LIMIT 1");
    if (!$stmt) {
        $conn->close();
        http_response_code(500);
        exit('Unable to load team member.');
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$found) {
        $conn->close();
        http_response_code(404);
        exit('Team member not found.');
    }
    $member = $found;
}
$conn->close();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = (string)($_POST['team_form_token'] ?? '');
    if (!isset($_SESSION['team_form_token']) || !hash_equals($_SESSION['team_form_token'], $submittedToken)) {
        $errors[] = 'Invalid form submission.';
    }

    $member['name'] = trim((string)($_POST['name'] ?? ''));
    $member['designation'] = trim((string)($_POST['designation'] ?? ''));
    $member['bio'] = trim((string)($_POST['bio'] ?? ''));
    $member['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    $orderText = trim((string)($_POST['display_order'] ?? '0'));
    $displayOrder = filter_var($orderText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($displayOrder === false) {
        $errors[] = 'Display order must be a whole number greater than or equal to zero.';
        $displayOrder = 0;
    }
    $member['display_order'] = (int)$displayOrder;

    if ($member['name'] === '') {
        $errors[] = 'Name is required.';
    } elseif (mb_strlen($member['name']) > 150) {
        $errors[] = 'Enter a name no longer than 150 characters.';
    }

    if ($member['designation'] === '') {
        $errors[] = 'Designation is required.';
    } elseif (mb_strlen($member['designation']) > 180) {
        $errors[] = 'Enter a designation no longer than 180 characters.';
    }

    if (mb_strlen($member['bio']) > 2000) {
        $errors[] = 'Bio must be no longer than 2000 characters.';
    }

    $removePhoto = isset($_POST['remove_photo']) && $_POST['remove_photo'] === '1';
    $newPhoto = '';
    $file = $_FILES['photo'] ?? null;

    if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'Photo upload failed.';
        } elseif (!isset($file['tmp_name'], $file['name'], $file['size']) || !is_uploaded_file((string)$file['tmp_name'])) {
            $errors[] = 'Invalid uploaded photo.';
        } elseif ((int)$file['size'] <= 0 || (int)$file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Photo must be no larger than 3 MB.';
        } else {
            $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $allowedMimeMap = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file((string)$file['tmp_name']) ?: '';
            $imageInfo = @getimagesize((string)$file['tmp_name']);

            if (!isset($allowedMimeMap[$extension]) || $mime !== $allowedMimeMap[$extension] || $imageInfo === false) {
                $errors[] = 'Use a valid JPG, PNG or WebP image.';
            } elseif ((int)($imageInfo[0] ?? 0) < 1 || (int)($imageInfo[1] ?? 0) < 1) {
                $errors[] = 'The uploaded image dimensions are invalid.';
            } else {
                $dir = __DIR__ . '/../uploads/team';
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                    $errors[] = 'Unable to prepare the upload directory.';
                } else {
                    $newPhoto = 'team_' . bin2hex(random_bytes(12)) . '.' . $extension;
                    $destination = $dir . '/' . $newPhoto;
                    if (!move_uploaded_file((string)$file['tmp_name'], $destination)) {
                        $newPhoto = '';
                        $errors[] = 'Unable to save the uploaded photo.';
                    }
                }
            }
        }
    }

    if (!$errors) {
        $oldPhoto = (string)($member['photo'] ?? '');
        $photo = $newPhoto !== '' ? $newPhoto : ($removePhoto ? '' : $oldPhoto);

        $conn = getDbConnection();
        if ($manageCeo) {
            $clearOtherCeo = $conn->prepare('UPDATE team_members SET is_ceo = 0 WHERE is_ceo = 1 AND id <> ?');
            if ($clearOtherCeo) {
                $clearOtherCeo->bind_param('i', $id);
                $clearOtherCeo->execute();
                $clearOtherCeo->close();
            }

            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE team_members SET name = ?, designation = ?, photo = NULLIF(?, \'\'), bio = NULLIF(?, \'\'), is_ceo = 1, is_active = ?, display_order = ? WHERE id = ? LIMIT 1');
                if ($stmt) {
                    $stmt->bind_param('ssssiii', $member['name'], $member['designation'], $photo, $member['bio'], $member['is_active'], $member['display_order'], $id);
                }
            } else {
                $stmt = $conn->prepare('INSERT INTO team_members (name, designation, photo, bio, is_ceo, is_active, display_order) VALUES (?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), 1, ?, ?)');
                if ($stmt) {
                    $stmt->bind_param('ssssii', $member['name'], $member['designation'], $photo, $member['bio'], $member['is_active'], $member['display_order']);
                }
            }
        } elseif ($id > 0) {
            $stmt = $conn->prepare('UPDATE team_members SET name = ?, designation = ?, photo = NULLIF(?, \'\'), bio = NULLIF(?, \'\'), is_active = ?, display_order = ? WHERE id = ? AND is_ceo = 0 LIMIT 1');
            if ($stmt) {
                $stmt->bind_param('ssssiii', $member['name'], $member['designation'], $photo, $member['bio'], $member['is_active'], $member['display_order'], $id);
            }
        } else {
            $stmt = $conn->prepare('INSERT INTO team_members (name, designation, photo, bio, is_ceo, is_active, display_order) VALUES (?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), 0, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssssii', $member['name'], $member['designation'], $photo, $member['bio'], $member['is_active'], $member['display_order']);
            }
        }

        $saved = false;
        if ($stmt) {
            $saved = $stmt->execute();
            $stmt->close();
        }
        $conn->close();

        if ($saved) {
            if ($oldPhoto !== '' && $oldPhoto !== $photo) {
                $oldName = basename($oldPhoto);
                if ($oldName === $oldPhoto) {
                    $path = __DIR__ . '/../uploads/team/' . $oldName;
                    if (is_file($path)) @unlink($path);
                }
            }
            unset($_SESSION['team_form_token']);
            $_SESSION['team_message'] = $id > 0 ? 'Team member updated.' : 'Team member added.';
            $_SESSION['team_message_type'] = 'success';
            header('Location: team.php');
            exit;
        }

        if ($newPhoto !== '') {
            $path = __DIR__ . '/../uploads/team/' . $newPhoto;
            if (is_file($path)) @unlink($path);
        }
        $errors[] = 'Unable to save this team member.';
    } elseif ($newPhoto !== '') {
        $path = __DIR__ . '/../uploads/team/' . $newPhoto;
        if (is_file($path)) @unlink($path);
    }
}

$pageTitle = ($id > 0 ? 'Edit' : 'Add') . ' Team Member - Admin';
require_once __DIR__ . '/../includes/header.php';

function team_form_e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<style>
.team-form-admin{display:flex;gap:24px;min-height:100vh;padding:24px;background:#f4f7fb}.team-form-admin .sidebar{width:248px;flex:0 0 248px;align-self:flex-start;position:sticky;top:24px;min-height:calc(100vh - 48px);padding:18px 14px;border-radius:20px;background:linear-gradient(155deg,#102c54,#16497f 56%,#0c8879 130%)}.team-form-admin .sidebar-branding{display:flex;align-items:center;gap:10px;padding-bottom:12px;border-bottom:1px solid #ffffff2e}.team-form-admin .brand-mark-sm{width:42px;height:42px;padding:4px;border-radius:12px;background:#fff}.team-form-admin .brand-mark-sm img{width:34px;height:34px;object-fit:contain}.team-form-admin .brand-title{color:#fff;font-size:.82rem;font-weight:800}.team-form-admin .text-soft{color:#e8f4ffb8}.team-form-admin .sidebar-navigation{padding-top:10px}.team-form-admin .sidebar-nav{display:grid;gap:4px}.team-form-admin .nav-link-admin{display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:11px;color:#ebf6ffd1;text-decoration:none;font-size:.92rem;font-weight:650}.team-form-admin .nav-link-admin i{width:20px;text-align:center}.team-form-admin .nav-link-admin:hover,.team-form-admin .nav-link-admin.active{color:#fff;background:#ffffff2e}.team-form-admin .sidebar-footer{margin-top:18px;padding-top:14px;border-top:1px solid #ffffff2e}.team-form-admin .main-panel{flex:1;min-width:0}.team-form-admin .page-hero{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:24px 28px;margin-bottom:18px;border-radius:18px;color:#fff;background:linear-gradient(118deg,#102c54,#16497f 56%,#0c8879 130%)}.team-form-admin .page-hero h2{margin:0;color:#fff}.team-form-admin .page-hero p{margin:6px 0 0;color:#ffffffc7}.team-form-admin .form-card{padding:24px;border:1px solid #e4ebf4;border-radius:16px;background:#fff;box-shadow:0 9px 26px #1f36580d}.team-form-admin .form-label{font-weight:700}.team-form-admin .form-control{min-height:46px;border-radius:10px}.team-form-admin textarea.form-control{min-height:140px}.team-form-admin .photo-preview{width:104px;height:104px;object-fit:cover;border-radius:50%;border:3px solid #e7eef7}html[data-theme="dark"] .team-form-admin{background:#0f172a}html[data-theme="dark"] .team-form-admin .form-card{background:#172235;border-color:#2c3a50}html[data-theme="dark"] .team-form-admin .form-control{background:#1d2939;color:#e7edf8;border-color:#35445b}@media(max-width:767.98px){.team-form-admin{display:block;padding:12px}.team-form-admin .sidebar{display:none}.team-form-admin .page-hero{align-items:flex-start;flex-direction:column;padding:18px}.team-form-admin .page-hero .btn{width:100%}.team-form-admin .form-card{padding:16px}}
</style>
<main class="container-fluid admin-root team-form-admin"><aside class="sidebar"><div class="sidebar-branding"><a class="brand-mark-sm" href="dashboard.php"><img src="../assets/images/logo.webp" alt="Career Grow Infotech"></a><div><div class="brand-title">Career Grow Infotech</div><div class="text-soft small">Admin Portal</div></div></div><div class="sidebar-navigation"><nav class="sidebar-nav" aria-label="Sidebar navigation"><a href="dashboard.php" class="nav-link-admin"><i class="bi bi-speedometer2"></i>Dashboard</a><a href="jobs.php" class="nav-link-admin"><i class="bi bi-briefcase"></i>Jobs</a><a href="applicants.php" class="nav-link-admin"><i class="bi bi-people"></i>Applicants</a><a href="candidate-details.php" class="nav-link-admin"><i class="bi bi-person-badge"></i>Candidates</a><a href="contact-messages.php" class="nav-link-admin"><i class="bi bi-envelope-paper"></i>Contact Messages</a><a href="testimonials.php" class="nav-link-admin"><i class="bi bi-chat-square-quote"></i>Testimonials</a><a href="team.php" class="nav-link-admin active"><i class="bi bi-person-lines-fill"></i>Our Team</a><?php if (($_SESSION['user_role'] ?? '')==='super_admin'): ?><a href="admin-management.php" class="nav-link-admin"><i class="bi bi-person-gear"></i>Admin Management</a><?php endif; ?><a href="settings.php" class="nav-link-admin"><i class="bi bi-gear"></i>Settings</a></nav><div class="sidebar-footer"><a href="../index.php" class="nav-link-admin"><i class="bi bi-house"></i>Back to Homepage</a><a href="../logout.php" class="nav-link-admin"><i class="bi bi-box-arrow-right"></i>Logout</a></div></div></aside>
<section class="main-panel"><?php $pageH1=$manageCeo?($id>0?'Edit CEO Profile':'Add CEO Profile'):($id>0?'Edit Team Member':'Add Team Member');$pageSubtitle='Team profile information';require __DIR__.'/../includes/admin-header.php'; ?><div class="page-hero"><div><h2><?php echo $manageCeo?($id>0?'Edit CEO Profile':'Add CEO Profile'):($id>0?'Edit Team Member':'Add Team Member'); ?></h2><p>Update profile details and photo shown on the About page.</p></div><a href="team.php" class="btn btn-outline-light">Back to Team</a></div>
<?php if($errors): ?><div class="alert alert-danger"><?php foreach($errors as $error): ?><div><?php echo team_form_e($error); ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-card"><input type="hidden" name="team_form_token" value="<?php echo team_form_e($_SESSION['team_form_token']); ?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label" for="memberName">Name *</label><input class="form-control" id="memberName" name="name" maxlength="150" required value="<?php echo team_form_e((string)$member['name']); ?>"></div><div class="col-md-6"><label class="form-label" for="designation">Designation *</label><input class="form-control" id="designation" name="designation" maxlength="180" required value="<?php echo team_form_e((string)$member['designation']); ?>" placeholder="HR | Pune"></div>
<div class="col-12"><label class="form-label" for="bio">Short message or bio</label><textarea class="form-control" id="bio" name="bio" maxlength="2000" placeholder="Optional. Use this for the CEO vision message or a short introduction."><?php echo team_form_e((string)($member['bio']??'')); ?></textarea></div>
<div class="col-md-8"><label class="form-label" for="photo">Profile photo</label><input class="form-control" id="photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><div class="form-text">JPG, PNG or WebP. Maximum 3 MB.</div></div><div class="col-md-4"><label class="form-label" for="order">Display order</label><input class="form-control" id="order" type="number" min="0" name="display_order" value="<?php echo (int)$member['display_order']; ?>"></div>
<?php if (!empty($member['photo']) && is_file(__DIR__.'/../uploads/team/'.basename((string)$member['photo']))): ?><div class="col-12 d-flex align-items-center gap-3"><img class="photo-preview" src="../uploads/team/<?php echo team_form_e(basename((string)$member['photo'])); ?>" alt="Current profile photo"><label class="form-check"><input class="form-check-input" type="checkbox" name="remove_photo" value="1"><span class="form-check-label">Remove current photo</span></label></div><?php endif; ?>
<div class="col-12 d-flex flex-wrap gap-4"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" <?php echo (int)$member['is_active']?'checked':''; ?>><span class="form-check-label">Visible on About page</span></label></div>
<div class="col-12 d-flex justify-content-end gap-2 mt-4"><a class="btn btn-outline-secondary" href="team.php">Cancel</a><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?php echo $manageCeo ? 'Save CEO Profile' : 'Save Team Member'; ?></button></div></div></form></section></main><?php require_once __DIR__.'/../includes/footer.php'; ?>
