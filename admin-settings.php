<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

use App\AdminRepository;
use App\Auth;

Auth::requireLogin();
$error = null;
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['admin_id'] ?? 0);
        if (in_array($action, ['create', 'reset_password'], true)) {
            $password = (string) ($_POST['password'] ?? '');
            if ($password !== (string) ($_POST['password_confirmation'] ?? '')) {
                throw new DomainException('The passwords do not match.');
            }
        }
        if ($action === 'create') {
            $name = (string) ($_POST['name'] ?? '');
            $email = (string) ($_POST['email'] ?? '');
            AdminRepository::create($name, $email, $password);
            flash('success', 'Admin created. They can sign in with their email, password, and verification code.');
        } elseif ($action === 'reset_password') {
            AdminRepository::resetPassword($id, $password);
            flash('success', 'Password reset. Sign in again with the new password; previous sessions and verification codes have expired.');
        } elseif ($action === 'delete') {
            AdminRepository::delete($id);
            flash('success', 'Admin deleted. Their login access has been revoked.');
        } else {
            throw new DomainException('Choose a valid admin action.');
        }
        redirect(base_url(Auth::check() ? 'admin-settings.php' : 'login.php'));
    } catch (DomainException $e) {
        $error = $e->getMessage();
    }
}
$admins = AdminRepository::all();
$deleteId = (int) ($_GET['delete'] ?? 0);
$deleteAdmin = null;
foreach ($admins as $admin) {
    if ((int) $admin['id'] === $deleteId && $admin['email'] !== Auth::userEmail()) {
        $deleteAdmin = $admin;
    }
}
layout_header('Admin Settings');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="h4 mb-1">Admin Settings</h1>
        <p class="text-muted mb-0">Manage administrators who can access both companies and settings.</p>
    </div>
    <a href="<?= e(base_url('settings.php')) ?>" class="btn btn-outline-secondary">Back to Settings</a>
</div>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($deleteAdmin): ?>
<div id="delete-admin" class="card border-danger mb-4">
    <div class="card-body">
        <h2 class="h5">Delete admin?</h2>
        <p><strong><?= e($deleteAdmin['email']) ?></strong> will lose access immediately. Their company documents will remain.</p>
        <form method="post" class="d-flex gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="admin_id" value="<?= (int) $deleteAdmin['id'] ?>">
            <button class="btn btn-danger" type="submit">Confirm Delete</button>
            <a class="btn btn-outline-secondary" href="<?= e(base_url('admin-settings.php')) ?>">Cancel</a>
        </form>
    </div>
</div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Create New Admin</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3"><label for="admin-name" class="form-label">Name</label>
                        <input id="admin-name" name="name" class="form-control" maxlength="255" value="<?= e($name) ?>" required></div>
                    <div class="mb-3"><label for="admin-email" class="form-label">Email address</label>
                        <input id="admin-email" name="email" type="email" class="form-control" maxlength="255" value="<?= e($email) ?>" required></div>
                    <div class="mb-3"><label for="admin-password" class="form-label">Password</label>
                        <input id="admin-password" name="password" type="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="password-help" required>
                        <div id="password-help" class="form-text">Use at least 8 characters.</div></div>
                    <div class="mb-3"><label for="admin-confirmation" class="form-label">Confirm password</label>
                        <input id="admin-confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                    <button class="btn btn-primary w-100" type="submit">Create Admin</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Administrators (<?= count($admins) ?>)</div>
            <ul class="list-group list-group-flush">
            <?php foreach ($admins as $admin): $id = (int) $admin['id']; $isSelf = $admin['email'] === Auth::userEmail(); ?>
                <li class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-start gap-3">
                        <div class="text-break">
                            <div class="fw-semibold"><?= e($admin['name'] ?: $admin['email']) ?> <?php if ($isSelf): ?><span class="badge bg-secondary">You</span><?php endif; ?></div>
                            <div class="text-muted small"><?= e($admin['email']) ?></div>
                        </div>
                        <?php if (!$isSelf): ?>
                            <a href="<?= e(base_url('admin-settings.php?delete=' . $id . '#delete-admin')) ?>" class="btn btn-outline-danger btn-sm" aria-label="Delete <?= e($admin['email']) ?>">Delete</a>
                        <?php else: ?>
                            <span class="text-muted small">Current admin</span>
                        <?php endif; ?>
                    </div>
                    <details class="mt-3">
                        <summary class="text-primary">Reset Password</summary>
                        <form method="post" class="mt-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="admin_id" value="<?= $id ?>">
                            <div class="row g-2">
                                <div class="col-sm-6"><label for="password-<?= $id ?>" class="form-label small">New password</label>
                                    <input id="password-<?= $id ?>" name="password" type="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                                <div class="col-sm-6"><label for="confirmation-<?= $id ?>" class="form-label small">Confirm new password</label>
                                    <input id="confirmation-<?= $id ?>" name="password_confirmation" type="password" class="form-control" minlength="8" maxlength="72" autocomplete="new-password" required></div>
                            </div>
                            <p class="form-text">Use at least 8 characters. This signs the admin out of existing sessions.</p>
                            <button class="btn btn-primary btn-sm" type="submit">Save New Password</button>
                        </form>
                    </details>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
        <p class="text-muted small mt-3">You cannot delete your own admin account.</p>
    </div>
</div>
<?php layout_footer(); ?>
