<?php
/**
 * User Profile & Account Settings - ShopEase
 * Allows cashiers and admins to update profile photo, password, and UI theme.
 * Admins also get a streamlined user status/role management panel.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireLogin();

$currentUser = Auth::user();
$userId = (int)$currentUser['id'];
$isAdmin = Auth::isAdmin();
$error = '';
$success = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security validation failed. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Update Profile (Name & Photo)
        if ($action === 'update_profile') {
            $name = trim($_POST['name'] ?? '');
            $photoPath = null;

            if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
                $uploadRes = Upload::image($_FILES['profile_photo'], 'profiles');
                if ($uploadRes['success']) {
                    $photoPath = $uploadRes['path'];
                } else {
                    $error = $uploadRes['message'];
                }
            }

            if (empty($error)) {
                if (User::updateProfile($userId, $name, $photoPath)) {
                    $currentUser = User::getById($userId);
                    $_SESSION['shopease_auth_user'] = $currentUser;
                    $success = 'Profile updated successfully.';
                } else {
                    $error = 'Failed to update profile information.';
                }
            }
        }

        // 2. Update Theme Preference
        elseif ($action === 'update_theme') {
            $theme = trim($_POST['theme'] ?? 'light');
            User::updateTheme($userId, $theme);
            $currentUser = User::getById($userId);
            $_SESSION['shopease_auth_user'] = $currentUser;
            $success = 'Theme preference saved.';
        }

        // 3. Change Password
        elseif ($action === 'change_password') {
            $currentPass = $_POST['current_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $confirmPass = $_POST['confirm_new_password'] ?? '';

            if ($newPass !== $confirmPass) {
                $error = 'New passwords do not match.';
            } else {
                $passRes = User::updatePassword($userId, $currentPass, $newPass);
                if ($passRes['success']) {
                    $success = $passRes['message'];
                } else {
                    $error = $passRes['message'];
                }
            }
        }

        // 4. Admin User Management Actions
        elseif ($action === 'admin_toggle_user' && $isAdmin) {
            $targetId = (int)($_POST['target_user_id'] ?? 0);
            if ($targetId === $userId) {
                $error = 'You cannot deactivate your own account.';
            } else {
                User::toggleStatus($targetId);
                $success = 'User status updated.';
            }
        }
    }
}

$pageTitle = 'Account Settings - ' . APP_NAME;
$allUsers = $isAdmin ? User::getAll() : [];

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Account &amp; Preferences</h1>
        <p class="text-muted small mb-0">Manage your credentials, personal info, and visual theme.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="se-alert danger mb-4" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="se-alert success mb-4" role="alert"><?= e($success) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Column: Profile & Theme -->
    <div class="col-lg-6">
        <!-- Personal Information Card -->
        <div class="se-card p-4 mb-4">
            <h2 class="h5 mb-3">Profile Information</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="d-flex align-items-center gap-3 mb-4">
                    <?php if (!empty($currentUser['profile_photo'])): ?>
                        <img src="<?= asset(e($currentUser['profile_photo'])) ?>" alt="Avatar" class="avatar-circle" style="width: 64px; height: 64px; object-fit: cover;">
                    <?php else: ?>
                        <div class="avatar-circle" style="width: 64px; height: 64px; font-size: 24px;">
                            <?= e(strtoupper(substr($currentUser['name'] ?? 'U', 0, 1))) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <label class="form-label" for="profilePhotoInput">Avatar Photo</label>
                        <input type="file" id="profilePhotoInput" name="profile_photo" accept="image/png, image/jpeg, image/webp" class="se-input" style="font-size: 12px; padding: 6px 10px;">
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label" for="profileName">Full Name</label>
                    <input type="text" id="profileName" name="name" class="se-input" required value="<?= e($currentUser['name']) ?>">
                </div>

                <div class="form-group mb-3">
                    <label class="form-label" for="profileEmail">Email Address</label>
                    <input type="email" id="profileEmail" class="se-input" readonly disabled value="<?= e($currentUser['email']) ?>" style="background: var(--bg); opacity: 0.85;">
                    <small class="text-muted" style="font-size: 11px;">Email cannot be modified directly.</small>
                </div>

                <div class="form-group mb-4">
                    <label class="form-label">Role</label>
                    <div><span class="status-pill <?= $currentUser['role'] === 'admin' ? 'neutral' : 'success' ?>"><?= e(ucfirst($currentUser['role'])) ?></span></div>
                </div>

                <button type="submit" class="btn-primary-grad">
                    <span>Save Changes</span>
                </button>
            </form>
        </div>

        <!-- Theme Preference Card -->
        <div class="se-card p-4">
            <h2 class="h5 mb-3">Visual Theme</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">
                <input type="hidden" name="action" value="update_theme">

                <div class="row g-3 mb-3" role="radiogroup" aria-label="Choose visual theme">
                    <?php $isLight = ($currentUser['theme'] ?? 'light') === 'light'; ?>
                    <div class="col-sm-6">
                        <label class="theme-option-card h-100 <?= $isLight ? 'is-selected' : '' ?>" for="theme_light">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" id="theme_light" name="theme" value="light" <?= $isLight ? 'checked' : '' ?> onchange="this.form.submit()" class="theme-radio-input">
                                    <span class="fw-semibold" style="font-size: 13.5px;">☀️ Light Glass</span>
                                </div>
                                <span class="status-pill <?= $isLight ? 'success' : 'neutral' ?>" style="font-size: 11px;">
                                    <?= $isLight ? 'Active' : 'Select' ?>
                                </span>
                            </div>
                            <small class="text-muted d-block ps-4">Crisp white &amp; violet-glass interface</small>
                        </label>
                    </div>

                    <?php $isDark = ($currentUser['theme'] ?? 'light') === 'dark'; ?>
                    <div class="col-sm-6">
                        <label class="theme-option-card h-100 <?= $isDark ? 'is-selected' : '' ?>" for="theme_dark">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" id="theme_dark" name="theme" value="dark" <?= $isDark ? 'checked' : '' ?> onchange="this.form.submit()" class="theme-radio-input">
                                    <span class="fw-semibold" style="font-size: 13.5px;">🌙 Dark Slate</span>
                                </div>
                                <span class="status-pill <?= $isDark ? 'success' : 'neutral' ?>" style="font-size: 11px;">
                                    <?= $isDark ? 'Active' : 'Select' ?>
                                </span>
                            </div>
                            <small class="text-muted d-block ps-4">High contrast midnight violet interface</small>
                        </label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Security & Admin Management -->
    <div class="col-lg-6">
        <!-- Password Change Card -->
        <div class="se-card p-4 mb-4">
            <h2 class="h5 mb-3">Change Password</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group mb-3">
                    <label class="form-label" for="currentPassword">Current Password</label>
                    <input type="password" id="currentPassword" name="current_password" class="se-input" required autocomplete="current-password">
                </div>

                <div class="form-group mb-3">
                    <label class="form-label" for="newPassword">New Password <span class="text-muted fw-normal">(min 8 chars)</span></label>
                    <input type="password" id="newPassword" name="new_password" class="se-input" minlength="8" required autocomplete="new-password">
                </div>

                <div class="form-group mb-4">
                    <label class="form-label" for="confirmNewPassword">Confirm New Password</label>
                    <input type="password" id="confirmNewPassword" name="confirm_new_password" class="se-input" minlength="8" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn-primary-grad">
                    <span>Update Password</span>
                </button>
            </form>
        </div>

        <!-- Admin User Administration -->
        <?php if ($isAdmin): ?>
        <div class="se-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Team Accounts</h2>
                <span class="status-pill neutral"><?= count($allUsers) ?> Users</span>
            </div>

            <div class="se-table-wrap" style="max-height: 280px; overflow-y: auto;">
                <table class="se-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allUsers as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold small"><?= e($u['name']) ?></div>
                                <div class="text-muted" style="font-size: 11px;"><?= e($u['email']) ?></div>
                            </td>
                            <td><span class="status-pill <?= $u['role'] === 'admin' ? 'neutral' : 'success' ?>" style="font-size: 11px;"><?= e(ucfirst($u['role'])) ?></span></td>
                            <td>
                                <span class="status-pill <?= (int)$u['is_active'] === 1 ? 'success' : 'danger' ?>" style="font-size: 11px;">
                                    <?= (int)$u['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <?php if ((int)$u['id'] !== $userId): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::getToken()) ?>">
                                    <input type="hidden" name="action" value="admin_toggle_user">
                                    <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn-ghost" style="padding: 2px 8px; font-size: 11px;"
                                            aria-label="<?= (int)$u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?> user <?= e($u['name']) ?>">
                                        <?= (int)$u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
