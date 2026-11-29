<?php
$pageTitle = "Register New Student";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$sys = getSystemSettings($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id   = clean($_POST['student_id'] ?? '');
    $first_name   = clean($_POST['first_name'] ?? '');
    $middle_name  = clean($_POST['middle_name'] ?? '');
    $last_name    = clean($_POST['last_name'] ?? '');
    $suffix       = clean($_POST['suffix'] ?? '');
    $gender       = clean($_POST['gender'] ?? 'Male');
    $birthdate    = clean($_POST['birthdate'] ?? '');
    $blood_type   = clean($_POST['blood_type'] ?? 'O+');
    $contact_no   = clean($_POST['contact_no'] ?? '');
    $email        = strtolower(trim($_POST['email'] ?? ''));
    $google_avatar = trim($_POST['google_avatar_url'] ?? '');
    $home_address = clean($_POST['home_address'] ?? '');
    $campus       = clean($_POST['campus'] ?? 'Bunawan Main Campus');
    $college_id   = (int)($_POST['college_id'] ?? 0);
    $course_id    = (int)($_POST['course_id'] ?? 0);
    $year_level   = clean($_POST['year_level'] ?? '1st Year');
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');
    $emergency_rel    = clean($_POST['emergency_relationship'] ?? 'Parent');
    $emergency_addr   = clean($_POST['emergency_address'] ?? '');

    if (empty($student_id) || empty($first_name) || empty($last_name) || empty($email) || empty($birthdate)) {
        $error = "Please fill in all required fields.";
    } elseif (!str_ends_with($email, '@adssu.edu.ph') && !str_ends_with($email, '.adssu.edu.ph')) {
        $error = "Institutional Email must be an official Agusan del Sur State University Google account ending with @adssu.edu.ph (or @student.adssu.edu.ph).";
    } else {
        try {
            // Check if student_id or email already exists
            $chk = $pdo->prepare("SELECT id FROM students WHERE student_id = ? OR email = ?");
            $chk->execute([$student_id, $email]);
            if ($chk->fetch()) {
                $error = "A student with this ID Number or Email already exists.";
            } else {
                // Handle Photo
                $photoName = 'default_avatar.png';
                if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $photoName = 'std_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/photos/' . $photoName);
                    }
                }

                // Handle Signature
                $sigName = 'sample_signature.png';
                if (!empty($_FILES['signature']['name']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                        $sigName = 'sig_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        move_uploaded_file($_FILES['signature']['tmp_name'], __DIR__ . '/../uploads/signatures/' . $sigName);
                    }
                }

                // Generate cryptographic QR Token & Barcode
                $qrToken = generateToken('adssu_qr_');
                $barcode = generateBarcodeNumber($student_id);

                // Insert into students
                $stmt = $pdo->prepare("
                    INSERT INTO students 
                    (student_id, first_name, middle_name, last_name, suffix, gender, birthdate, blood_type, contact_no, email, google_avatar_url, home_address, campus, college_id, course_id, year_level, academic_year_admitted, emergency_contact_person, emergency_contact_no, emergency_relationship, emergency_address, photo, signature_image, qr_token, barcode, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', NOW())
                ");
                $stmt->execute([
                    $student_id, $first_name, $middle_name, $last_name, $suffix, $gender, $birthdate, $blood_type,
                    $contact_no, $email, $google_avatar, $home_address, $campus, $college_id, $course_id, $year_level,
                    $sys['academic_year'] ?? '2024-2025', $emergency_person, $emergency_no, $emergency_rel, $emergency_addr,
                    $photoName, $sigName, $qrToken, $barcode
                ]);
                $newStudentId = $pdo->lastInsertId();

                // Auto-create ID Card Record
                $cardNumber = generateCardNumber('ADSSU', $student_id);
                $cardAY = $sys['academic_year'] ?? '2024-2025';
                $issueDate = date('Y-m-d');
                $validYears = (int)($sys['id_validity_years'] ?? 4);
                $expiryDate = date('Y-m-d', strtotime("+{$validYears} years"));

                $cardStmt = $pdo->prepare("
                    INSERT INTO id_cards 
                    (card_number, member_type, member_id, member_identifier, academic_year, issue_date, expiry_date, qr_token, status, printed_count, last_printed_at, issued_by)
                    VALUES (?, 'student', ?, ?, ?, ?, ?, ?, 'Active', 0, NULL, 'Office of the Registrar')
                ");
                $cardStmt->execute([$cardNumber, $newStudentId, $student_id, $cardAY, $issueDate, $expiryDate, $qrToken]);

                // Create student login account
                $studentUserPass = password_hash('student123', PASSWORD_DEFAULT);
                $userStmt = $pdo->prepare("
                    INSERT INTO users (username, password, full_name, email, role, related_id, status, profile_image)
                    VALUES (?, ?, ?, ?, 'student', ?, 'active', ?)
                ");
                $fullName = trim("{$first_name} {$middle_name} {$last_name} {$suffix}");
                $userStmt->execute([$student_id, $studentUserPass, $fullName, $email, $student_id, $photoName]);

                $curU = currentUser() ?? [];
                logActivity($pdo, $curU['id'] ?? null, $curU['username'] ?? 'admin', 'Student Enrolled', "Enrolled student {$student_id} ({$fullName}) and issued card {$cardNumber}");

                setFlash('success', "Student <strong>{$fullName}</strong> successfully registered! Digital ID card has been issued.");
                header("Location: " . BASE_URL . "admin/id_card_view.php?id={$newStudentId}&type=student");
                exit;
            }
        } catch (Exception $e) {
            $error = "Error adding student: " . $e->getMessage();
        }
    }
}

// Fetch Colleges and Courses
$colleges = $pdo->query("SELECT * FROM departments_colleges ORDER BY id ASC")->fetchAll();
$coursesStmt = $pdo->query("SELECT p.*, c.code AS college_code FROM courses_programs p JOIN departments_colleges c ON p.college_id = c.id ORDER BY p.college_id, p.id");
$coursesByCollege = [];
while ($row = $coursesStmt->fetch()) {
    $coursesByCollege[$row['college_id']][] = $row;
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
        <a href="<?= BASE_URL ?>admin/students.php" class="text-decoration-none text-muted small fw-semibold">
          <i class="fas fa-arrow-left me-1"></i> Back to Student Registry
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0">Register New Student</h3>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card card-adssu p-4 p-md-5">
      <form action="<?= BASE_URL ?>admin/student_add.php" method="POST" enctype="multipart/form-data">
        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">
          <i class="fas fa-user-circle me-2"></i> 1. Personal & Academic Identification
        </h5>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Student ID Number <span class="text-danger">*</span></label>
            <input type="text" name="student_id" class="form-control" placeholder="e.g. <?= date('Y') ?>-01099" value="<?= date('Y') . '-' . rand(10000, 99999) ?>" required>
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold text-muted text-uppercase">Campus Location <span class="text-danger">*</span></label>
            <input type="text" name="campus" class="form-control" value="Bunawan Main Campus" required>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">First Name <span class="text-danger">*</span></label>
            <input type="text" name="first_name" class="form-control" placeholder="First Name" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Middle Name</label>
            <input type="text" name="middle_name" class="form-control" placeholder="Middle Name">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Last Name <span class="text-danger">*</span></label>
            <input type="text" name="last_name" class="form-control" placeholder="Last Name" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Suffix</label>
            <input type="text" name="suffix" class="form-control" placeholder="Jr., III">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Gender <span class="text-danger">*</span></label>
            <select name="gender" class="form-select" required>
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Date of Birth <span class="text-danger">*</span></label>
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
              <option value="AB-">AB-</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Mobile <span class="text-danger">*</span></label>
            <input type="text" name="contact_no" class="form-control" placeholder="09191234567" required>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Email Address <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control" placeholder="student@student.adssu.edu.ph" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Home / Permanent Address <span class="text-danger">*</span></label>
            <input type="text" name="home_address" class="form-control" placeholder="Purok, Barangay, Municipality, Province" required>
          </div>

          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">College Department <span class="text-danger">*</span></label>
            <select name="college_id" id="collegeSelect" class="form-select" required onchange="updateCourses(this.value)">
              <option value="">Select College</option>
              <?php foreach ($colleges as $c): ?>
                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">Degree Program / Course <span class="text-danger">*</span></label>
            <select name="course_id" id="courseSelect" class="form-select" required>
              <option value="">Select College First</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Year Level <span class="text-danger">*</span></label>
            <select name="year_level" class="form-select" required>
              <option value="1st Year">1st Year</option>
              <option value="2nd Year">2nd Year</option>
              <option value="3rd Year">3rd Year</option>
              <option value="4th Year">4th Year</option>
              <option value="Post-Graduate">Post-Graduate</option>
            </select>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">
          <i class="fas fa-heartbeat me-2"></i> 2. Emergency Contact Information
        </h5>
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Person Full Name <span class="text-danger">*</span></label>
            <input type="text" name="emergency_contact_person" class="form-control" placeholder="Parent or Guardian Name" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Mobile Number <span class="text-danger">*</span></label>
            <input type="text" name="emergency_contact_no" class="form-control" placeholder="09201234567" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Relationship</label>
            <input type="text" name="emergency_relationship" class="form-control" placeholder="Mother, Father, Guardian" value="Parent">
          </div>
          <div class="col-12">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Address</label>
            <input type="text" name="emergency_address" class="form-control" placeholder="Complete address of emergency contact">
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">
          <i class="fas fa-camera me-2"></i> 3. Photo & Digital Signature
        </h5>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">2x2 ID Photo</label>
            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
            <small class="text-muted">White or plain background formal photo.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Digital Signature (PNG with transparent background)</label>
            <input type="file" name="signature" class="form-control" accept="image/jpeg,image/png">
            <small class="text-muted">Student's digital signature for the front of the ID card.</small>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= BASE_URL ?>admin/students.php" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-adssu px-5 fw-bold shadow-sm">
            <i class="fas fa-save me-2"></i> Save & Generate Digital ID Card
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const coursesByCollege = <?= json_encode($coursesByCollege) ?>;

function updateCourses(collegeId) {
  const courseSelect = document.getElementById('courseSelect');
  courseSelect.innerHTML = '';
  
  const courses = coursesByCollege[collegeId] || [];
  if (courses.length === 0) {
    courseSelect.innerHTML = '<option value="">No courses available</option>';
    return;
  }
  
  courses.forEach(c => {
    const opt = document.createElement('option');
    opt.value = c.id;
    opt.textContent = `${c.code} - ${c.name}`;
    courseSelect.appendChild(opt);
  });
}

document.addEventListener('DOMContentLoaded', () => {
  const colSelect = document.getElementById('collegeSelect');
  if (colSelect && colSelect.value) {
    updateCourses(colSelect.value);
  }
});
</script>
</body>
</html>
