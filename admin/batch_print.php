<?php
$pageTitle = "Batch ID Card Generation & Print";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$sys = getSystemSettings($pdo);

$college_filter = trim($_GET['college'] ?? '');
$course_filter  = trim($_GET['course'] ?? '');
$year_filter    = trim($_GET['year'] ?? '');
$layout_mode    = trim($_GET['layout'] ?? 'both'); // 'both', 'front', 'back'

$selectedIds = $_POST['selected_ids'] ?? [];
$isPrinting = ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($selectedIds));

// If printing selected cards
$printStudents = [];
if ($isPrinting) {
    $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            c.name AS college_name, c.code AS college_code,
            p.name AS program_name, p.code AS program_code,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date, ic.qr_token AS card_qr_token
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
        WHERE s.id IN ($placeholders)
        ORDER BY s.last_name ASC
    ");
    $stmt->execute($selectedIds);
    $printStudents = $stmt->fetchAll();
} else {
    // Normal query for selection
    $query = "
        SELECT 
            s.*, 
            c.code AS college_code,
            p.code AS program_code
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        WHERE s.status = 'Active'
    ";
    $params = [];
    if (!empty($college_filter)) {
        $query .= " AND s.college_id = ?";
        $params[] = $college_filter;
    }
    if (!empty($course_filter)) {
        $query .= " AND s.course_id = ?";
        $params[] = $course_filter;
    }
    if (!empty($year_filter)) {
        $query .= " AND s.year_level = ?";
        $params[] = $year_filter;
    }
    $query .= " ORDER BY s.last_name ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $availableStudents = $stmt->fetchAll();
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@300;400;500;600;700;800&family=Montserrat:wght@600;700;800;900&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/id_card.css">
  <style>
    @media print {
      .batch-print-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 15mm;
        justify-content: flex-start;
      }
      .batch-item {
        page-break-inside: avoid;
        margin-bottom: 10mm;
      }
    }
  </style>
</head>
<body class="bg-light">

<?php if (!$isPrinting): ?>
  <?php include __DIR__ . '/../includes/navbar.php'; ?>

  <div class="app-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="app-content">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
          <h3 class="fw-bold text-dark mb-0">Batch Digital ID Generation & Print</h3>
          <p class="text-muted small mb-0">Bulk print official student ID cards for PVC card printers and lamination.</p>
        </div>
      </div>

      <!-- Filters -->
      <div class="card card-adssu p-3 mb-4">
        <form action="<?= BASE_URL ?>admin/batch_print.php" method="GET" class="row g-2 align-items-center">
          <div class="col-md-4">
            <select name="college" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">All Colleges</option>
              <?php foreach ($colleges as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $college_filter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <select name="course" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">All Degree Programs</option>
              <?php foreach ($courses as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $course_filter == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['code'] . ' - ' . $p['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3">
            <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">All Year Levels</option>
              <?php foreach (['1st Year', '2nd Year', '3rd Year', '4th Year'] as $yl): ?>
                <option value="<?= $yl ?>" <?= $year_filter === $yl ? 'selected' : '' ?>><?= $yl ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <a href="<?= BASE_URL ?>admin/batch_print.php" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
          </div>
        </form>
      </div>

      <!-- Selection Table & Form -->
      <form action="<?= BASE_URL ?>admin/batch_print.php" method="POST" target="_blank">
        <div class="card card-adssu overflow-hidden mb-4">
          <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="selectAll">
              <label class="form-check-label fw-bold text-dark small" for="selectAll">Select All Visible Students</label>
            </div>
            <button type="submit" class="btn btn-adssu-gold btn-sm px-4 fw-bold">
              <i class="fas fa-print me-1"></i> Generate Printable Sheet &rarr;
            </button>
          </div>

          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th width="40"></th>
                  <th>Student ID</th>
                  <th>Full Name</th>
                  <th>College</th>
                  <th>Program</th>
                  <th>Year Level</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($availableStudents)): ?>
                  <?php foreach ($availableStudents as $s): ?>
                    <tr>
                      <td>
                        <input type="checkbox" name="selected_ids[]" value="<?= $s['id'] ?>" class="form-check-input item-check">
                      </td>
                      <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($s['student_id']) ?></td>
                      <td class="fw-bold text-dark"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' ' . ($s['suffix'] ?? '')) ?></td>
                      <td><?= htmlspecialchars($s['college_code'] ?? 'N/A') ?></td>
                      <td><?= htmlspecialchars($s['program_code'] ?? 'N/A') ?></td>
                      <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($s['year_level']) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="text-center py-4 text-muted">No students found matching current filters.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </form>

    </main>
  </div>

  <script>
    document.getElementById('selectAll').addEventListener('change', function () {
      const checks = document.querySelectorAll('.item-check');
      checks.forEach(c => c.checked = this.checked);
    });
  </script>

<?php else: ?>
  <!-- PRINT SHEET VIEW -->
  <div class="p-3 bg-white no-print border-bottom shadow-sm d-flex justify-content-between align-items-center sticky-top">
    <div>
      <h5 class="fw-bold mb-0 text-success"><i class="fas fa-print me-2"></i> Batch Print Preview (<?= count($printStudents) ?> Cards)</h5>
      <small class="text-muted">Standard ISO/IEC 7810 ID-1 CR-80 PVC Dimension layout.</small>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-success fw-bold px-4" onclick="window.print()">
        <i class="fas fa-print me-1"></i> Print Now (Ctrl + P)
      </button>
      <button class="btn btn-outline-secondary" onclick="window.close()">Close Window</button>
    </div>
  </div>

  <div class="container-fluid p-4">
    <div class="batch-print-grid">
      <?php foreach ($printStudents as $holder): ?>
        <?php
        $holderName = formatAdssuCardName($holder['last_name'] ?? '', $holder['first_name'] ?? '', $holder['middle_name'] ?? '', $holder['suffix'] ?? '');
        $idNumber = $holder['student_id'];
        $idNumberDisplay = 'Student No. ' . $idNumber;
        $photoPath = !empty($holder['google_avatar_url']) ? $holder['google_avatar_url'] : BASE_URL . "uploads/photos/" . (!empty($holder['photo']) ? $holder['photo'] : 'default_avatar.png');
        $sigPath = !empty($holder['signature_image']) ? BASE_URL . "uploads/signatures/" . $holder['signature_image'] : BASE_URL . "assets/images/sample_id_signature.svg";
        $presSigPath = BASE_URL . "assets/images/president_sig.svg";
        $cardToken = !empty($holder['card_qr_token']) ? $holder['card_qr_token'] : (!empty($holder['qr_token']) ? $holder['qr_token'] : 'adssu_qr_' . md5($holder['student_id']));
        $verificationUrl = BASE_URL . "verify.php?token=" . urlencode($cardToken);
        $qrCodeImg = getQrCodeUrl($verificationUrl, 180);
        $releaseDateFormatted = formatAdssuReleaseDate($holder['release_date'] ?? $holder['issue_date'] ?? null);
        ?>
        <div class="batch-item d-flex gap-4 mb-4 justify-content-center print-card-sheet">
          <!-- FRONT SLOT (54mm x 85.6mm in Print, 340px x 540px on Screen) -->
          <div class="print-card-slot">
            <div class="id-card-side id-card-front">
              <div class="adssu-stripes-top">
                <div class="stripe-green"></div>
                <div class="stripe-gold"></div>
              </div>

              <div class="real-id-front-header">
                <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" class="header-seal" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
                <div class="header-text-block">
                  <div class="univ-title-primary"><span class="title-cap">A</span>GUSAN <span class="title-cap">D</span>EL <span class="title-cap">S</span>UR</div>
                  <div class="univ-title-secondary"><span class="title-cap">S</span>TATE <span class="title-cap">U</span>NIVERSITY</div>
                </div>
              </div>

              <div class="real-id-photo-container">
                <img src="<?= $photoPath ?>" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
              </div>

              <div class="real-id-info-container">
                <div class="real-id-name"><?= htmlspecialchars($holderName) ?></div>
                <div class="real-id-number"><?= htmlspecialchars($idNumberDisplay) ?></div>
              </div>

              <div class="real-id-president-section">
                <img src="<?= $presSigPath ?>" alt="President Signature" class="real-id-president-sig" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/president_sig.png'">
                <div class="real-id-president-name">JOY C. CAPISTRANO</div>
                <div class="real-id-president-title">University President</div>
              </div>

              <div class="adssu-stripes-bottom">
                <div class="stripe-gold"></div>
                <div class="stripe-green"></div>
              </div>
            </div>
          </div>

          <!-- BACK SLOT (54mm x 85.6mm in Print, 340px x 540px on Screen) -->
          <div class="print-card-slot">
            <div class="id-card-side id-card-back static-back">
              <div class="adssu-stripes-top">
                <div class="stripe-green"></div>
                <div class="stripe-gold"></div>
              </div>

              <div class="real-id-back-content">
                <div class="real-id-back-qr-box" title="Scan to Verify ID">
                  <img src="<?= $qrCodeImg ?>" alt="Verification QR Code" class="real-id-back-qr-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_template_qr.svg'">
                </div>

                <div class="real-id-emergency-title">IN CASE OF EMERGENCY, PLEASE CONTACT</div>
                <table class="real-id-emergency-table">
                  <tr>
                    <td class="col-label">Name:</td>
                    <td class="col-val"><?= htmlspecialchars(!empty($holder['emergency_contact_person']) ? $holder['emergency_contact_person'] : 'PARENT / GUARDIAN') ?></td>
                  </tr>
                  <tr>
                    <td class="col-label">Contact No:</td>
                    <td class="col-val"><?= htmlspecialchars(!empty($holder['emergency_contact_no']) ? $holder['emergency_contact_no'] : '09XXXXXXXXX') ?></td>
                  </tr>
                  <tr>
                    <td class="col-label">Address:</td>
                    <td class="col-val"><?= htmlspecialchars(!empty($holder['emergency_address']) ? $holder['emergency_address'] : 'SAN TEODORO, BUNAWAN, ADSSU') ?></td>
                  </tr>
                  <tr>
                    <td class="col-label">Release Date:</td>
                    <td class="col-val"><?= htmlspecialchars($releaseDateFormatted) ?></td>
                  </tr>
                </table>

                <div class="real-id-reminders-box">
                  <div class="real-id-reminders-title">REMINDERS:</div>
                  <ul class="real-id-reminders-list">
                    <li>This card is non-transferable. If found, please return to Agusan del Sur State University, Bunawan, Agusan del Sur.</li>
                    <li>This certifies that the bearer, whose photo and signature appear on this card, is a bona fide student of the University.</li>
                    <li>This card must be surrendered upon graduation, withdrawal, or transfer to another institution.</li>
                  </ul>
                </div>

                <div class="real-id-signature-container">
                  <img src="<?= $sigPath ?>" alt="Student Signature" class="real-id-signature-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_signature.svg'">
                  <div class="real-id-signature-line"></div>
                  <div class="real-id-signature-label">SIGNATURE</div>
                </div>

                <div class="real-id-validation-pill">
                  VALIDATION STICKER
                </div>
              </div>

              <div class="adssu-stripes-bottom">
                <div class="stripe-gold"></div>
                <div class="stripe-green"></div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
