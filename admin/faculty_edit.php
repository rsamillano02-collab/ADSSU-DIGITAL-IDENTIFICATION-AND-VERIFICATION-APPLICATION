<?php
$pageTitle = "Edit Faculty / Staff Member";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM faculty_staff WHERE id = ?");
$stmt->execute([$id]);
$fac = $stmt->fetch();

if (!$fac) {
    setFlash('danger', 'Faculty member not found.');
    header("Location: " . BASE_URL . "admin/faculty.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name       = clean($_POST['first_name'] ?? '');
    $middle_name      = clean($_POST['middle_name'] ?? '');
    $last_name        = clean($_POST['last_name'] ?? '');
    $suffix           = clean($_POST['suffix'] ?? '');
    $gender           = clean($_POST['gender'] ?? 'Male');
    $birthdate        = clean($_POST['birthdate'] ?? '');
    $blood_type       = clean($_POST['blood_type'] ?? 'O+');
    $contact_no       = clean($_POST['contact_no'] ?? '');
    $email            = clean($_POST['email'] ?? '');
    $department       = clean($_POST['department'] ?? '');
    $designation      = clean($_POST['designation'] ?? '');
    $employment_type  = clean($_POST['employment_type'] ?? 'Permanent');
    $status           = clean($_POST['status'] ?? 'Active');
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');

    if (empty($first_name) || empty($last_name) || empty($email) || empty($department)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $photoName = $fac['photo'];
            if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $photoName = 'fac_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/photos/' . $photoName);
                }
            }

            $sigName = $fac['signature_image'];
            if (!empty($_FILES['signature']['name']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $sigName = 'sig_fac_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['signature']['tmp_name'], __DIR__ . '/../uploads/signatures/' . $sigName);
                }
            }

            $upd = $pdo->prepare("
                UPDATE faculty_staff SET
                    first_name = ?, middle_name = ?, last_name = ?, suffix = ?, gender = ?,
                    birthdate = ?, blood_type = ?, contact_no = ?, email = ?, department = ?,
                    designation = ?, employment_type = ?, status = ?, emergency_contact_person = ?,
                    emergency_contact_no = ?, photo = ?, signature_image = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([
                $first_name, $middle_name, $last_name, $suffix, $gender,
                $birthdate, $blood_type, $contact_no, $email, $department,
                $designation, $employment_type, $status, $emergency_person,
                $emergency_no, $photoName, $sigName, $id
            ]);

            logActivity($pdo, currentUser()['id'], currentUser()['username'], 'Personnel Updated', "Updated faculty {$fac['employee_id']}");

            setFlash('success', "Faculty member details updated.");
            header("Location: " . BASE_URL . "admin/faculty.php");
            exit;
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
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
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <div>
        <a href="<?= BASE_URL ?>admin/faculty.php" class="text-decoration-none text-muted small fw-semibold">
          <i class="fas fa-arrow-left me-1"></i> Back to Faculty Directory
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0">Edit Faculty: <span class="text-success"><?= htmlspecialchars($fac['employee_id']) ?></span></h3>
      </div>
      <div>
        <a href="<?= BASE_URL ?>admin/id_card_view.php?id=<?= $fac['id'] ?>&type=faculty" class="btn btn-adssu-gold btn-sm">
          <i class="fas fa-id-card me-1"></i> View ID Card
        </a>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card card-adssu p-4 p-md-5">
      <form action="<?= BASE_URL ?>admin/faculty_edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Employee ID</label>
            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($fac['employee_id']) ?>" readonly>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Department / College</label>
            <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($fac['department']) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Designation</label>
            <input type="text" name="designation" class="form-control" value="<?= htmlspecialchars($fac['designation']) ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Employment Type</label>
            <select name="employment_type" class="form-select">
              <?php foreach (['Permanent', 'Contractual', 'Part-Time', 'Designated Admin'] as $et): ?>
                <option value="<?= $et ?>" <?= $fac['employment_type'] === $et ? 'selected' : '' ?>><?= $et ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Status</label>
            <select name="status" class="form-select">
              <?php foreach (['Active', 'On Leave', 'Resigned', 'Retired'] as $st): ?>
                <option value="<?= $st ?>" <?= $fac['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($fac['email']) ?>" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">First Name</label>
            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($fac['first_name']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Middle Name</label>
            <input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($fac['middle_name']) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Last Name</label>
            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($fac['last_name']) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Suffix</label>
            <input type="text" name="suffix" class="form-control" value="<?= htmlspecialchars($fac['suffix']) ?>">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Gender</label>
            <select name="gender" class="form-select">
              <option value="Male" <?= $fac['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= $fac['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Birthdate</label>
            <input type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($fac['birthdate']) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Blood Type</label>
            <select name="blood_type" class="form-select">
              <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+'] as $bt): ?>
                <option value="<?= $bt ?>" <?= $fac['blood_type'] === $bt ? 'selected' : '' ?>><?= $bt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Mobile</label>
            <input type="text" name="contact_no" class="form-control" value="<?= htmlspecialchars($fac['contact_no']) ?>" required>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= BASE_URL ?>admin/faculty.php" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-adssu px-5 fw-bold shadow-sm">Save Changes</button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
