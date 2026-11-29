<?php
$pageTitle = "Edit Student Record";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('danger', 'Student not found.');
    header("Location: " . BASE_URL . "admin/students.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name   = clean($_POST['first_name'] ?? '');
    $middle_name  = clean($_POST['middle_name'] ?? '');
    $last_name    = clean($_POST['last_name'] ?? '');
    $suffix       = clean($_POST['suffix'] ?? '');
    $gender       = clean($_POST['gender'] ?? 'Male');
    $birthdate    = clean($_POST['birthdate'] ?? '');
    $blood_type   = clean($_POST['blood_type'] ?? 'O+');
    $contact_no   = clean($_POST['contact_no'] ?? '');
    $email        = clean($_POST['email'] ?? '');
    $home_address = clean($_POST['home_address'] ?? '');
    $campus       = clean($_POST['campus'] ?? 'Bunawan Main Campus');
    $college_id   = (int)($_POST['college_id'] ?? 0);
    $course_id    = (int)($_POST['course_id'] ?? 0);
    $year_level   = clean($_POST['year_level'] ?? '1st Year');
    $status       = clean($_POST['status'] ?? 'Active');
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');
    $emergency_rel    = clean($_POST['emergency_relationship'] ?? 'Parent / Guardian');
    $emergency_addr   = clean($_POST['emergency_address'] ?? '');
    $release_date     = !empty($_POST['release_date']) ? clean($_POST['release_date']) : ($student['release_date'] ?? date('Y-m-d'));
    $google_avatar_url = trim($_POST['google_avatar_url'] ?? '');

    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "Please fill in all required fields.";
    } else {
        try {
            $photoName = $student['photo'];
            if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $photoName = 'std_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/../uploads/photos/' . $photoName);
                }
            }

            $sigName = $student['signature_image'];
            // Canvas Pad drawn signature
            if (!empty($_POST['signature_data']) && str_starts_with($_POST['signature_data'], 'data:image')) {
                $sigData = $_POST['signature_data'];
                $sigData = str_replace(['data:image/png;base64,', 'data:image/jpeg;base64,', ' '], ['', '', '+'], $sigData);
                $decoded = base64_decode($sigData);
                if ($decoded !== false && strlen($decoded) > 80) {
                    $sigName = 'sig_' . preg_replace('/[^a-zA-Z0-9]/', '_', $student['student_id']) . '_' . time() . '.png';
                    file_put_contents(__DIR__ . '/../uploads/signatures/' . $sigName, $decoded);
                }
            }
            // Or file upload signature
            if (!empty($_FILES['signature']['name']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $sigName = 'sig_' . preg_replace('/[^a-zA-Z0-9]/', '_', $student['student_id']) . '_' . time() . '.' . $ext;
                    move_uploaded_file($_FILES['signature']['tmp_name'], __DIR__ . '/../uploads/signatures/' . $sigName);
                }
            }

            $upd = $pdo->prepare("
                UPDATE students SET
                    first_name = ?, middle_name = ?, last_name = ?, suffix = ?, gender = ?,
                    birthdate = ?, blood_type = ?, contact_no = ?, email = ?, home_address = ?,
                    campus = ?, college_id = ?, course_id = ?, year_level = ?, status = ?,
                    emergency_contact_person = ?, emergency_contact_no = ?, emergency_relationship = ?,
                    emergency_address = ?, release_date = ?, google_avatar_url = ?, photo = ?, signature_image = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $upd->execute([
                $first_name, $middle_name, $last_name, $suffix, $gender,
                $birthdate, $blood_type, $contact_no, $email, $home_address,
                $campus, $college_id, $course_id, $year_level, $status,
                $emergency_person, $emergency_no, $emergency_rel, $emergency_addr,
                $release_date, $google_avatar_url, $photoName, $sigName, $id
            ]);

            // Synchronize status and release date with id_cards (auto-issue if not yet created)
            $cardStatus = ($status === 'Suspended') ? 'Revoked' : (($status === 'Active') ? 'Active' : 'Expired');
            $chkCard = $pdo->prepare("SELECT id FROM id_cards WHERE member_identifier = ?");
            $chkCard->execute([$student['student_id']]);
            if (!$chkCard->fetch()) {
                $cardNumber = generateCardNumber('ADSSU', $student['student_id']);
                $qrToken = !empty($student['qr_token']) ? $student['qr_token'] : generateToken('adssu_qr_');
                $cardAY = $sys['academic_year'] ?? '2024-2025';
                $validYears = (int)($sys['id_validity_years'] ?? 4);
                $expiryDate = date('Y-m-d', strtotime("+{$validYears} years"));
                $insCard = $pdo->prepare("
                    INSERT INTO id_cards 
                    (card_number, member_type, member_id, member_identifier, academic_year, issue_date, release_date, expiry_date, qr_token, status, printed_count, issued_by)
                    VALUES (?, 'student', ?, ?, ?, CURDATE(), ?, ?, ?, ?, 0, 'ADSSU Digital Registrar')
                ");
                $insCard->execute([$cardNumber, $student['id'], $student['student_id'], $cardAY, $release_date, $expiryDate, $qrToken, $cardStatus]);

                if (empty($student['qr_token'])) {
                    $pdo->prepare("UPDATE students SET qr_token = ? WHERE id = ?")->execute([$qrToken, $id]);
                }
            } else {
                $updCard = $pdo->prepare("UPDATE id_cards SET status = ?, release_date = ? WHERE member_identifier = ?");
                $updCard->execute([$cardStatus, $release_date, $student['student_id']]);
            }

            $curU = currentUser() ?? [];
            logActivity($pdo, $curU['id'] ?? null, $curU['username'] ?? 'admin', 'Student Updated', "Updated details and ID info for student {$student['student_id']}");

            setFlash('success', "Student record & official ID card details updated successfully.");
            header("Location: " . BASE_URL . "admin/students.php");
            exit;
        } catch (Exception $e) {
            $error = "Error updating student: " . $e->getMessage();
        }
    }
}

$colleges = $pdo->query("SELECT * FROM departments_colleges ORDER BY name ASC")->fetchAll();
$courses = $pdo->query("SELECT * FROM courses_programs ORDER BY name ASC")->fetchAll();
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
        <h3 class="fw-bold text-dark mt-1 mb-0">Edit Student Record: <span class="text-success"><?= htmlspecialchars($student['student_id']) ?></span></h3>
      </div>
      <div>
        <a href="<?= BASE_URL ?>admin/id_card_view.php?id=<?= $student['id'] ?>&type=student" class="btn btn-adssu-gold btn-sm">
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
      <form action="<?= BASE_URL ?>admin/student_edit.php?id=<?= $id ?>" method="POST" enctype="multipart/form-data">
        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">1. Academic & Personal Details</h5>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Student ID Number</label>
            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($student['student_id']) ?>" readonly>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">Campus Location</label>
            <input type="text" name="campus" class="form-control" value="<?= htmlspecialchars($student['campus']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Enrollment Status</label>
            <select name="status" class="form-select fw-bold">
              <option value="Active" <?= $student['status'] === 'Active' ? 'selected' : '' ?>>Active (Enrolled)</option>
              <option value="Suspended" <?= $student['status'] === 'Suspended' ? 'selected' : '' ?>>Suspended (Hold)</option>
              <option value="Graduated" <?= $student['status'] === 'Graduated' ? 'selected' : '' ?>>Graduated (Alumni)</option>
              <option value="Inactive" <?= $student['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive (LOA)</option>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">First Name</label>
            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($student['first_name']) ?>" required>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Middle Name</label>
            <input type="text" name="middle_name" class="form-control" value="<?= htmlspecialchars($student['middle_name']) ?>">
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Last Name</label>
            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($student['last_name']) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Suffix</label>
            <input type="text" name="suffix" class="form-control" value="<?= htmlspecialchars($student['suffix']) ?>">
          </div>

          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Gender</label>
            <select name="gender" class="form-select">
              <option value="Male" <?= $student['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
              <option value="Female" <?= $student['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
              <option value="Other" <?= $student['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label small fw-bold text-muted text-uppercase">Date of Birth</label>
            <input type="date" name="birthdate" class="form-control" value="<?= htmlspecialchars($student['birthdate']) ?>" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Blood Type</label>
            <select name="blood_type" class="form-select">
              <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $bt): ?>
                <option value="<?= $bt ?>" <?= $student['blood_type'] === $bt ? 'selected' : '' ?>><?= $bt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Mobile</label>
            <input type="text" name="contact_no" class="form-control" value="<?= htmlspecialchars($student['contact_no']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($student['email']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Home Address</label>
            <input type="text" name="home_address" class="form-control" value="<?= htmlspecialchars($student['home_address']) ?>" required>
          </div>

          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">College Department</label>
            <select name="college_id" class="form-select" required>
              <?php foreach ($colleges as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $student['college_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">Degree Program</label>
            <select name="course_id" class="form-select" required>
              <?php foreach ($courses as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $student['course_id'] == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['code'] . ' - ' . $p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small fw-bold text-muted text-uppercase">Year Level</label>
            <select name="year_level" class="form-select">
              <?php foreach (['1st Year', '2nd Year', '3rd Year', '4th Year', 'Post-Graduate'] as $yl): ?>
                <option value="<?= $yl ?>" <?= $student['year_level'] === $yl ? 'selected' : '' ?>><?= $yl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">2. Emergency Contact & ID Release Date (Back of Card)</h5>
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Parent / Guardian Name <span class="text-danger">*</span></label>
            <input type="text" name="emergency_contact_person" class="form-control" value="<?= htmlspecialchars($student['emergency_contact_person'] ?? '') ?>" placeholder="e.g. RUEL B. CULLANTES" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Contact No. <span class="text-danger">*</span></label>
            <input type="text" name="emergency_contact_no" class="form-control" value="<?= htmlspecialchars($student['emergency_contact_no'] ?? '') ?>" placeholder="e.g. 09489491190" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">ID Release Date <span class="text-danger">*</span></label>
            <input type="date" name="release_date" class="form-control" value="<?= htmlspecialchars($student['release_date'] ?? date('Y-m-d')) ?>" required>
            <small class="text-muted" style="font-size: 0.72rem;">Printed on back e.g., <?= formatAdssuReleaseDate($student['release_date'] ?? date('Y-m-d')) ?></small>
          </div>
          <div class="col-md-8">
            <label class="form-label small fw-bold text-muted text-uppercase">Emergency Complete Address / Location <span class="text-danger">*</span></label>
            <input type="text" name="emergency_address" class="form-control" value="<?= htmlspecialchars($student['emergency_address'] ?? '') ?>" placeholder="e.g. P-7, BINAHANAN SAN TEODORO BADS" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Relationship</label>
            <input type="text" name="emergency_relationship" class="form-control" value="<?= htmlspecialchars($student['emergency_relationship'] ?? 'Parent / Guardian') ?>">
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">3. ID Photo & Google Profile Selection</h5>
        <div class="row g-3 mb-4 align-items-center">
          <div class="col-md-3 text-center">
            <?php
            $photoPrev = !empty($student['google_avatar_url']) ? $student['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($student['photo']) ? $student['photo'] : 'default_avatar.png');
            ?>
            <img src="<?= htmlspecialchars($photoPrev) ?>" width="110" height="135" class="rounded border object-fit-cover shadow-sm mb-1" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
            <div class="small text-muted fw-bold">Current ID Photo</div>
          </div>
          <div class="col-md-5">
            <label class="form-label small fw-bold text-muted text-uppercase">Upload New ID Photo (2x2 Portrait)</label>
            <input type="file" name="photo" class="form-control mb-2" accept="image/jpeg,image/png,image/webp">
            <small class="text-muted d-block" style="font-size: 0.72rem;">Upload high-res JPG, PNG, or WEBP formal portrait photo.</small>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Google Profile Photo URL</label>
            <input type="text" name="google_avatar_url" class="form-control form-control-sm" value="<?= htmlspecialchars($student['google_avatar_url'] ?? '') ?>" placeholder="https://lh3.googleusercontent.com/...">
            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Or paste Google Workspace profile photo direct link.</small>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">4. Student Signature Submission & Digital Pad</h5>
        <div class="row g-3 mb-4">
          <div class="col-md-3 text-center">
            <div class="p-2 border rounded bg-white mb-1 d-flex align-items-center justify-content-center" style="height: 60px;">
              <?php if (!empty($student['signature_image'])): ?>
                <img src="<?= BASE_URL ?>uploads/signatures/<?= htmlspecialchars($student['signature_image']) ?>" height="45" style="max-width: 100%; object-fit: contain;" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_signature.png'">
              <?php else: ?>
                <span class="text-muted small">No signature yet</span>
              <?php endif; ?>
            </div>
            <div class="small text-muted fw-bold">Current Signature</div>
          </div>
          <div class="col-md-5">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="form-label small fw-bold text-muted text-uppercase mb-0">Draw Digital Signature</label>
              <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.7rem;" onclick="clearAdminSignaturePad()">
                <i class="fas fa-eraser me-1"></i> Clear Pad
              </button>
            </div>
            <div class="border rounded p-1 bg-white">
              <canvas id="adminSigCanvas" width="400" height="120" style="width: 100%; height: 80px; touch-action: none; cursor: crosshair; display: block;"></canvas>
            </div>
            <input type="hidden" name="signature_data" id="admin_signature_data" value="">
            <small class="text-muted" style="font-size: 0.7rem;">Sign above with mouse, stylus, or touch.</small>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Or Upload Signature Image</label>
            <input type="file" name="signature" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
            <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Upload scanned PNG/JPG transparent signature.</small>
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= BASE_URL ?>admin/students.php" class="btn btn-outline-secondary px-4">Cancel</a>
          <button type="submit" class="btn btn-adssu px-5 fw-bold shadow-sm">
            <i class="fas fa-save me-2"></i> Update Student Information
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
let aCanvas, aCtx, aDrawing = false;
document.addEventListener('DOMContentLoaded', () => {
  aCanvas = document.getElementById('adminSigCanvas');
  if (aCanvas) {
    aCtx = aCanvas.getContext('2d');
    const r = aCanvas.getBoundingClientRect();
    aCanvas.width = r.width * 2;
    aCanvas.height = r.height * 2;
    aCtx.scale(2, 2);
    aCtx.strokeStyle = '#0f172a';
    aCtx.lineWidth = 2.4;
    aCtx.lineCap = 'round';
    aCtx.lineJoin = 'round';

    function getP(e) {
      const cr = aCanvas.getBoundingClientRect();
      if (e.touches && e.touches.length > 0) {
        return { x: e.touches[0].clientX - cr.left, y: e.touches[0].clientY - cr.top };
      }
      return { x: e.clientX - cr.left, y: e.clientY - cr.top };
    }
    function startD(e) { aDrawing = true; const p = getP(e); aCtx.beginPath(); aCtx.moveTo(p.x, p.y); e.preventDefault(); }
    function moveD(e) { if (!aDrawing) return; const p = getP(e); aCtx.lineTo(p.x, p.y); aCtx.stroke(); e.preventDefault(); }
    function endD() {
      if (aDrawing) {
        aDrawing = false;
        document.getElementById('admin_signature_data').value = aCanvas.toDataURL('image/png');
      }
    }
    aCanvas.addEventListener('mousedown', startD);
    aCanvas.addEventListener('mousemove', moveD);
    window.addEventListener('mouseup', endD);
    aCanvas.addEventListener('touchstart', startD, { passive: false });
    aCanvas.addEventListener('touchmove', moveD, { passive: false });
    window.addEventListener('touchend', endD);
  }
});

function clearAdminSignaturePad() {
  if (aCanvas && aCtx) {
    aCtx.clearRect(0, 0, aCanvas.width, aCanvas.height);
    document.getElementById('admin_signature_data').value = '';
  }
}
</script>
</body>
</html>
