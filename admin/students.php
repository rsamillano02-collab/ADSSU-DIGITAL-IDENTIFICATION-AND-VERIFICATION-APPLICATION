<?php
$pageTitle = "Student Records";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$search = trim($_GET['search'] ?? '');
$college_filter = trim($_GET['college'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$query = "
    SELECT 
        s.*, 
        c.code AS college_code, c.name AS college_name,
        p.code AS program_code, p.name AS program_name,
        ic.card_number, ic.status AS card_status
    FROM students s
    LEFT JOIN departments_colleges c ON s.college_id = c.id
    LEFT JOIN courses_programs p ON s.course_id = p.id
    LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.student_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

if (!empty($college_filter)) {
    $query .= " AND s.college_id = ?";
    $params[] = $college_filter;
}

if (!empty($status_filter)) {
    $query .= " AND s.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Get Colleges for dropdown
$colleges = $pdo->query("SELECT * FROM departments_colleges ORDER BY name ASC")->fetchAll();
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Student Registry</h3>
        <p class="text-muted small mb-0">Manage university student directory, digital credentials, and enrollment statuses.</p>
      </div>
      <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto mt-2 mt-sm-0">
        <a href="<?= BASE_URL ?>admin/student_add.php" class="btn btn-adssu btn-sm flex-fill flex-sm-grow-0">
          <i class="fas fa-plus me-1"></i> Add New Student
        </a>
        <a href="<?= BASE_URL ?>admin/batch_print.php" class="btn btn-outline-success btn-sm flex-fill flex-sm-grow-0">
          <i class="fas fa-print me-1"></i> Print Batch IDs
        </a>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-adssu p-3 mb-4">
      <form action="<?= BASE_URL ?>admin/students.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-5">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search by Student ID, name, email..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>

        <div class="col-md-3">
          <select name="college" class="form-select form-select-sm">
            <option value="">All Colleges</option>
            <?php foreach ($colleges as $c): ?>
              <option value="<?= $c['id'] ?>" <?= $college_filter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-2">
          <select name="status" class="form-select form-select-sm">
            <option value="">All Statuses</option>
            <option value="Active" <?= $status_filter === 'Active' ? 'selected' : '' ?>>Active</option>
            <option value="Suspended" <?= $status_filter === 'Suspended' ? 'selected' : '' ?>>Suspended</option>
            <option value="Graduated" <?= $status_filter === 'Graduated' ? 'selected' : '' ?>>Graduated</option>
            <option value="Inactive" <?= $status_filter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-adssu btn-sm w-100">Filter</button>
          <a href="<?= BASE_URL ?>admin/students.php" class="btn btn-outline-secondary btn-sm" title="Clear Filters"><i class="fas fa-times"></i></a>
        </div>
      </form>
    </div>

    <!-- Students Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light small">
            <tr>
              <th>Photo</th>
              <th>Student ID</th>
              <th>Full Legal Name</th>
              <th>College / Program</th>
              <th>Year Level</th>
              <th>Status</th>
              <th>Card No.</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody class="small">
            <?php if (!empty($students)): ?>
              <?php foreach ($students as $s): ?>
                <tr>
                  <td>
                    <?php
                    $stdPhoto = !empty($s['google_avatar_url']) ? $s['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($s['photo']) ? $s['photo'] : 'default_avatar.png');
                    ?>
                    <img src="<?= htmlspecialchars($stdPhoto) ?>" 
                         alt="Photo" 
                         width="40" height="40" 
                         class="rounded-circle object-fit-cover border"
                         onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
                  </td>
                  <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($s['student_id']) ?></td>
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars(formatAdssuCardName($s['last_name'] ?? '', $s['first_name'] ?? '', $s['middle_name'] ?? '', $s['suffix'] ?? '')) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($s['email']) ?></small>
                  </td>
                  <td>
                    <div class="fw-semibold text-dark"><?= htmlspecialchars($s['program_code'] ?? 'N/A') ?></div>
                    <small class="text-muted"><?= htmlspecialchars($s['college_code'] ?? '') ?></small>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($s['year_level']) ?></span></td>
                  <td>
                    <?php
                    $badge = 'badge-active';
                    if ($s['status'] === 'Suspended') $badge = 'badge-suspended';
                    if ($s['status'] === 'Inactive') $badge = 'badge-expired';
                    if ($s['status'] === 'Pending') $badge = 'badge bg-warning text-dark';
                    if ($s['status'] === 'Graduated') $badge = 'bg-info text-dark';
                    ?>
                    <span class="badge-status <?= $badge ?>"><?= htmlspecialchars($s['status']) ?></span>
                  </td>
                  <td>
                    <div class="font-monospace text-muted small"><?= htmlspecialchars($s['card_number'] ?? 'Not Generated') ?></div>
                    <?php if (empty($s['emergency_contact_person']) || empty($s['signature_image'])): ?>
                      <span class="badge bg-warning bg-opacity-75 text-dark mt-1" style="font-size: 0.65rem;" title="ID back info (guardian, address, or signature) needs update">
                        <i class="fas fa-exclamation-circle me-1"></i> Needs Back Info
                      </span>
                    <?php else: ?>
                      <span class="badge bg-success bg-opacity-25 text-success mt-1" style="font-size: 0.65rem;">
                        <i class="fas fa-check me-1"></i> Card Complete
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="<?= BASE_URL ?>admin/id_card_view.php?id=<?= $s['id'] ?>&type=student" class="btn btn-outline-success" title="View & Print Digital ID">
                        <i class="fas fa-id-card"></i>
                      </a>
                      <a href="<?= BASE_URL ?>admin/student_edit.php?id=<?= $s['id'] ?>" class="btn btn-outline-primary" title="Update Profile, Signature & Emergency Info">
                        <i class="fas fa-edit me-1"></i> Update
                      </a>
                      <a href="<?= BASE_URL ?>admin/student_delete.php?id=<?= $s['id'] ?>" class="btn btn-outline-danger" title="Delete Student" onclick="return confirm('Are you sure you want to delete this student record?');">
                        <i class="fas fa-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="text-center py-4 text-muted">
                  <i class="fas fa-user-slash fa-2x mb-2 d-block"></i>
                  No student records match the search filter.
                </td>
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
