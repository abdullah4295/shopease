<?php
/**
 * Secure Cloud & Encrypted Backup - ShopEase
 * Admin-only AES-256 encrypted database snapshots, restore, download, and cloud sync settings.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/error_handler.php';

Auth::requireRole('admin');

// Handle direct secure download before any HTML output
if (($_GET['action'] ?? '') === 'download' && !empty($_GET['file'])) {
    $path = Backup::getSafePath((string)$_GET['file']);
    if ($path) {
        AuditLog::log('BACKUP_DOWNLOAD', 'backup', null, 'Downloaded ' . basename($path));
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }
}

$msg = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_backup') {
        $encrypt = !empty($_POST['encrypt']);
        $passphrase = (string)($_POST['passphrase'] ?? '');
        $res = Backup::createBackup($encrypt, $passphrase);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'restore_backup' && !empty($_POST['filename'])) {
        $res = Backup::restoreBackup((string)$_POST['filename'], (string)($_POST['passphrase'] ?? ''));
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'delete_backup' && !empty($_POST['filename'])) {
        $res = Backup::deleteBackup((string)$_POST['filename']);
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    } elseif ($action === 'save_cloud') {
        $res = Backup::saveCloudConfig((string)($_POST['provider'] ?? 'Google Drive'), (string)($_POST['webhook_url'] ?? ''));
        $msg = $res['message'];
        $msgType = $res['success'] ? 'success' : 'danger';
    }
}

$backups = Backup::listBackups();
$cloudCfg = Backup::getCloudConfig();

$pageTitle = 'Secure Cloud Backup - ' . APP_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header mb-4">
    <div>
        <h1 class="h3 mb-1">Secure <span class="grad-text">Cloud Backup</span></h1>
        <p class="text-muted small mb-0">Create AES-256 encrypted database snapshots, download for cloud storage, or restore anytime.</p>
    </div>
</div>

<?php if ($msg): ?>
    <div class="se-alert <?= e($msgType) ?> mb-4"><?= e($msg) ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <!-- Create Encrypted Backup Card -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100">
            <h2 class="h5 mb-2">Create Encrypted Snapshot</h2>
            <p class="small text-muted mb-3">Protected with AES-256-CBC + HMAC-SHA256 integrity verification.</p>
            <form method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="create_backup">

                <div class="mb-3">
                    <label class="d-flex align-items-center gap-2 small fw-semibold" style="cursor:pointer;">
                        <input type="checkbox" name="encrypt" value="1" checked id="chkEncryptBackup" onchange="document.getElementById('passWrap').style.display = this.checked ? 'block' : 'none';">
                        <span>Encrypt with AES-256 Passphrase (Recommended)</span>
                    </label>
                </div>

                <div class="form-group mb-3" id="passWrap">
                    <label class="form-label">Encryption Passphrase (min 6 chars)</label>
                    <input type="password" name="passphrase" class="se-input" placeholder="Enter strong backup passphrase">
                </div>

                <button type="submit" class="btn-primary-grad w-100">Create Backup Snapshot Now</button>
            </form>
        </div>
    </div>

    <!-- Cloud Sync Destination Card -->
    <div class="col-lg-6">
        <div class="se-card p-4 h-100">
            <h2 class="h5 mb-2">Cloud Sync Destination</h2>
            <p class="small text-muted mb-3">Configure your remote cloud storage provider or webhook endpoint for off-site backups.</p>
            <form method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="save_cloud">

                <div class="form-group mb-3">
                    <label class="form-label">Cloud Provider</label>
                    <select name="provider" class="se-input">
                        <?php foreach (['Google Drive', 'AWS S3', 'Dropbox', 'Custom Webhook'] as $prov): ?>
                            <option value="<?= e($prov) ?>" <?= ($cloudCfg['provider'] === $prov) ? 'selected' : '' ?>><?= e($prov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Cloud Folder / Sync Webhook URL</label>
                    <input type="url" name="webhook_url" class="se-input" value="<?= e($cloudCfg['webhook_url'] ?? '') ?>" placeholder="https://drive.google.com/... or https://api.cloud.example/backup">
                </div>

                <button type="submit" class="btn-ghost w-100">Save Cloud Sync Settings</button>
            </form>
        </div>
    </div>
</div>

<!-- Backup History Table -->
<div class="se-table-wrap">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">Stored Backup Snapshots (<?= count($backups) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="se-table mb-0">
            <thead>
                <tr>
                    <th>Filename</th>
                    <th>Security</th>
                    <th>Size</th>
                    <th>Created At</th>
                    <th class="col-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">No backups created yet. Create your first encrypted snapshot above.</td></tr>
                <?php else: ?>
                    <?php foreach ($backups as $b): ?>
                    <tr>
                        <td class="fw-semibold small" style="font-family: monospace;"><?= e($b['filename']) ?></td>
                        <td>
                            <span class="status-pill <?= $b['encrypted'] ? 'success' : 'warning' ?>" style="font-size: 10.5px;">
                                <?= $b['encrypted'] ? 'AES-256 Encrypted' : 'Plain SQL' ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?= number_format($b['size'] / 1024, 1) ?> KB</td>
                        <td class="small text-muted"><?= e($b['created_at']) ?></td>
                        <td class="col-right">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="?action=download&file=<?= urlencode($b['filename']) ?>" class="btn-ghost" style="padding: 4px 10px; font-size: 11.5px;">Download</a>
                                <button type="button" class="btn-primary-grad" style="padding: 4px 10px; font-size: 11.5px;"
                                        onclick="openRestoreModal('<?= e($b['filename']) ?>', <?= $b['encrypted'] ? 'true' : 'false' ?>)">
                                    Restore
                                </button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete backup <?= e($b['filename']) ?>?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="delete_backup">
                                    <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                    <button type="submit" class="status-pill danger border-0" style="cursor:pointer; padding: 4px 10px; font-size: 11.5px;">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Restore Modal -->
<div id="restoreModal" class="se-modal-backdrop" style="display:none; z-index:1060;" role="dialog" aria-modal="true">
    <div class="se-modal" style="max-width: 420px;">
        <div class="se-modal-header mb-3">
            <h3 class="se-modal-title">Restore Database</h3>
            <button type="button" class="se-modal-close" onclick="document.getElementById('restoreModal').style.display='none'">&#x2715;</button>
        </div>
        <p class="small text-danger mb-3">Warning: Restoring will overwrite current tables with the selected snapshot.</p>
        <form method="POST">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="restore_backup">
            <input type="hidden" name="filename" id="restoreFilename">
            <div class="form-group mb-3" id="restorePassWrap">
                <label class="form-label">Decryption Passphrase</label>
                <input type="password" name="passphrase" class="se-input" placeholder="Enter backup passphrase">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="document.getElementById('restoreModal').style.display='none'">Cancel</button>
                <button type="submit" class="btn-primary-grad">Confirm Restore</button>
            </div>
        </form>
    </div>
</div>

<script>
function openRestoreModal(filename, isEncrypted) {
    document.getElementById('restoreFilename').value = filename;
    document.getElementById('restorePassWrap').style.display = isEncrypted ? 'block' : 'none';
    document.getElementById('restoreModal').style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
