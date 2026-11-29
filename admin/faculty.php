<?php
$pageTitle = "Faculty & Staff Directory";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$query = "
    SELECT 
        f.*, 
        ic.card_number, ic.status AS card_status
    FROM faculty_staff f
    LEFT JOIN id_cards ic ON ic.member_identifier = f.employee_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (f.employee_id LIKE ? OR f.first_name LIKE ? OR f.last_name LIKE ? OR f.department LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if (!empty($status_filter)) {
    $query .= " AND f.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$faculty = $stmt->fetchAll();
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Faculty & Staff Directory</h3>
        <p class="text-muted small mb-0">Manage university professors, instructors, administrators, and non-teaching personnel.</p>
      </div>
      <div class="w-100 w-sm-auto mt-2 mt-sm-0">
        <a href="<?= BASE_URL ?>admin/faculty_add.php" class="btn btn-adssu btn-sm w-100 w-sm-auto">
          <i class="fas fa-plus me-1"></i> Add Faculty/Staff Member
        </a>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-adssu p-3 mb-4">
      <form action="<?= BASE_URL ?>admin/faculty.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-7">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search by Employee ID, name, department..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>

        <div class="col-md-3">
          <select name="status" class="form-select form-select-sm">
            <option value="">All Statuses</option>
            <option value="Active" <?= $status_filter === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="On Leave" <?= $status_filter === 'On Leave' ? 'selected' : '' ?>>On Leave</option>
            <option value="Resigned" <?= $status_filter === 'Resigned' ? 'selected' : '' ?>>Resigned</option>
            <option value="Retired" <?= $status_filter === 'Retired' ? 'selected' : '' ?>>Retired</option>
          </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-adssu btn-sm w-100">Filter</button>
          <a href="<?= BASE_URL ?>admin/faculty.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="fas fa-times"></i></a>
        </div>
      </form>
    </div>

    <!-- Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light small">
            <tr>
              <th>Photo</th>
              <th>Employee ID</th>
              <th>Full Name</th>
              <th>Department / College</th>
              <th>Designation</th>
              <th>Type</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="small">
            <?php if (!empty($faculty)): ?>
              <?php foreach ($faculty as $f): ?>
                <tr>
                  <td>
                    <?php
                    $fPhoto = !empty($f['google_avatar_url']) ? $f['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($f['photo']) ? $f['photo'] : 'default_avatar.png');
                    ?>
                    <img src="<?= htmlspecialchars($fPhoto) ?>" 
                         alt="Photo" 
                         width="40" height="40" 
                         class="rounded-circle object-fit-cover border"
                         onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                  </td>
                  <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($f['employee_id']) ?></td>
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name'] . ' ' . ($f['suffix'] ?? '')) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($f['email']) ?></small>
                  </td>
                  <td><?= htmlspecialchars($f['department']) ?></td>
                  <td class="fw-semibold text-dark"><?= htmlspecialchars($f['designation']) ?></td>
                  <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($f['employment_type']) ?></span></td>
                  <td>
                    <span class="badge-status <?= $f['status'] === 'Active' ? 'badge-active' : 'badge-suspended' ?>"><?= htmlspecialchars($f['status']) ?></span>
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="<?= BASE_URL ?>admin/id_card_view.php?id=<?= $f['id'] ?>&type=faculty" class="btn btn-outline-success" title="View Digital ID">
                        <i class="fas fa-id-card"></i>
                      </a>
                      <a href="<?= BASE_URL ?>admin/faculty_edit.php?id=<?= $f['id'] ?>" class="btn btn-outline-primary" title="Edit">
                        <i class="fas fa-edit"></i>
                      </a>
                      <a href="<?= BASE_URL ?>admin/faculty_delete.php?id=<?= $f['id'] ?>" class="btn btn-outline-danger" title="Delete" onclick="return confirm('Delete this faculty member?');">
                        <i class="fas fa-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="text-center py-4 text-muted">No personnel records found.</td>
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
