<?php
$pageTitle = "Digital ID Card Viewer";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$sys = getSystemSettings($pdo);

$type = clean($_GET['type'] ?? 'student');
$id   = (int)($_GET['id'] ?? 0);

$card = null;
$holder = null;

if ($type === 'student') {
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            c.code AS college_code, c.name AS college_name,
            p.code AS program_code, p.name AS program_name, p.major AS program_major,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date,
            ic.status AS card_status, ic.printed_count, ic.qr_token AS card_qr_token
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    $holder = $stmt->fetch();
} else {
    $stmt = $pdo->prepare("
        SELECT 
            f.*,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date,
            ic.status AS card_status, ic.printed_count, ic.qr_token AS card_qr_token
        FROM faculty_staff f
        LEFT JOIN id_cards ic ON ic.member_identifier = f.employee_id
        WHERE f.id = ?
    ");
    $stmt->execute([$id]);
    $holder = $stmt->fetch();
}

if (!$holder) {
    setFlash('danger', 'Card record not found.');
    header("Location: " . BASE_URL . "admin/id_cards.php");
    exit;
}

// Track print count increment on request
if (isset($_GET['printed'])) {
    $identifier = ($type === 'student') ? $holder['student_id'] : $holder['employee_id'];
    $pdo->prepare("UPDATE id_cards SET printed_count = printed_count + 1, last_printed_at = NOW() WHERE member_identifier = ?")
        ->execute([$identifier]);
}

$qrToken = $holder['card_qr_token'] ?? $holder['qr_token'];
$verificationUrl = BASE_URL . "verify.php?token=" . urlencode($qrToken);
$qrCodeImg = getQrCodeUrl($verificationUrl, 180);

$holderName = formatAdssuCardName($holder['last_name'] ?? '', $holder['first_name'] ?? '', $holder['middle_name'] ?? '', $holder['suffix'] ?? '');
$idNumber = ($type === 'student') ? $holder['student_id'] : $holder['employee_id'];
$idNumberDisplay = ($type === 'student') ? 'Student No. ' . $idNumber : 'Employee No. ' . $idNumber;
$photoPath = !empty($holder['google_avatar_url']) ? $holder['google_avatar_url'] : BASE_URL . "uploads/photos/" . (!empty($holder['photo']) ? $holder['photo'] : 'default_avatar.png');
$sigPath = !empty($holder['signature_image']) ? BASE_URL . "uploads/signatures/" . $holder['signature_image'] : BASE_URL . "assets/images/sample_signature.png";
$presSigPath = BASE_URL . "assets/images/president_sig.svg";
$releaseDateFormatted = formatAdssuReleaseDate($holder['release_date'] ?? $holder['issue_date'] ?? null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($holderName) ?> - Digital ID</title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/adssu_logo.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@300;400;500;600;700;800&family=Montserrat:wght@600;700;800;900&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/id_card.css">
</head>
<body class="bg-light">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content">
    
    <!-- Top Action Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
      <div>
        <a href="<?= BASE_URL ?>admin/id_cards.php" class="text-decoration-none text-muted small fw-semibold">
          <i class="fas fa-arrow-left me-1"></i> Back to Issued ID Cards
        </a>
        <h3 class="fw-bold text-dark mt-1 mb-0 fs-4 fs-md-3">Official Digital ID Card</h3>
        <p class="text-muted small mb-0">CR-80 Standard PVC Specification &bull; Agusan del Sur State University</p>
      </div>
      
      <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- View Mode Switcher -->
        <div class="btn-group btn-group-sm shadow-sm" role="group">
          <button type="button" class="btn btn-success fw-semibold active" id="btnViewCardOnly" onclick="toggleCardCaseMode(false)">
            <i class="fas fa-id-card me-1"></i> Clean PVC Card
          </button>
          <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnViewCase" onclick="toggleCardCaseMode(true)">
            <i class="fas fa-id-badge me-1"></i> Acrylic Badge Sleeve
          </button>
        </div>

        <button class="btn btn-adssu-gold btn-sm fw-bold px-3 shadow-sm" onclick="window.print()">
          <i class="fas fa-print me-1"></i> Print PVC Card
        </button>
        <a href="<?= $verificationUrl ?>" target="_blank" class="btn btn-outline-success btn-sm">
          <i class="fas fa-external-link-alt me-1"></i> Live Verification Link
        </a>
      </div>
    </div>

    <!-- Status & Tracking Pill -->
    <div class="mb-4 text-center no-print">
      <span class="badge-status <?= $holder['card_status'] === 'Active' ? 'badge-active' : 'badge-revoked' ?> px-3 py-1 fs-6">
        <i class="fas fa-circle me-1" style="font-size: 8px;"></i> <?= htmlspecialchars($holder['card_status'] ?? 'Active') ?> Card
      </span>
      <span class="badge bg-light text-muted border ms-2">Printed: <?= $holder['printed_count'] ?? 0 ?> times</span>
    </div>

    <!-- ================= SCREEN INTERACTIVE VIEW (EXACT SAME LAYOUT AS REGISTRATION PREVIEW) ================= -->
    <div class="screen-only-card-view">
      <div class="row justify-content-center g-4 mb-4">
        
        <!-- FRONT SIDE -->
        <div class="col-12 col-md-6 col-lg-5 text-center">
          <div class="fw-bold text-muted small text-uppercase mb-2 no-print">Front Side</div>
          
          <div class="id-case-wrapper d-inline-block" id="frontCaseWrapper">
            <div class="badge-holder-top d-none no-print" id="frontCaseTop">
              <div class="badge-holder-ring"></div>
              <div class="badge-holder-slot"></div>
            </div>

            <div class="id-card-side id-card-front mx-auto shadow" style="position: relative; width: 340px; height: 540px;">
              <!-- Top Stripes -->
              <div class="adssu-stripes-top">
                <div class="stripe-green"></div>
                <div class="stripe-gold"></div>
              </div>

              <!-- University Header with Seal & Small-Caps Serif -->
              <div class="real-id-front-header">
                <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" class="header-seal" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
                <div class="header-text-block">
                  <div class="univ-title-primary"><span class="title-cap">A</span>GUSAN <span class="title-cap">D</span>EL <span class="title-cap">S</span>UR</div>
                  <div class="univ-title-secondary"><span class="title-cap">S</span>TATE <span class="title-cap">U</span>NIVERSITY</div>
                </div>
              </div>

              <!-- Framed Portrait Photo -->
              <div class="real-id-photo-container">
                <img src="<?= $photoPath ?>" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
              </div>

              <!-- Holder Identity -->
              <div class="real-id-info-container">
                <div class="real-id-name"><?= htmlspecialchars($holderName) ?></div>
                <div class="real-id-number"><?= htmlspecialchars($idNumberDisplay) ?></div>
              </div>

              <!-- President Joy C. Capistrano Signatory -->
              <div class="real-id-president-section">
                <img src="<?= $presSigPath ?>" alt="President Signature" class="real-id-president-sig" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/president_sig.png'">
                <div class="real-id-president-name">JOY C. CAPISTRANO</div>
                <div class="real-id-president-title">University President</div>
              </div>

              <!-- Bottom Stripes -->
              <div class="adssu-stripes-bottom">
                <div class="stripe-gold"></div>
                <div class="stripe-green"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- BACK SIDE -->
        <div class="col-12 col-md-6 col-lg-5 text-center">
          <div class="fw-bold text-muted small text-uppercase mb-2 no-print">Back Side</div>

          <div class="id-case-wrapper d-inline-block" id="backCaseWrapper">
            <div class="badge-holder-top d-none no-print" id="backCaseTop">
              <div class="badge-holder-ring"></div>
              <div class="badge-holder-slot"></div>
            </div>

            <div class="id-card-side id-card-back mx-auto shadow" style="position: relative; width: 340px; height: 540px; transform: none;">
              <!-- Top Stripes -->
              <div class="adssu-stripes-top">
                <div class="stripe-green"></div>
                <div class="stripe-gold"></div>
              </div>

              <div class="real-id-back-content">
                <!-- Borderless QR Code -->
                <div class="real-id-back-qr-box" title="Scan to Verify ID">
                  <img src="<?= $qrCodeImg ?>" alt="Verification QR Code" class="real-id-back-qr-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_template_qr.svg'">
                </div>

                <!-- Emergency Contact Section -->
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

                <!-- Reminders -->
                <div class="real-id-reminders-box">
                  <div class="real-id-reminders-title">REMINDERS:</div>
                  <ul class="real-id-reminders-list">
                    <li>This card is non-transferable. If found, please return to Agusan del Sur State University, Bunawan, Agusan del Sur.</li>
                    <li>This certifies that the bearer, whose photo and signature appear on this card, is a bona fide student of the University.</li>
                    <li>This card must be surrendered upon graduation, withdrawal, or transfer to another institution.</li>
                  </ul>
                </div>

                <!-- Student Signature -->
                <div class="real-id-signature-container">
                  <img src="<?= $sigPath ?>" alt="Signature" class="real-id-signature-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_signature.png'">
                  <div class="real-id-signature-line"></div>
                  <div class="real-id-signature-label">SIGNATURE</div>
                </div>

                <!-- Validation Sticker Pill -->
                <div class="real-id-validation-pill">
                  VALIDATION STICKER
                </div>
              </div>

              <!-- Bottom Stripes -->
              <div class="adssu-stripes-bottom">
                <div class="stripe-gold"></div>
                <div class="stripe-green"></div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- ================= DEDICATED PRINT SHEET (EXACT 1:1 PHYSICAL CR-80 PVC SCALE: 54mm x 85.6mm) ================= -->
    <div class="print-only-sheet">
      <div class="print-card-sheet d-flex gap-4 justify-content-center">
        <!-- FRONT SLOT -->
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
              <img src="<?= $photoPath ?>" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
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

        <!-- BACK SLOT -->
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
                <img src="<?= $sigPath ?>" alt="Signature" class="real-id-signature-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_signature.png'">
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
    </div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle Clean PVC Card vs Acrylic Badge Sleeve
function toggleCardCaseMode(showCase) {
  const frontWrapper = document.getElementById('frontCaseWrapper');
  const backWrapper = document.getElementById('backCaseWrapper');
  const frontTop = document.getElementById('frontCaseTop');
  const backTop = document.getElementById('backCaseTop');
  const btnCardOnly = document.getElementById('btnViewCardOnly');
  const btnCase = document.getElementById('btnViewCase');

  if (showCase) {
    if (frontWrapper) frontWrapper.classList.add('badge-holder-case');
    if (backWrapper) backWrapper.classList.add('badge-holder-case');
    if (frontTop) frontTop.classList.remove('d-none');
    if (backTop) backTop.classList.remove('d-none');
    if (btnCardOnly) {
      btnCardOnly.classList.remove('btn-success', 'active');
      btnCardOnly.classList.add('btn-outline-secondary');
    }
    if (btnCase) {
      btnCase.classList.remove('btn-outline-secondary');
      btnCase.classList.add('btn-success', 'active');
    }
  } else {
    if (frontWrapper) frontWrapper.classList.remove('badge-holder-case');
    if (backWrapper) backWrapper.classList.remove('badge-holder-case');
    if (frontTop) frontTop.classList.add('d-none');
    if (backTop) backTop.classList.add('d-none');
    if (btnCardOnly) {
      btnCardOnly.classList.remove('btn-outline-secondary');
      btnCardOnly.classList.add('btn-success', 'active');
    }
    if (btnCase) {
      btnCase.classList.remove('btn-success', 'active');
      btnCase.classList.add('btn-outline-secondary');
    }
  }
}
</script>
</body>
</html>
