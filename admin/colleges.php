<?php
$pageTitle = "Colleges & Academic Programs";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

// Handle adding College
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_college'])) {
    $code = strtoupper(clean($_POST['code'] ?? ''));
    $name = clean($_POST['name'] ?? '');
    $desc = clean($_POST['description'] ?? '');

    if (!empty($code) && !empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO departments_colleges (code, name, description) VALUES (?, ?, ?)");
            $stmt->execute([$code, $name, $desc]);
            setFlash('success', "College {$code} successfully added.");
        } catch (Exception $e) {
            setFlash('danger', "Error: " . $e->getMessage());
        }
        header("Location: " . BASE_URL . "admin/colleges.php");
        exit;
    }
}

// Handle adding Course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add_course'])) {
    $college_id = (int)$_POST['college_id'];
    $code = strtoupper(clean($_POST['code'] ?? ''));
    $name = clean($_POST['name'] ?? '');
    $major = clean($_POST['major'] ?? '');

    if (!empty($code) && !empty($name) && $college_id > 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO courses_programs (college_id, code, name, major) VALUES (?, ?, ?, ?)");
            $stmt->execute([$college_id, $code, $name, $major]);
            setFlash('success', "Program {$code} successfully added.");
        } catch (Exception $e) {
            setFlash('danger', "Error: " . $e->getMessage());
        }
        header("Location: " . BASE_URL . "admin/colleges.php");
        exit;
    }
}

// Query Colleges with Courses and Student Counts
$colleges = $pdo->query("SELECT * FROM departments_colleges ORDER BY code ASC")->fetchAll();
$courses = $pdo->query("
    SELECT p.*, c.code AS college_code, c.name AS college_name,
    (SELECT COUNT(*) FROM students s WHERE s.course_id = p.id) AS enrolled_count
    FROM courses_programs p
    JOIN departments_colleges c ON p.college_id = c.id
    ORDER BY c.code ASC, p.code ASC
")->fetchAll();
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Colleges & Degree Programs</h3>
        <p class="text-muted small mb-0">Manage university academic units, departmental divisions, and enrolled courses.</p>
      </div>
      <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto mt-2 mt-sm-0">
        <button class="btn btn-outline-success btn-sm flex-fill flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#modalAddCollege">
          <i class="fas fa-university me-1"></i> Add College
        </button>
        <button class="btn btn-adssu btn-sm flex-fill flex-sm-grow-0" data-bs-toggle="modal" data-bs-target="#modalAddCourse">
          <i class="fas fa-book-reader me-1"></i> Add Degree Program
        </button>
      </div>
    </div>

    <!-- Colleges Grid -->
    <div class="row g-3 mb-4">
      <?php foreach ($colleges as $col): ?>
        <div class="col-md-6 col-xl-4">
          <div class="card card-adssu p-3 h-100">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <span class="badge bg-success bg-opacity-10 text-success fw-bold font-monospace fs-6 px-2 py-1"><?= htmlspecialchars($col['code']) ?></span>
              <small class="text-muted"><i class="fas fa-building text-warning me-1"></i> Academic Unit</small>
            </div>
            <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($col['name']) ?></h6>
            <p class="text-muted small mb-0"><?= htmlspecialchars($col['description'] ?? 'Departmental unit under ADSSU.') ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Courses Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="card-header bg-white py-3">
        <h6 class="fw-bold text-dark mb-0"><i class="fas fa-graduation-cap me-2 text-success"></i> Registered Degree Programs & Majors</h6>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>College</th>
              <th>Program Code</th>
              <th>Program Name</th>
              <th>Major / Specialization</th>
              <th class="text-center">Enrolled Students</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($courses as $p): ?>
              <tr>
                <td><span class="badge bg-light text-dark border fw-bold"><?= htmlspecialchars($p['college_code']) ?></span></td>
                <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($p['code']) ?></td>
                <td class="fw-bold text-dark"><?= htmlspecialchars($p['name']) ?></td>
                <td><?= htmlspecialchars($p['major'] ?? 'General') ?></td>
                <td class="text-center">
                  <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1"><?= $p['enrolled_count'] ?></span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal: Add College -->
    <div class="modal fade" id="modalAddCollege" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-success text-white">
            <h6 class="modal-title fw-bold">Add University College</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="<?= BASE_URL ?>admin/colleges.php" method="POST">
            <input type="hidden" name="action_add_college" value="1">
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">College Acronym Code <span class="text-danger">*</span></label>
                <input type="text" name="code" class="form-control" placeholder="e.g. CCIS, CAS, CTE" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Official College Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. College of Computing and Information Sciences" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Brief mandate or overview"></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-adssu btn-sm fw-bold">Save College</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal: Add Course -->
    <div class="modal fade" id="modalAddCourse" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-success text-white">
            <h6 class="modal-title fw-bold">Add Degree Program / Course</h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <form action="<?= BASE_URL ?>admin/colleges.php" method="POST">
            <input type="hidden" name="action_add_course" value="1">
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Parent College <span class="text-danger">*</span></label>
                <select name="college_id" class="form-select" required>
                  <option value="">Select College</option>
                  <?php foreach ($colleges as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Program Code <span class="text-danger">*</span></label>
                <input type="text" name="code" class="form-control" placeholder="e.g. BSIT, BSED, BSA" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Degree Program Title <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Bachelor of Science in Information Technology" required>
              </div>
              <div class="mb-3">
                <label class="form-label small fw-bold text-muted text-uppercase">Major / Specialization</label>
                <input type="text" name="major" class="form-control" placeholder="e.g. Software Systems or Crop Science">
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-adssu btn-sm fw-bold">Save Program</button>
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
