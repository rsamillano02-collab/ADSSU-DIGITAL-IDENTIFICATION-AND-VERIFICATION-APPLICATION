<?php
$pageTitle = "Issued Digital ID Cards";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

// Handle Status Changes
if (isset($_GET['action'], $_GET['card_id'])) {
    $cardId = (int)$_GET['card_id'];
    $act = $_GET['action'];
    if (in_array($act, ['Active', 'Expired', 'Lost', 'Revoked'])) {
        $upd = $pdo->prepare("UPDATE id_cards SET status = ?, updated_at = NOW() WHERE id = ?");
        $upd->execute([$act, $cardId]);
        logActivity($pdo, currentUser()['id'], currentUser()['username'], 'ID Status Updated', "Updated card ID {$cardId} status to {$act}");
        setFlash('success', "Card status updated to <strong>{$act}</strong>.");
        header("Location: " . BASE_URL . "admin/id_cards.php");
        exit;
    }
}

$search = trim($_GET['search'] ?? '');
$type_filter = trim($_GET['type'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$query = "
    SELECT 
        ic.*,
        CASE 
            WHEN ic.member_type = 'student' THEN CONCAT(s.first_name, ' ', s.last_name)
            ELSE CONCAT(f.first_name, ' ', f.last_name)
        END AS holder_name,
        CASE 
            WHEN ic.member_type = 'student' THEN COALESCE(NULLIF(s.google_avatar_url, ''), s.photo)
            ELSE COALESCE(NULLIF(f.google_avatar_url, ''), f.photo)
        END AS holder_photo,
        CASE 
            WHEN ic.member_type = 'student' THEN p.code
            ELSE f.department
        END AS department_or_program
    FROM id_cards ic
    LEFT JOIN students s ON ic.member_type = 'student' AND ic.member_identifier = s.student_id
    LEFT JOIN courses_programs p ON s.course_id = p.id
    LEFT JOIN faculty_staff f ON ic.member_type = 'faculty_staff' AND ic.member_identifier = f.employee_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (ic.card_number LIKE ? OR ic.member_identifier LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR f.first_name LIKE ? OR f.last_name LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term, $term, $term, $term]);
}

if (!empty($type_filter)) {
    $query .= " AND ic.member_type = ?";
    $params[] = $type_filter;
}

if (!empty($status_filter)) {
    $query .= " AND ic.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY ic.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cards = $stmt->fetchAll();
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Issued Digital ID Cards</h3>
        <p class="text-muted small mb-0">Central repository of digital student & employee identification tokens, serials, and lifecycles.</p>
      </div>
      <div class="w-100 w-sm-auto mt-2 mt-sm-0">
        <a href="<?= BASE_URL ?>admin/batch_print.php" class="btn btn-adssu-gold btn-sm w-100 w-sm-auto">
          <i class="fas fa-print me-1"></i> Batch Print ID Badges
        </a>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-adssu p-3 mb-4">
      <form action="<?= BASE_URL ?>admin/id_cards.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search Card No., ID number, or Name..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>

        <div class="col-md-3">
          <select name="type" class="form-select form-select-sm">
            <option value="">All Member Types</option>
            <option value="student" <?= $type_filter === 'student' ? 'selected' : '' ?>>Students</option>
            <option value="faculty_staff" <?= $type_filter === 'faculty_staff' ? 'selected' : '' ?>>Faculty & Staff</option>
          </select>
        </div>

        <div class="col-md-2">
          <select name="status" class="form-select form-select-sm">
            <option value="">All Card Statuses</option>
            <option value="Active" <?= $status_filter === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="Lost" <?= $status_filter === 'Lost' ? 'selected' : '' ?>>Reported Lost</option>
            <option value="Revoked" <?= $status_filter === 'Revoked' ? 'selected' : '' ?>>Revoked</option>
            <option value="Expired" <?= $status_filter === 'Expired' ? 'selected' : '' ?>>Expired</option>
          </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-adssu btn-sm w-100">Filter</button>
          <a href="<?= BASE_URL ?>admin/id_cards.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
        </div>
      </form>
    </div>

    <!-- Cards Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Holder</th>
              <th>Card Serial No.</th>
              <th>Member ID</th>
              <th>Type</th>
              <th>Academic Year</th>
              <th>Valid Until</th>
              <th>Status</th>
              <th>Prints</th>
              <th class="text-end">Card Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($cards)): ?>
              <?php foreach ($cards as $c): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <?php
                      $hPhoto = $c['holder_photo'] ?? 'default_avatar.png';
                      $hSrc = (str_starts_with($hPhoto, 'http://') || str_starts_with($hPhoto, 'https://')) ? $hPhoto : BASE_URL . 'uploads/photos/' . $hPhoto;
                      ?>
                      <img src="<?= htmlspecialchars($hSrc) ?>" width="34" height="34" class="rounded-circle border object-fit-cover" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                      <div>
                        <div class="fw-bold text-dark"><?= htmlspecialchars($c['holder_name'] ?? 'N/A') ?></div>
                        <small class="text-muted"><?= htmlspecialchars($c['department_or_program'] ?? '') ?></small>
                      </div>
                    </div>
                  </td>
                  <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($c['card_number']) ?></td>
                  <td class="font-monospace"><?= htmlspecialchars($c['member_identifier']) ?></td>
                  <td>
                    <span class="badge bg-light text-dark border text-capitalize"><?= str_replace('_', ' ', $c['member_type']) ?></span>
                  </td>
                  <td><span class="badge bg-warning text-dark fw-bold"><?= htmlspecialchars($c['academic_year']) ?></span></td>
                  <td><?= formatDate($c['expiry_date']) ?></td>
                  <td>
                    <?php
                    $bClass = 'badge-active';
                    if ($c['status'] === 'Lost') $bClass = 'badge-revoked';
                    if ($c['status'] === 'Revoked') $bClass = 'badge-revoked';
                    if ($c['status'] === 'Expired') $bClass = 'badge-expired';
                    ?>
                    <span class="badge-status <?= $bClass ?>"><?= htmlspecialchars($c['status']) ?></span>
                  </td>
                  <td><span class="badge bg-secondary"><?= $c['printed_count'] ?></span></td>
                  <td class="text-end">
                    <div class="dropdown d-inline-block">
                      <a href="<?= BASE_URL ?>admin/id_card_view.php?id=<?= $c['member_id'] ?>&type=<?= $c['member_type'] ?>" class="btn btn-sm btn-outline-success" title="View & Print Card">
                        <i class="fas fa-id-card me-1"></i> View ID
                      </a>
                      <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        Status
                      </button>
                      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li><a class="dropdown-item text-success" href="<?= BASE_URL ?>admin/id_cards.php?card_id=<?= $c['id'] ?>&action=Active"><i class="fas fa-check-circle me-2"></i> Mark as Active</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>admin/id_cards.php?card_id=<?= $c['id'] ?>&action=Lost"><i class="fas fa-exclamation-triangle me-2"></i> Report as Lost</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>admin/id_cards.php?card_id=<?= $c['id'] ?>&action=Revoked"><i class="fas fa-ban me-2"></i> Revoke Card</a></li>
                        <li><a class="dropdown-item text-warning" href="<?= BASE_URL ?>admin/id_cards.php?card_id=<?= $c['id'] ?>&action=Expired"><i class="fas fa-calendar-times me-2"></i> Mark Expired</a></li>
                      </ul>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="9" class="text-center py-4 text-muted">No issued ID cards found.</td>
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
