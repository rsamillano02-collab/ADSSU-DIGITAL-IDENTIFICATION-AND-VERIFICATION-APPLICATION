<?php
$pageTitle = "Request ID Replacement / Renewal";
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
    $request_type = clean($_POST['request_type'] ?? 'Replacement - Lost ID');
    $reason       = clean($_POST['reason'] ?? '');

    if (empty($reason)) {
        $error = "Please provide the reason for your request.";
    } else {
        try {
            $proofFileName = null;
            if (!empty($_FILES['proof_document']['name']) && $_FILES['proof_document']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['proof_document']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'])) {
                    $proofFileName = 'proof_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    move_uploaded_file($_FILES['proof_document']['tmp_name'], __DIR__ . '/../uploads/attachments/' . $proofFileName);
                }
            }

            $trackingNumber = 'REQ-' . date('Y') . '-' . rand(10000, 99999);
            $fullName = $student['first_name'] . ' ' . $student['last_name'];

            $ins = $pdo->prepare("
                INSERT INTO id_requests 
                (tracking_number, applicant_type, id_number, full_name, email, contact_no, college_or_dept, course_or_position, request_type, reason, photo_file, proof_document, status, created_at)
                VALUES (?, 'Student', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
            ");
            $ins->execute([
                $trackingNumber, $student['student_id'], $fullName, $student['email'], $student['contact_no'],
                $student['college_name'], $student['program_name'], $request_type, $reason,
                $student['photo'], $proofFileName
            ]);

            logActivity($pdo, $user['id'], $user['username'], 'ID Request Submitted', "Submitted {$request_type} with tracking {$trackingNumber}");
            setFlash('success', "Your ID application (Tracking: <strong>{$trackingNumber}</strong>) has been submitted to the Registrar.");
            header("Location: " . BASE_URL . "student/request.php");
            exit;
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch past requests by this student
$myRequests = $pdo->prepare("SELECT * FROM id_requests WHERE id_number = ? ORDER BY created_at DESC");
$myRequests->execute([$student['student_id']]);
$history = $myRequests->fetchAll();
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
    <div class="row g-4">
    
    <!-- Submission Form -->
    <div class="col-lg-6">
      <?= showFlash() ?>

      <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <div class="card card-adssu p-4 bg-white">
        <h5 class="fw-bold text-dark mb-1">Request ID Card Action</h5>
        <p class="text-muted small mb-3">Apply for a lost ID replacement, damaged card reprinting, or academic renewal.</p>

        <form action="<?= BASE_URL ?>student/request.php" method="POST" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label small text-muted text-uppercase fw-bold">Request Classification</label>
            <select name="request_type" class="form-select" required>
              <option value="Replacement - Lost ID">Replacement for Lost ID Card</option>
              <option value="Replacement - Damaged ID">Replacement for Damaged / Broken Card</option>
              <option value="Renewal">Renewal (Expired Period)</option>
              <option value="Data Correction">Correction of Information</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small text-muted text-uppercase fw-bold">Explanation / Justification <span class="text-danger">*</span></label>
            <textarea name="reason" class="form-control" rows="3" placeholder="Explain circumstances of loss or purpose of this request." required></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label small text-muted text-uppercase fw-bold">Attachment (Optional)</label>
            <input type="file" name="proof_document" class="form-control" accept="image/jpeg,image/png,application/pdf">
            <small class="text-muted" style="font-size: 0.72rem;">Upload Affidavit of Loss (for lost cards) or Certificate of Registration.</small>
          </div>

          <button type="submit" class="btn btn-adssu w-100 fw-bold py-2 shadow-sm">
            <i class="fas fa-paper-plane me-1"></i> Submit Request to Registrar
          </button>
        </form>
      </div>
    </div>

    <!-- My Request History -->
    <div class="col-lg-6">
      <div class="card card-adssu overflow-hidden bg-white">
        <div class="card-header bg-white py-3">
          <h6 class="fw-bold text-dark mb-0"><i class="fas fa-history me-2 text-success"></i> My Application History</h6>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Tracking No.</th>
                <th>Request Type</th>
                <th>Submitted</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($history)): ?>
                <?php foreach ($history as $h): ?>
                  <tr>
                    <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($h['tracking_number']) ?></td>
                    <td><?= htmlspecialchars($h['request_type']) ?></td>
                    <td><?= formatDate($h['created_at'], 'M d, Y') ?></td>
                    <td>
                      <?php
                      $b = 'bg-secondary';
                      if ($h['status'] === 'Pending') $b = 'bg-warning text-dark';
                      if ($h['status'] === 'Approved') $b = 'bg-info text-dark';
                      if ($h['status'] === 'Printing') $b = 'bg-primary';
                      if ($h['status'] === 'Ready for Pickup') $b = 'bg-success';
                      if ($h['status'] === 'Completed') $b = 'bg-success';
                      if ($h['status'] === 'Rejected') $b = 'bg-danger';
                      ?>
                      <span class="badge <?= $b ?>"><?= htmlspecialchars($h['status']) ?></span>
                    </td>
                  </tr>
                  <?php if (!empty($h['admin_remarks'])): ?>
                    <tr>
                      <td colspan="4" class="bg-light py-1 px-3 text-muted" style="font-size: 0.75rem;">
                        <i class="fas fa-comment-alt text-warning me-1"></i> <strong>Registrar:</strong> <?= htmlspecialchars($h['admin_remarks']) ?>
                      </td>
                    </tr>
                  <?php endif; ?>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="text-center py-4 text-muted">No request history found.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
