<?php
$pageTitle = "Student Portal - My Digital ID";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStudent();

$user = currentUser() ?? [];
$sys = getSystemSettings($pdo);

// Fetch full student record with college, program, and card info
$stmt = $pdo->prepare("
    SELECT 
        s.*,
        c.code AS college_code, c.name AS college_name,
        p.code AS program_code, p.name AS program_name,
        ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date,
        ic.status AS card_status, ic.qr_token AS card_qr_token
    FROM students s
    LEFT JOIN departments_colleges c ON s.college_id = c.id
    LEFT JOIN courses_programs p ON s.course_id = p.id
    LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
    WHERE s.student_id = ? OR s.email = ?
    LIMIT 1
");
$stmt->execute([$user['related_id'] ?? $user['username'] ?? '', $user['email'] ?? '']);
$student = $stmt->fetch();

if (!$student) {
    die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border-radius:8px;max-width:600px;margin:50px auto;text-align:center;'><h2>Profile Not Found</h2><p>Student profile not found in active registry. Please register your ID.</p><a href='" . BASE_URL . "apply_id.php' style='display:inline-block;padding:10px 20px;background:#064e3b;color:white;text-decoration:none;border-radius:6px;font-weight:bold;'>Register ID Now</a></div>");
}

$qrToken = $student['card_qr_token'] ?? $student['qr_token'];
$verificationUrl = BASE_URL . "verify.php?token=" . urlencode($qrToken);
$qrCodeImg = getQrCodeUrl($verificationUrl, 180);

$holderName = formatAdssuCardName($student['last_name'] ?? '', $student['first_name'] ?? '', $student['middle_name'] ?? '', $student['suffix'] ?? '');
$idNumber = $student['student_id'];
$idNumberDisplay = 'Student No. ' . $idNumber;
$photoPath = !empty($student['google_avatar_url']) ? $student['google_avatar_url'] : (BASE_URL . "uploads/photos/" . (!empty($student['photo']) ? $student['photo'] : 'default_avatar.png'));
$sigPath = !empty($student['signature_image']) ? BASE_URL . "uploads/signatures/" . $student['signature_image'] : BASE_URL . "assets/images/sample_signature.png";
$presSigPath = BASE_URL . "assets/images/president_sig.svg";
$releaseDateFormatted = formatAdssuReleaseDate($student['release_date'] ?? $student['issue_date'] ?? null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/icons/icon-192x192.png">
  <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/images/icons/apple-touch-icon.png">
  <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
  <meta name="theme-color" content="#064e3b">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="ADSSU Digital ID">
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
    <!-- Banner -->
    <div class="card card-adssu bg-white p-3 p-md-4 mb-3 mb-md-4 rounded-4 shadow-sm no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div class="d-flex align-items-center gap-3">
        <img src="<?= $photoPath ?>" alt="Photo" width="60" height="60" class="rounded-circle border border-2 border-success object-fit-cover" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
        <div>
          <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars($holderName) ?></h4>
          <span class="text-success font-monospace fw-bold"><?= htmlspecialchars($student['student_id']) ?></span> &bull; 
          <span class="text-muted small"><?= htmlspecialchars($student['program_name'] ?? 'Bona Fide Student') ?></span>
        </div>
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
          <i class="fas fa-print me-1"></i> Print / Save ID
        </button>
        <a href="<?= BASE_URL ?>student/request.php" class="btn btn-adssu btn-sm">
          <i class="fas fa-id-card-alt me-1"></i> Request Replacement
        </a>
      </div>
    </div>
  </div>

  <div class="mb-3 text-center no-print">
    <span class="badge-status <?= $student['card_status'] === 'Active' ? 'badge-active' : 'badge-revoked' ?> px-3 py-1 fs-6">
      <i class="fas fa-check-circle me-1"></i> <?= htmlspecialchars($student['card_status'] ?? 'Active') ?> Digital Credential
    </span>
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
              <img src="<?= $photoPath ?>" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
            </div>

            <!-- Holder Identity -->
            <div class="real-id-info-container">
              <div class="real-id-name"><?= htmlspecialchars($holderName) ?></div>
              <div class="real-id-number"><?= htmlspecialchars($idNumberDisplay) ?></div>
            </div>

            <!-- President Signature & Title -->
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
              <!-- Large QR Code -->
              <div class="real-id-back-qr-box" title="Scan to Verify ID">
                <img src="<?= $qrCodeImg ?>" alt="Verification QR Code" class="real-id-back-qr-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_template_qr.svg'">
              </div>

              <!-- Emergency Heading & Table -->
              <div class="real-id-emergency-title">IN CASE OF EMERGENCY, PLEASE CONTACT</div>
              <table class="real-id-emergency-table">
                <tr>
                  <td class="col-label">Name:</td>
                  <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_contact_person']) ? $student['emergency_contact_person'] : 'PARENT / GUARDIAN') ?></td>
                </tr>
                <tr>
                  <td class="col-label">Contact No:</td>
                  <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_contact_no']) ? $student['emergency_contact_no'] : '09XXXXXXXXX') ?></td>
                </tr>
                <tr>
                  <td class="col-label">Address:</td>
                  <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_address']) ? $student['emergency_address'] : 'SAN TEODORO, BUNAWAN, ADSSU') ?></td>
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
                <img src="<?= $sigPath ?>" alt="Student Signature" class="real-id-signature-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_signature.svg'">
                <div class="real-id-signature-line"></div>
                <div class="real-id-signature-label">SIGNATURE</div>
              </div>

              <!-- Validation Sticker Outline Pill -->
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

  <!-- ================= DEDICATED PRINT SHEET (EXACT 1:1 PHYSICAL PVC SCALE: 54mm x 85.6mm) ================= -->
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
                <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_contact_person']) ? $student['emergency_contact_person'] : 'PARENT / GUARDIAN') ?></td>
              </tr>
              <tr>
                <td class="col-label">Contact No:</td>
                <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_contact_no']) ? $student['emergency_contact_no'] : '09XXXXXXXXX') ?></td>
              </tr>
              <tr>
                <td class="col-label">Address:</td>
                <td class="col-val"><?= htmlspecialchars(!empty($student['emergency_address']) ? $student['emergency_address'] : 'SAN TEODORO, BUNAWAN, ADSSU') ?></td>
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
