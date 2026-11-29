<?php
$pageTitle = "My Profile - ADSSU Student Portal";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$user = currentUser() ?? [];
$sys = getSystemSettings($pdo);

$stmt = $pdo->prepare("
    SELECT s.*, c.name AS college_name, p.name AS program_name
    FROM students s
    LEFT JOIN departments_colleges c ON s.college_id = c.id
    LEFT JOIN courses_programs p ON s.course_id = p.id
    WHERE s.student_id = ? OR s.email = ?
    LIMIT 1
");
$stmt->execute([$user['related_id'] ?? $user['username'] ?? '', $user['email'] ?? '']);
$student = $stmt->fetch();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contact_no       = clean($_POST['contact_no'] ?? '');
    $home_address     = clean($_POST['home_address'] ?? '');
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');
    $emergency_rel    = clean($_POST['emergency_relationship'] ?? '');
    $emergency_addr   = clean($_POST['emergency_address'] ?? '');

    try {
        $upd = $pdo->prepare("
            UPDATE students SET
                contact_no = ?, home_address = ?, emergency_contact_person = ?,
                emergency_contact_no = ?, emergency_relationship = ?, emergency_address = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $upd->execute([$contact_no, $home_address, $emergency_person, $emergency_no, $emergency_rel, $emergency_addr, $student['id']]);

        // Refresh
        $stmt->execute([$user['related_id'] ?? $user['username'], $user['email']]);
        $student = $stmt->fetch();

        setFlash('success', "Contact and emergency information updated successfully.");
        header("Location: " . BASE_URL . "student/profile.php");
        exit;
    } catch (Exception $e) {
        $error = "Error updating profile: " . $e->getMessage();
    }
}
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
<body class="bg-light">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content">
    <div class="row justify-content-center">
      <div class="col-lg-10 col-xl-9">
        <?= showFlash() ?>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="card card-adssu p-4 p-md-5 bg-white">
        <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
          <img src="<?= BASE_URL ?>uploads/photos/<?= htmlspecialchars($student['photo'] ?? 'default_avatar.png') ?>" width="70" height="70" class="rounded-circle border border-2 border-success object-fit-cover" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
          <div>
            <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h4>
            <span class="text-success font-monospace fw-bold"><?= htmlspecialchars($student['student_id']) ?></span> &bull;
            <span class="text-muted small"><?= htmlspecialchars($student['program_name'] ?? 'Student') ?></span>
          </div>
        </div>

        <form action="<?= BASE_URL ?>student/profile.php" method="POST">
          <h6 class="fw-bold text-muted text-uppercase small mb-3">Academic Record (Read Only)</h6>
          <div class="row g-3 mb-4">
            <div class="col-sm-6">
              <label class="form-label small text-muted text-uppercase">Degree Program</label>
              <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['program_name'] ?? 'N/A') ?>" readonly>
            </div>
            <div class="col-sm-6">
              <label class="form-label small text-muted text-uppercase">College</label>
              <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['college_name'] ?? 'N/A') ?>" readonly>
            </div>
            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Year Level</label>
              <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['year_level']) ?>" readonly>
            </div>
            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Blood Type</label>
              <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['blood_type']) ?>" readonly>
            </div>
            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Campus</label>
              <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['campus']) ?>" readonly>
            </div>
          </div>

          <h6 class="fw-bold text-success text-uppercase small mb-3">Update Contact & Emergency Information</h6>
          <div class="row g-3 mb-4">
            <div class="col-sm-6">
              <label class="form-label small text-muted text-uppercase">Mobile Contact Number <span class="text-danger">*</span></label>
              <input type="text" name="contact_no" class="form-control" value="<?= htmlspecialchars($student['contact_no']) ?>" required>
            </div>
            <div class="col-sm-6">
              <label class="form-label small text-muted text-uppercase">Home / Boarding Address <span class="text-danger">*</span></label>
              <input type="text" name="home_address" class="form-control" value="<?= htmlspecialchars($student['home_address']) ?>" required>
            </div>

            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Emergency Contact Person <span class="text-danger">*</span></label>
              <input type="text" name="emergency_contact_person" class="form-control" value="<?= htmlspecialchars($student['emergency_contact_person']) ?>" required>
            </div>
            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Emergency Contact Number <span class="text-danger">*</span></label>
              <input type="text" name="emergency_contact_no" class="form-control" value="<?= htmlspecialchars($student['emergency_contact_no']) ?>" required>
            </div>
            <div class="col-sm-4">
              <label class="form-label small text-muted text-uppercase">Relationship</label>
              <input type="text" name="emergency_relationship" class="form-control" value="<?= htmlspecialchars($student['emergency_relationship']) ?>">
            </div>
            <div class="col-12">
              <label class="form-label small text-muted text-uppercase">Emergency Contact Address</label>
              <input type="text" name="emergency_address" class="form-control" value="<?= htmlspecialchars($student['emergency_address'] ?? '') ?>">
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <a href="<?= BASE_URL ?>student/index.php" class="btn btn-outline-secondary px-4">Back</a>
            <button type="submit" class="btn btn-adssu px-4 fw-bold shadow-sm">Save Changes</button>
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
