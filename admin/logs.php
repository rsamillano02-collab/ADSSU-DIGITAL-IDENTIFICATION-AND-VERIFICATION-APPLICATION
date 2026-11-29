<?php
$pageTitle = "Verification & Checkpoint Audit Logs";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

// Handle Delete Single Log
if (isset($_GET['action'], $_GET['delete_log_id']) && $_GET['action'] === 'delete') {
    $logId = (int)$_GET['delete_log_id'];
    try {
        $pdo->prepare("DELETE FROM verification_logs WHERE id = ?")->execute([$logId]);
        setFlash('success', "Audit log entry #{$logId} was successfully deleted.");
    } catch (Exception $e) {
        setFlash('danger', "Error deleting log: " . $e->getMessage());
    }
    header("Location: " . BASE_URL . "admin/logs.php");
    exit;
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=adssu_verification_logs_' . date('Ymd_His') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Log ID', 'ID Number', 'Holder Name', 'Member Type', 'Mode', 'Checkpoint', 'Status', 'Verified By', 'Remarks', 'IP Address', 'Timestamp']);

    $csvStmt = $pdo->query("SELECT * FROM verification_logs ORDER BY scanned_at DESC");
    while ($row = $csvStmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['identifier'],
            $row['holder_name'],
            $row['member_type'],
            $row['verification_mode'],
            $row['checkpoint'],
            $row['verification_status'],
            $row['verified_by_user'],
            $row['remarks'],
            $row['ip_address'],
            $row['scanned_at']
        ]);
    }
    fclose($output);
    exit;
}

$checkpoint_filter = trim($_GET['checkpoint'] ?? '');
$status_filter     = trim($_GET['status'] ?? '');
$search            = trim($_GET['search'] ?? '');

$query = "SELECT * FROM verification_logs WHERE 1=1";
$params = [];

if (!empty($checkpoint_filter)) {
    $query .= " AND checkpoint = ?";
    $params[] = $checkpoint_filter;
}

if (!empty($status_filter)) {
    $query .= " AND verification_status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (identifier LIKE ? OR holder_name LIKE ? OR remarks LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term; $params[] = $term; $params[] = $term;
}

$query .= " ORDER BY scanned_at DESC LIMIT 100";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get checkpoints for filter dropdown (Strictly Main Gate, CEIT Building Gate, RIDE Gate)
$defaultCheckpoints = ['Main Gate', 'CEIT Building Gate', 'RIDE Gate (ICT Building)'];
$dbCheckpoints = $pdo->query("SELECT DISTINCT checkpoint FROM verification_logs WHERE checkpoint IS NOT NULL AND checkpoint != ''")->fetchAll(PDO::FETCH_COLUMN);
$checkpoints = array_values(array_unique(array_merge($defaultCheckpoints, $dbCheckpoints)));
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Campus Verification & Gate Audit Logs</h3>
        <p class="text-muted small mb-0">Real-time surveillance audit trail of QR scans, barcode reads, and gate turnstile entries.</p>
      </div>
      <div class="w-100 w-sm-auto mt-2 mt-sm-0">
        <a href="<?= BASE_URL ?>admin/logs.php?export=csv" class="btn btn-adssu-gold btn-sm w-100 w-sm-auto">
          <i class="fas fa-file-csv me-1"></i> Export Logs to CSV
        </a>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-adssu p-3 mb-4">
      <form action="<?= BASE_URL ?>admin/logs.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search ID Number, holder name..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>

        <div class="col-md-3">
          <select name="checkpoint" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Campus Checkpoints</option>
            <?php foreach ($checkpoints as $cp): ?>
              <option value="<?= htmlspecialchars($cp) ?>" <?= $checkpoint_filter === $cp ? 'selected' : '' ?>><?= htmlspecialchars($cp) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2">
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="Valid" <?= $status_filter === 'Valid' ? 'selected' : '' ?>>Valid (Passed)</option>
            <option value="Suspended" <?= $status_filter === 'Suspended' ? 'selected' : '' ?>>Suspended (Blocked)</option>
            <option value="Expired" <?= $status_filter === 'Expired' ? 'selected' : '' ?>>Expired</option>
            <option value="Invalid" <?= $status_filter === 'Invalid' ? 'selected' : '' ?>>Invalid / Unregistered</option>
          </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-adssu btn-sm w-100">Filter</button>
          <a href="<?= BASE_URL ?>admin/logs.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
        </div>
      </form>
    </div>

    <!-- Logs Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Timestamp</th>
              <th>Holder Name</th>
              <th>ID Number</th>
              <th>Classification</th>
              <th>Checkpoint</th>
              <th>Mode</th>
              <th>Outcome</th>
              <th>Verified By</th>
              <th>Remarks</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($logs)): ?>
              <?php foreach ($logs as $l): ?>
                <tr>
                  <td class="text-muted text-nowrap"><?= date('M d, Y &bull; h:i:s A', strtotime($l['scanned_at'])) ?></td>
                  <td class="fw-bold text-dark"><?= htmlspecialchars($l['holder_name']) ?></td>
                  <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($l['identifier']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($l['member_type']) ?></span></td>
                  <td><i class="fas fa-map-marker-alt text-danger me-1"></i> <?= htmlspecialchars($l['checkpoint']) ?></td>
                  <td><small class="text-muted"><?= htmlspecialchars($l['verification_mode']) ?></small></td>
                  <td>
                    <?php
                    $b = 'badge-active';
                    if ($l['verification_status'] === 'Suspended') $b = 'badge-suspended';
                    if ($l['verification_status'] === 'Expired') $b = 'badge-expired';
                    if ($l['verification_status'] === 'Invalid' || $l['verification_status'] === 'Revoked') $b = 'badge-revoked';
                    ?>
                    <span class="badge-status <?= $b ?>"><?= htmlspecialchars($l['verification_status']) ?></span>
                  </td>
                  <td><small class="text-muted"><?= htmlspecialchars($l['verified_by_user']) ?></small></td>
                  <td><small class="text-muted text-truncate d-inline-block" style="max-width: 180px;"><?= htmlspecialchars($l['remarks'] ?? '') ?></small></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= BASE_URL ?>admin/logs.php?action=delete&delete_log_id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-danger p-1 px-2" onclick="return confirm('Delete this verification log entry?');" title="Delete Log">
                      <i class="fas fa-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="10" class="text-center py-4 text-muted">No checkpoint verification logs match the criteria.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
