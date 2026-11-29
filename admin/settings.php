<?php
$pageTitle = "System Configuration & Settings";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$sys = getSystemSettings($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $system_title       = clean($_POST['system_title'] ?? '');
    $system_acronym     = clean($_POST['system_acronym'] ?? '');
    $university_name    = clean($_POST['university_name'] ?? '');
    $university_tagline = clean($_POST['university_tagline'] ?? '');
    $campus_main        = clean($_POST['campus_main'] ?? '');
    $contact_email      = clean($_POST['contact_email'] ?? '');
    $contact_phone      = clean($_POST['contact_phone'] ?? '');
    $academic_year      = clean($_POST['academic_year'] ?? '');
    $current_semester   = clean($_POST['current_semester'] ?? '');
    $president_name     = clean($_POST['president_name'] ?? '');
    $president_title    = clean($_POST['president_title'] ?? '');
    $id_validity_years  = (int)($_POST['id_validity_years'] ?? 4);

    try {
        // Handle President Signature
        $presSig = $sys['president_signature'];
        if (!empty($_FILES['president_signature']['name']) && $_FILES['president_signature']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['president_signature']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'svg', 'jpg'])) {
                $presSig = 'president_sig_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['president_signature']['tmp_name'], __DIR__ . '/../assets/images/' . $presSig);
            }
        }

        // Handle University Seal
        $univSeal = $sys['university_seal'];
        if (!empty($_FILES['university_seal']['name']) && $_FILES['university_seal']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['university_seal']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'svg', 'jpg'])) {
                $univSeal = 'adssu_seal_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['university_seal']['tmp_name'], __DIR__ . '/../assets/images/' . $univSeal);
            }
        }

        $upd = $pdo->prepare("
            UPDATE system_settings SET
                system_title = ?, system_acronym = ?, university_name = ?, university_tagline = ?,
                campus_main = ?, contact_email = ?, contact_phone = ?, academic_year = ?,
                current_semester = ?, president_name = ?, president_title = ?,
                president_signature = ?, university_seal = ?, id_validity_years = ?, updated_at = NOW()
            WHERE id = 1
        ");
        $upd->execute([
            $system_title, $system_acronym, $university_name, $university_tagline,
            $campus_main, $contact_email, $contact_phone, $academic_year,
            $current_semester, $president_name, $president_title,
            $presSig, $univSeal, $id_validity_years
        ]);

        $curU = currentUser() ?? [];
        logActivity($pdo, $curU['id'] ?? null, $curU['username'] ?? 'admin', 'System Settings Updated', "Updated university institutional parameters.");
        setFlash('success', "System settings successfully updated.");
        header("Location: " . BASE_URL . "admin/settings.php");
        exit;
    } catch (Exception $e) {
        $error = "Error updating settings: " . $e->getMessage();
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
    <?= showFlash() ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">System Settings & Institutional Info</h3>
        <p class="text-muted small mb-0">Configure university details, default academic year, and digital ID card signatories.</p>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="card card-adssu p-4 p-md-5">
      <form action="<?= BASE_URL ?>admin/settings.php" method="POST" enctype="multipart/form-data">
        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">1. Institution & Campus Details</h5>

        <div class="row g-3 mb-4">
          <div class="col-md-8">
            <label class="form-label small fw-bold text-muted text-uppercase">University Name</label>
            <input type="text" name="university_name" class="form-control" value="<?= htmlspecialchars($sys['university_name']) ?>" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">System Acronym</label>
            <input type="text" name="system_acronym" class="form-control" value="<?= htmlspecialchars($sys['system_acronym']) ?>" required>
          </div>

          <div class="col-12">
            <label class="form-label small fw-bold text-muted text-uppercase">University Tagline / Motto</label>
            <input type="text" name="university_tagline" class="form-control" value="<?= htmlspecialchars($sys['university_tagline']) ?>" required>
          </div>

          <div class="col-12">
            <label class="form-label small fw-bold text-muted text-uppercase">Main Campus Address</label>
            <input type="text" name="campus_main" class="form-control" value="<?= htmlspecialchars($sys['campus_main']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Official Contact Email</label>
            <input type="email" name="contact_email" class="form-control" value="<?= htmlspecialchars($sys['contact_email']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Contact Telephone / Mobile</label>
            <input type="text" name="contact_phone" class="form-control" value="<?= htmlspecialchars($sys['contact_phone']) ?>" required>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">2. Academic Period & ID Policies</h5>
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Current Academic Year</label>
            <input type="text" name="academic_year" class="form-control" value="<?= htmlspecialchars($sys['academic_year']) ?>" placeholder="2024-2025" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Current Semester</label>
            <input type="text" name="current_semester" class="form-control" value="<?= htmlspecialchars($sys['current_semester']) ?>" placeholder="1st Semester" required>
          </div>
          <div class="col-md-4">
            <label class="form-label small fw-bold text-muted text-uppercase">Card Default Validity (Years)</label>
            <input type="number" name="id_validity_years" class="form-control" value="<?= (int)($sys['id_validity_years']) ?>" min="1" max="10" required>
          </div>
        </div>

        <h5 class="fw-bold text-success border-bottom pb-2 mb-3">3. ID Card Signatory (University President)</h5>
        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">President Full Name</label>
            <input type="text" name="president_name" class="form-control" value="<?= htmlspecialchars($sys['president_name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Official Title / Designation</label>
            <input type="text" name="president_title" class="form-control" value="<?= htmlspecialchars($sys['president_title']) ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Update President Signature</label>
            <input type="file" name="president_signature" class="form-control" accept="image/png,image/svg+xml">
            <small class="text-muted">Appears on the back of all printed student and personnel ID cards.</small>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-bold text-muted text-uppercase">Update University Seal</label>
            <input type="file" name="university_seal" class="form-control" accept="image/png,image/svg+xml">
            <small class="text-muted">Official University crest.</small>
          </div>
        </div>

        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-adssu px-5 py-2 fw-bold shadow-sm">
            <i class="fas fa-save me-2"></i> Save System Configuration
          </button>
        </div>
      </form>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
