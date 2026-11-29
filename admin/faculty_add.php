<?php
$pageTitle = "Add Faculty / Staff";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$sys = getSystemSettings($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employee_id      = clean($_POST['employee_id'] ?? '');
    $first_name       = clean($_POST['first_name'] ?? '');
    $middle_name      = clean($_POST['middle_name'] ?? '');
    $last_name        = clean($_POST['last_name'] ?? '');
    $suffix           = clean($_POST['suffix'] ?? '');
    $gender           = clean($_POST['gender'] ?? 'Male');
    $birthdate        = clean($_POST['birthdate'] ?? '');
    $blood_type       = clean($_POST['blood_type'] ?? 'O+');
    $contact_no       = clean($_POST['contact_no'] ?? '');
    $email            = strtolower(trim($_POST['email'] ?? ''));
    $department       = clean($_POST['department'] ?? '');
    $designation      = clean($_POST['designation'] ?? '');
    $employment_type  = clean($_POST['employment_type'] ?? 'Permanent');
    $campus           = clean($_POST['campus'] ?? 'Bunawan Main Campus');
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');

    if (empty($employee_id) || empty($first_name) || empty($last_name) || empty($email) || empty($department)) {
        $error = "Please fill in all required fields.";
    } elseif (!str_ends_with($email, '@adssu.edu.ph') && !str_ends_with($email, '.adssu.edu.ph')) {
        $error = "Institutional Email must be an official Agusan del Sur State University Google account ending with @adssu.edu.ph.";
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM faculty_staff WHERE employee_id = ? OR email = ?");
            $chk->execute([$employee_id, $email]);
            if ($chk->fetch()) {
                $error = "An employee with this Employee ID or Email already exists.";
            } else {
                $photoName = 'default_avatar.png';
                if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $photoName = 'fac_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/photos/' . $photoName);
                    }
                }

                $sigName = 'sample_signature.png';
                if (!empty($_FILES['signature']['name']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $sigName = 'sig_fac_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        move_uploaded_file($_FILES['signature']['tmp_name'], __DIR__ . '/../uploads/signatures/' . $sigName);
                    }
                }

                $qrToken = generateToken('adssu_qr_emp_');

                $stmt = $pdo->prepare("
                    INSERT INTO faculty_staff 
                    (employee_id, first_name, middle_name, last_name, suffix, gender, birthdate, blood_type, contact_no, email, department, designation, employment_type, campus, emergency_contact_person, emergency_contact_no, photo, signature_image, qr_token, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', NOW())
                ");
                $stmt->execute([
                    $employee_id, $first_name, $middle_name, $last_name, $suffix, $gender, $birthdate, $blood_type,
                    $contact_no, $email, $department, $designation, $employment_type, $campus,
                    $emergency_person, $emergency_no, $photoName, $sigName, $qrToken
                ]);
                $newFacId = $pdo->lastInsertId();

                // Auto create card
                $cardNumber = generateCardNumber('ADSSU-EMP', $employee_id);
                $cardAY = $sys['academic_year'] ?? '2024-2025';
                $expiryDate = date('Y-m-d', strtotime('+5 years'));

                $cardStmt = $pdo->prepare("
                    INSERT INTO id_cards 
                    (card_number, member_type, member_id, member_identifier, academic_year, issue_date, expiry_date, qr_token, status, printed_count, issued_by)
                    VALUES (?, 'faculty_staff', ?, ?, ?, CURDATE(), ?, ?, 'Active', 0, 'HR Management Office')
                ");
                $cardStmt->execute([$cardNumber, $newFacId, $employee_id, $cardAY, $expiryDate, $qrToken]);

                $curU = currentUser() ?? [];
                logActivity($pdo, $curU['id'] ?? null, $curU['username'] ?? 'admin', 'Personnel Added', "Added faculty/staff member {$employee_id}");

                setFlash('success', "Faculty member {$first_name} {$last_name} successfully added!");
                header("Location: " . BASE_URL . "admin/id_card_view.php?id={$newFacId}&type=faculty");
                exit;
            }
        } catch (Exception $e) {
            $error = "Error adding faculty: " . $e->getMessage();
        }
    }
}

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
    <div class="d-flex align-items-center justify-content-between mb-4">
      <div>
        <a href="<?= BASE_URL ?>admin/faculty.php" class="text-decoration-none text-muted small fw-semibold">
          <i class="fas fa-arrow-left me-1"></i> Back to Faculty Directory
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0">Add Faculty / Staff Personnel</h3>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card card-adssu p-4 p-md-5">
      <form action="<?= BASE_URL ?>admin/faculty_add.php" method="POST" enctype="multipart/form-data">
        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">1. Employment Details</h5>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Employee ID Number <span class="text-danger">*</span></label>
            <input type="text" name="employee_id" class="form-control" placeholder="EMP-<?= date('Y') ?>-<?= rand(100, 999) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Department / College <span class="text-danger">*</span></label>
            <input type="text" name="department" class="form-control" placeholder="e.g. College of Computing or Registrar Office" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Designation / Title <span class="text-danger">*</span></label>
            <input type="text" name="designation" class="form-control" placeholder="e.g. Associate Professor / Admin Aide" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Employment Classification</label>
            <select name="employment_type" class="form-select">
              <option value="Permanent">Permanent (Titled)</option>
              <option value="Contractual">Contractual / Job Order</option>
              <option value="Part-Time">Part-Time Lecturer</option>
              <option value="Designated Admin">Designated University Official</option>
            </select>
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold text-muted text-uppercase">Campus Assignment</label>
            <input type="text" name="campus" class="form-control" value="Bunawan Main Campus" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">First Name <span class="text-danger">*</span></label>
            <input type="text" name="first_name" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Middle Name</label>
            <input type="text" name="middle_name" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Last Name <span class="text-danger">*</span></label>
            <input type="text" name="last_name" class="form-control" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Suffix</label>
            <input type="text" name="suffix" class="form-control" placeholder="Ph.D., MIT, Jr.">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Gender</label>
            <select name="gender" class="form-select">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Date of Birth</label>
            <input type="date" name="birthdate" class="form-control" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Blood Type</label>
            <select name="blood_type" class="form-select">
              <option value="O+">O+</option>
              <option value="O-">O-</option>
              <option value="A+">A+</option>
              <option value="A-">A-</option>
              <option value="B+">B+</option>
              <option value="B-">B-</option>
              <option value="AB+">AB+</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Mobile</label>
            <input type="text" name="contact_no" class="form-control" placeholder="09181234567" required>
          </div>

          <div class="col-12">
            <label class="form-label small fw-bold text-muted text-uppercase">Institutional Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" placeholder="name@adssu.edu.ph" required>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">2. Emergency & Security Media</h5>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Contact Person</label>
            <input type="text" name="emergency_contact_person" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Contact Number</label>
            <input type="text" name="emergency_contact_no" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">2x2 Employee Photo</label>
            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Digital Signature</label>
            <input type="file" name="signature" class="form-control" accept="image/jpeg,image/png">
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= BASE_URL ?>admin/faculty.php" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-adssu px-5 fw-bold shadow-sm">
            <i class="fas fa-save me-2"></i> Save & Generate Employee ID
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
