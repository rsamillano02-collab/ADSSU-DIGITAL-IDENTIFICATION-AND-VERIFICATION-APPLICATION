<?php
$pageTitle = "System User Accounts";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$error = '';

// Handle creating user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_user'])) {
    $username  = clean($_POST['username'] ?? '');
    $full_name = clean($_POST['full_name'] ?? '');
    $email     = clean($_POST['email'] ?? '');
    $role      = clean($_POST['role'] ?? 'security');
    $password  = trim($_POST['password'] ?? '');

    if (empty($username) || empty($full_name) || empty($email) || empty($password)) {
        $error = "Please fill in all required user account fields.";
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $chk->execute([$username, $email]);
            if ($chk->fetch()) {
                $error = "A user account with this username or email already exists.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, full_name, email, role, status, profile_image, created_at)
                    VALUES (?, ?, ?, ?, ?, 'active', 'default_avatar.png', NOW())
                ");
                $stmt->execute([$username, $hash, $full_name, $email, $role]);

                $curU = currentUser() ?? [];
                logActivity($pdo, $curU['id'] ?? null, $curU['username'] ?? 'admin', 'User Account Created', "Created {$role} user {$username}");
                setFlash('success', "User account <strong>{$username}</strong> successfully created.");
                header("Location: " . BASE_URL . "admin/users.php");
                exit;
            }
        } catch (Exception $e) {
            $error = "Error creating account: " . $e->getMessage();
        }
    }
}

// Handle status toggle
if (isset($_GET['toggle_id'])) {
    $toggleId = (int)$_GET['toggle_id'];
    $curU = currentUser() ?? [];
    if ($toggleId !== (int)($curU['id'] ?? 0)) {
        $st = $pdo->prepare("UPDATE users SET status = IF(status='active', 'inactive', 'active') WHERE id = ?");
        $st->execute([$toggleId]);
        setFlash('success', "User account status updated.");
    } else {
        setFlash('danger', "You cannot deactivate your own current administrator account.");
    }
    header("Location: " . BASE_URL . "admin/users.php");
    exit;
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/adssu_logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content">
    <?= showFlash() ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">System User Accounts</h3>
        <p class="text-muted small mb-0">Manage authorized administrators, registrar personnel, and campus security staff.</p>
      </div>
      <div class="w-100 w-sm-auto mt-2 mt-sm-0">
        <button class="btn btn-adssu btn-sm w-100 w-sm-auto" data-bs-toggle="modal" data-bs-target="#modalAddUser">
          <i class="fas fa-user-plus me-1"></i> Add System User
        </button>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Users Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>User</th>
              <th>Username</th>
              <th>Email</th>
              <th>Role</th>
              <th>Linked ID</th>
              <th>Last Login</th>
              <th>Status</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <img src="<?= BASE_URL ?>uploads/photos/<?= htmlspecialchars($u['profile_image'] ?? 'default_avatar.png') ?>" width="34" height="34" class="rounded-circle border object-fit-cover" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                    <span class="fw-bold text-dark"><?= htmlspecialchars($u['full_name']) ?></span>
                  </div>
                </td>
                <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($u['username']) ?></td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td>
                  <?php
                  $roleBadge = 'bg-secondary';
                  if ($u['role'] === 'admin') $roleBadge = 'bg-danger';
                  if ($u['role'] === 'staff') $roleBadge = 'bg-primary';
                  if ($u['role'] === 'security') $roleBadge = 'bg-warning text-dark';
                  if ($u['role'] === 'student') $roleBadge = 'bg-success';
                  ?>
                  <span class="badge <?= $roleBadge ?> text-uppercase"><?= htmlspecialchars($u['role']) ?></span>
                </td>
                <td class="font-monospace text-muted"><?= htmlspecialchars($u['related_id'] ?? 'None') ?></td>
                <td class="text-muted"><?= $u['last_login'] ? formatDate($u['last_login'], 'M d, Y h:i A') : 'Never' ?></td>
                <td>
                  <span class="badge <?= $u['status'] === 'active' ? 'bg-success bg-opacity-25 text-success border border-success' : 'bg-danger bg-opacity-25 text-danger border border-danger' ?>">
                    <?= htmlspecialchars($u['status']) ?>
                  </span>
                </td>
                <td class="text-end">
                  <?php if ((int)$u['id'] !== (int)currentUser()['id']): ?>
                    <a href="<?= BASE_URL ?>admin/users.php?toggle_id=<?= $u['id'] ?>" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Toggle Active/Inactive">
                      <i class="fas fa-power-off"></i>
                    </a>
                  <?php else: ?>
                    <span class="badge bg-light text-muted border">Current</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal: Add User -->
    <div class="modal fade" id="modalAddUser" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-success text-white">
            <h6 class="modal-title fw-bold">Create System User Account</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="<?= BASE_URL ?>admin/users.php" method="POST">
            <input type="hidden" name="action_add_user" value="1">
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" placeholder="First and Last Name" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Username <span class="text-danger">*</span></label>
                <input type="text" name="username" class="form-control" placeholder="Unique login username" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Email <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" placeholder="user@adssu.edu.ph" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Role / Access Level <span class="text-danger">*</span></label>
                <select name="role" class="form-select" required>
                  <option value="security" selected>Security Guard (Scanner Kiosk Access)</option>
                  <option value="staff">Staff / Registrar (Records & Card Issuance)</option>
                  <option value="admin">System Administrator (Full Privileges)</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Initial Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-adssu btn-sm fw-bold">Create Account</button>
            </div>
          </form>
        </div>
      </div>
    </div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
