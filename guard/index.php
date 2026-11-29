<?php
$pageTitle = "Security Guard Gate Kiosk - ADSSU";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireGuard();

$sys = getSystemSettings($pdo);
$guard = currentUser() ?? [];

$checkpoint = clean($_POST['checkpoint'] ?? $_GET['checkpoint'] ?? 'Main Gate');
$scanInput  = extractVerificationQuery($_POST['scan_input'] ?? $_GET['scan_input'] ?? '');

$scanResult = null;
$scanStatus = null;
$scanMessage = '';

if (!empty($scanInput)) {
    // 1. Search Student
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            c.code AS college_code, c.name AS college_name,
            p.code AS program_code, p.name AS program_name,
            ic.card_number, ic.status AS card_status, ic.expiry_date
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
        WHERE s.student_id = ? OR s.qr_token = ? OR s.barcode = ? OR ic.card_number = ? OR ic.qr_token = ?
        LIMIT 1
    ");
    $stmt->execute([$scanInput, $scanInput, $scanInput, $scanInput, $scanInput]);
    $student = $stmt->fetch();

    if ($student) {
        $photoSrc = BASE_URL . 'assets/images/sample_id_avatar.svg';
        if (!empty($student['google_avatar_url'])) {
            $photoSrc = $student['google_avatar_url'];
        } elseif (!empty($student['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $student['photo'])) {
            $photoSrc = BASE_URL . 'uploads/photos/' . $student['photo'];
        }
        $scanResult = [
            'type' => 'Student',
            'id' => $student['student_id'],
            'student_no' => 'Student No. ' . $student['student_id'],
            'name' => formatAdssuCardName($student['last_name'] ?? '', $student['first_name'] ?? '', $student['middle_name'] ?? '', $student['suffix'] ?? ''),
            'dept' => ($student['program_name'] ?? 'Student') . ' (' . ($student['year_level'] ?? '') . ')',
            'college' => $student['college_name'] ?? 'ADSSU',
            'photo' => $photoSrc,
            'blood' => $student['blood_type'],
            'contact' => $student['contact_no'],
            'emergency' => ($student['emergency_contact_person'] ?? '') . ' (' . ($student['emergency_contact_no'] ?? '') . ')'
        ];

        if ($student['status'] === 'Pending' || ($student['card_status'] ?? '') === 'Pending') {
            $scanStatus = 'Pending';
            $scanMessage = 'REGISTRATION UNDER REVIEW - PENDING APPROVAL. Gate access is not permitted until registration is approved by the registrar.';
        } elseif ($student['status'] === 'Suspended') {
            $scanStatus = 'Suspended';
            $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: Student privileges are suspended by OSA.';
        } elseif ($student['card_status'] === 'Lost' || $student['card_status'] === 'Revoked') {
            $scanStatus = 'Revoked';
            $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: Card reported LOST or REVOKED.';
        } elseif (!empty($student['expiry_date']) && $student['expiry_date'] < date('Y-m-d')) {
            $scanStatus = 'Expired';
            $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: ID card expired. Renewal required.';
        } elseif ($student['status'] === 'Active') {
            $scanStatus = 'Valid';
            $scanMessage = 'VERIFIED ADSSUNIAN - ACCESS GRANTED. You may now proceed through ' . $checkpoint . '.';
        } else {
            $scanStatus = 'Invalid';
            $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: Student status is ' . $student['status'];
        }

        logVerification($pdo, $student['student_id'], $scanResult['name'], 'Student', 'QR_Camera_Scan', $checkpoint, $scanStatus, $guard['full_name'] ?? 'Guard Officer', $scanMessage);

    } else {
        // 2. Search Faculty
        $stmtFac = $pdo->prepare("
            SELECT 
                f.*,
                ic.card_number, ic.status AS card_status, ic.expiry_date
            FROM faculty_staff f
            LEFT JOIN id_cards ic ON ic.member_identifier = f.employee_id
            WHERE f.employee_id = ? OR f.qr_token = ? OR ic.card_number = ? OR ic.qr_token = ?
            LIMIT 1
        ");
        $stmtFac->execute([$scanInput, $scanInput, $scanInput, $scanInput]);
        $fac = $stmtFac->fetch();

        if ($fac) {
            $photoSrc = BASE_URL . 'assets/images/sample_id_avatar.svg';
            if (!empty($fac['google_avatar_url'])) {
                $photoSrc = $fac['google_avatar_url'];
            } elseif (!empty($fac['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $fac['photo'])) {
                $photoSrc = BASE_URL . 'uploads/photos/' . $fac['photo'];
            }
            $scanResult = [
                'type' => $fac['role_type'] ?? 'Faculty/Staff',
                'id' => $fac['employee_id'],
                'student_no' => 'Employee No. ' . $fac['employee_id'],
                'name' => formatAdssuCardName($fac['last_name'] ?? '', $fac['first_name'] ?? '', $fac['middle_name'] ?? '', $fac['suffix'] ?? ''),
                'dept' => $fac['designation'],
                'college' => $fac['department'],
                'photo' => $photoSrc,
                'blood' => $fac['blood_type'],
                'contact' => $fac['contact_no'],
                'emergency' => ($fac['emergency_contact_person'] ?? '') . ' (' . ($fac['emergency_contact_no'] ?? '') . ')'
            ];

            if ($fac['status'] === 'Pending' || ($fac['card_status'] ?? '') === 'Pending') {
                $scanStatus = 'Pending';
                $scanMessage = 'REGISTRATION UNDER REVIEW - PENDING APPROVAL. Gate access is held until approved by the registrar.';
            } elseif ($fac['status'] !== 'Active') {
                $scanStatus = 'Revoked';
                $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: Personnel status is ' . $fac['status'];
            } elseif ($fac['card_status'] === 'Lost' || $fac['card_status'] === 'Revoked') {
                $scanStatus = 'Revoked';
                $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. DENIED: Card reported LOST.';
            } else {
                $scanStatus = 'Valid';
                $scanMessage = 'VERIFIED ADSSUNIAN - ACCESS GRANTED. You may now proceed through ' . $checkpoint . '.';
            }

            logVerification($pdo, $fac['employee_id'], $scanResult['name'], 'Faculty', 'QR_Camera_Scan', $checkpoint, $scanStatus, $guard['full_name'] ?? 'Guard Officer', $scanMessage);
        } else {
            // 3. Search Pending Requests
            $stmtReq = $pdo->prepare("
                SELECT * FROM id_requests 
                WHERE (id_number = ? OR tracking_number = ?) 
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmtReq->execute([$scanInput, $scanInput]);
            $pendingReq = $stmtReq->fetch();

            if ($pendingReq && in_array($pendingReq['status'], ['Pending', 'Under Review'])) {
                $photoSrc = BASE_URL . 'assets/images/sample_id_avatar.svg';
                if (!empty($pendingReq['photo_file']) && file_exists(__DIR__ . '/../uploads/photos/' . $pendingReq['photo_file'])) {
                    $photoSrc = BASE_URL . 'uploads/photos/' . $pendingReq['photo_file'];
                }
                $scanResult = [
                    'type' => $pendingReq['applicant_type'] . ' (Pending Review)',
                    'id' => $pendingReq['id_number'],
                    'student_no' => 'Applicant ID ' . $pendingReq['id_number'],
                    'name' => formatAdssuCardName($pendingReq['full_name'] ?? ''),
                    'dept' => $pendingReq['course_or_position'],
                    'college' => $pendingReq['college_or_dept'],
                    'photo' => $photoSrc,
                    'blood' => 'N/A',
                    'contact' => 'Pending Verification',
                    'emergency' => 'Pending Verification'
                ];
                $scanStatus = 'Pending';
                $scanMessage = 'REGISTRATION UNDER REVIEW - PENDING APPROVAL. Gate access is held pending registrar approval (Ref: ' . $pendingReq['tracking_number'] . ').';
                logVerification($pdo, $pendingReq['id_number'], $pendingReq['full_name'], $pendingReq['applicant_type'], 'QR_Camera_Scan', $checkpoint, 'Pending', $guard['full_name'] ?? 'Guard Officer', $scanMessage);
            } else {
                $scanStatus = 'Invalid';
                $scanMessage = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: This ID is not registered in the ADSSU Digital Identity Registry. This ID needs to be registered before campus entrance is permitted.';
                logVerification($pdo, $scanInput, 'Unknown', 'Unknown', 'Barcode_Scan', $checkpoint, 'Invalid', $guard['full_name'] ?? 'Guard Officer', 'No match found');
            }
        }
    }
}

// Fetch today's gate verification stream
$recentGateLogs = $pdo->query("
    SELECT * FROM verification_logs 
    ORDER BY scanned_at DESC 
    LIMIT 10
")->fetchAll();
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
  <script src="<?= BASE_URL ?>assets/js/adssu_scanner.js"></script>
  <style>
    .kiosk-pass {
      background: linear-gradient(135deg, #059669 0%, #047857 100%);
      color: white;
    }
    .kiosk-pending {
      background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
      color: white;
    }
    .kiosk-fail {
      background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
      color: white;
    }
  </style>
</head>
<body class="bg-dark text-white">

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content bg-dark text-white p-3 p-lg-4">

    <!-- Kiosk Top Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-3 mb-4 rounded-4 bg-black border border-secondary border-opacity-50">
      <div class="d-flex align-items-center gap-3">
        <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="44" height="44" class="rounded-circle bg-white p-1 shadow" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
        <div>
          <h5 class="mb-0 fw-bold text-white fs-6 fs-md-5">ADSSU CAMPUS SECURITY CHECKPOINT KIOSK</h5>
          <small class="text-warning text-uppercase fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.8px;">Agusan del Sur State University &bull; Gate Access Verification</small>
        </div>
      </div>

      <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none d-sm-block">
          <div class="fw-bold small text-white"><?= htmlspecialchars((string)($guard['full_name'] ?? 'Guard Officer')) ?></div>
          <small class="text-success"><i class="fas fa-shield-alt me-1"></i> Officer on Duty</small>
        </div>
        <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-light btn-sm">Exit Kiosk</a>
      </div>
    </div>

    <div class="container-fluid px-0">
  <div class="row g-4">

    <!-- Left Column: Scanner & Input -->
    <div class="col-lg-7">
      <div class="card bg-secondary bg-opacity-10 border-secondary border-opacity-50 p-3 p-md-4 rounded-4 mb-4">
        
        <!-- Checkpoint Selector (The 3 Designated Campus Gates) -->
        <form action="<?= BASE_URL ?>guard/index.php" method="POST" id="scanForm">
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
              <label for="checkpointSelect" class="form-label small text-uppercase text-warning fw-bold mb-0">
                <i class="fas fa-map-marker-alt me-1"></i> Active Checkpoint Gate:
              </label>
              <select name="checkpoint" class="form-select form-select-sm bg-dark text-white border-secondary w-auto" id="checkpointSelect">
                <option value="Main Gate" <?= $checkpoint === 'Main Gate' ? 'selected' : '' ?>>Main Gate</option>
                <option value="CEIT Building Gate" <?= $checkpoint === 'CEIT Building Gate' ? 'selected' : '' ?>>CEIT Building Gate</option>
                <option value="RIDE Gate (ICT Building)" <?= $checkpoint === 'RIDE Gate (ICT Building)' ? 'selected' : '' ?>>RIDE Gate (ICT Building)</option>
              </select>
            </div>
          </div>

          <!-- Camera Controls (Equal-Sized Paired Controls matching scan.php) -->
          <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 px-1">
            <div class="d-flex align-items-center gap-2">
              <span class="camera-live-dot"></span>
              <span class="fw-bold text-white font-monospace small letter-spacing-1">GUARD OPTICAL SCANNER</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <button type="button" id="btn-start-camera" class="btn btn-adssu btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" onclick="startGuardCamera()" title="Start Live Camera">
                <i class="fas fa-play"></i> <span>Start</span>
              </button>
              <button type="button" id="btn-stop-camera" class="btn btn-outline-danger btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" disabled onclick="stopGuardCamera()" title="Stop Live Camera">
                <i class="fas fa-stop"></i> <span>Stop</span>
              </button>
              <button type="button" id="btn-flip-camera" class="btn btn-outline-success btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" onclick="flipGuardFacingMode()" title="Flip Front / Back Camera" style="display: none;">
                <i class="fas fa-camera-rotate"></i> <span>Flip</span>
              </button>
              <button type="button" id="btn-toggle-torch" class="btn btn-outline-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-warning" onclick="toggleGuardTorch()" title="Flashlight" style="display: none;">
                <i class="fas fa-bolt text-warning"></i> <span>Flash</span>
              </button>
              <button type="button" id="btn-toggle-sound" class="btn btn-outline-secondary btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5" onclick="toggleGuardSound()" title="Toggle Audio Sound">
                <i class="fas fa-volume-up text-success" id="sound-icon"></i> <span id="sound-label">Audio</span>
              </button>
            </div>
          </div>

          <!-- Scan Mode Selector -->
          <div class="d-flex align-items-center justify-content-center flex-wrap gap-1.5 mb-2">
            <div class="btn-group btn-group-sm shadow-sm" role="group" aria-label="Guard Scanner Mode">
              <button type="button" class="btn btn-success fw-bold px-2.5 active" id="guard-mode-auto" onclick="setGuardScanMode('auto')">
                <i class="fas fa-wand-magic-sparkles me-1"></i> Auto
              </button>
              <button type="button" class="btn btn-outline-success fw-bold px-2.5 text-white" id="guard-mode-qr" onclick="setGuardScanMode('qr')">
                <i class="fas fa-qrcode me-1"></i> QR (Back)
              </button>
              <button type="button" class="btn btn-outline-success fw-bold px-2.5 text-white" id="guard-mode-ocr" onclick="setGuardScanMode('ocr')">
                <i class="fas fa-id-badge me-1"></i> ID No. (Front)
              </button>
            </div>
            <button type="button" class="btn btn-outline-warning btn-sm fw-bold px-2.5" onclick="triggerGuardSharpCapture()" title="Capture Crisp Frame & Scan">
              <i class="fas fa-camera me-1"></i> Capture
            </button>
            <button type="button" class="btn btn-outline-light btn-sm fw-bold px-2.5" onclick="document.getElementById('guard-file-input').click()" title="Scan Image / Screenshot">
              <i class="fas fa-image me-1"></i> Image
            </button>
          </div>

          <!-- Real Camera Viewport Card (Precision Centered on All Devices) -->
          <div class="camera-live-wrapper position-relative overflow-hidden mb-3" onclick="refocusGuardCamera()" title="Tap to Refocus">
            <!-- REAL-TIME NATIVE CAMERA VIDEO STREAM -->
            <video id="guard-scanner-video" autoplay playsinline muted class="camera-video-stream"></video>

            <!-- FROZEN CRISP CAPTURE CANVAS -->
            <canvas id="guard-freeze-canvas" class="camera-freeze-canvas"></canvas>

            <!-- Hidden High-Res Canvas for Code & OCR Extraction -->
            <canvas id="guard-analysis-canvas" style="display: none;"></canvas>

            <!-- CAPTURE FLASH PULSE OVERLAY -->
            <div id="camera-capture-flash" class="camera-capture-flash"></div>

            <!-- Sharpness / Anti-Blur HUD Badge -->
            <div class="position-absolute top-0 start-0 m-2" style="z-index: 24;">
              <span id="guard-sharpness-badge" class="badge bg-dark bg-opacity-75 text-white font-monospace" style="font-size: 0.68rem;">
                <i class="fas fa-crosshairs me-1"></i> INITIALIZING...
              </span>
            </div>

            <!-- Real-Time Guide Notice -->
            <div id="hud-live-notice" class="position-absolute top-0 start-50 translate-middle-x mt-4" style="display: none; z-index: 25; transition: all 0.3s ease;">
              <span class="badge bg-danger shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-light border-opacity-25" id="hud-notice-text" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                <i class="fas fa-times-circle me-1"></i> UNVERIFIED ID &bull; KEEP SCANNING...
              </span>
            </div>

            <!-- Optical Targeting Reticle & Continuous Up-to-Down Scanning Laser Guide -->
            <div id="reticle-box" class="reticle-box">
              <div class="reticle-corner reticle-tl"></div>
              <div class="reticle-corner reticle-tr"></div>
              <div class="reticle-corner reticle-bl"></div>
              <div class="reticle-corner reticle-br"></div>
              <div class="radar-sweep-ring"></div>
              <div class="reticle-center-crosshair"></div>
              <div class="camera-laser-curtain"></div>
              <div id="laser-line" class="camera-laser-line"></div>
            </div>
          </div>

          <!-- Hidden camera devices select & file input -->
          <select id="camera-select" class="d-none" onchange="switchGuardCamera()"></select>
          <input type="file" id="guard-file-input" accept="image/*" class="d-none">

          <!-- Fast Barcode / ID Input -->
          <div class="mb-2">
            <label class="form-label text-white small fw-bold text-uppercase mb-1">
              <i class="fas fa-barcode me-1 text-success"></i> Barcode Gun Scanner / ID Number Input:
            </label>
            <div class="input-group input-group-lg">
              <span class="input-group-text bg-dark text-warning border-secondary"><i class="fas fa-qrcode fs-4"></i></span>
              <input type="text" name="scan_input" id="scan_input" class="form-control bg-black text-warning font-monospace fs-4 border-secondary" placeholder="Scan barcode gun or enter Student ID..." value="" autocomplete="off">
              <button class="btn btn-adssu px-4 fw-bold" type="submit">CHECK</button>
            </div>
            <small class="text-white-50">Tip: USB Barcode scanners automatically press Enter upon trigger.</small>
          </div>
        </form>
      </div>

      <!-- Decision Result Screen -->
      <?php if (!empty($scanInput)): ?>
        <?php
          if ($scanStatus === 'Valid') {
              $cardClass = 'kiosk-pass';
              $titleText = 'VERIFIED ADSSUNIAN - ACCESS GRANTED';
              $iconClass = 'fa-check-circle';
          } elseif ($scanStatus === 'Pending') {
              $cardClass = 'kiosk-pending';
              $titleText = 'REGISTRATION UNDER REVIEW - ACCESS HOLD';
              $iconClass = 'fa-hourglass-half';
          } else {
              $cardClass = 'kiosk-fail';
              $titleText = 'THIS ID IS NOT A VERIFIED ADSSUNIAN';
              $iconClass = 'fa-times-circle';
          }
        ?>
        <div class="card <?= $cardClass ?> border-0 rounded-4 shadow-lg p-4 text-center">
          <div class="d-flex align-items-center justify-content-center gap-3 mb-2">
            <i class="fas <?= $iconClass ?> fa-4x text-white"></i>
            <div class="text-start">
              <h2 class="display-6 fw-bold mb-0 text-white">
                <?= $titleText ?>
              </h2>
              <p class="mb-0 text-white fw-semibold small text-uppercase" style="letter-spacing: 0.5px;">
                <?= htmlspecialchars($scanMessage) ?>
              </p>
            </div>
          </div>

          <?php if ($scanResult): ?>
            <hr class="border-white border-opacity-50 my-3">
            <div class="row align-items-center text-start">
              <div class="col-sm-4 text-center">
                <img src="<?= htmlspecialchars($scanResult['photo']) ?>" width="130" height="130" class="rounded-circle border border-4 border-white object-fit-cover shadow" style="aspect-ratio: 1 / 1;" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                <div class="mt-2">
                  <span class="badge bg-black text-warning text-uppercase px-3 py-1"><?= htmlspecialchars($scanResult['type']) ?></span>
                </div>
              </div>
              <div class="col-sm-8 text-white">
                <small class="text-white-50 text-uppercase fw-bold" style="font-size: 0.68rem;">Complete Full Name</small>
                <h3 class="fw-bold mb-1"><?= htmlspecialchars($scanResult['name']) ?></h3>
                <h5 class="text-warning font-monospace mb-2"><i class="fas fa-hashtag me-1"></i><?= htmlspecialchars($scanResult['id']) ?></h5>
                <p class="mb-1"><i class="fas fa-graduation-cap me-2 text-warning"></i> <?= htmlspecialchars($scanResult['dept']) ?></p>
                <p class="mb-1"><i class="fas fa-university me-2 text-warning"></i> <?= htmlspecialchars($scanResult['college']) ?></p>
                <p class="mb-1"><i class="fas fa-tint me-2 text-warning"></i> Blood Type: <strong><?= htmlspecialchars($scanResult['blood'] ?? 'O+') ?></strong></p>
                <p class="mb-0 small"><i class="fas fa-phone-alt me-2 text-warning"></i> Emergency Contact: <?= htmlspecialchars($scanResult['emergency'] ?? 'N/A') ?></p>
              </div>
            </div>

            <!-- Action Buttons: Scan Next & Full Record -->
            <div class="d-flex align-items-center justify-content-center gap-2 gap-sm-3 mt-4">
              <a href="<?= BASE_URL ?>guard/index.php?checkpoint=<?= urlencode($checkpoint) ?>" class="btn btn-light text-dark fw-bold px-4 py-2.5 rounded-pill shadow d-flex align-items-center gap-2">
                <i class="fas fa-redo text-success"></i>
                <span>Scan Next ID</span>
              </a>
              <a href="<?= BASE_URL ?>verify.php?query=<?= urlencode($scanInput) ?>" target="_blank" class="btn btn-outline-light fw-bold px-4 py-2.5 rounded-pill shadow-sm d-flex align-items-center gap-2">
                <i class="fas fa-id-card"></i>
                <span>Full Record</span>
              </a>
            </div>

          <?php else: ?>
            <!-- UNREGISTERED ID ACTION -->
            <hr class="border-white border-opacity-50 my-3">
            <div class="text-center p-3 bg-black bg-opacity-25 rounded-3">
              <p class="small text-white mb-3">
                This ID (<strong><?= htmlspecialchars($scanInput) ?></strong>) needs to be registered with an official <strong>@adssu.edu.ph</strong> Google account before campus entrance can be granted.
              </p>
              <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="<?= BASE_URL ?>guard/index.php?checkpoint=<?= urlencode($checkpoint) ?>" class="btn btn-light text-dark fw-bold px-3 py-2 rounded-pill shadow d-flex align-items-center gap-2">
                  <i class="fas fa-redo text-success"></i> <span>Scan Next ID</span>
                </a>
                <a href="<?= BASE_URL ?>apply_id.php?id=<?= urlencode($scanInput) ?>" target="_blank" class="btn btn-warning fw-bold px-4 py-2 rounded-pill shadow">
                  <i class="fas fa-id-card-alt me-1"></i> Register This ID Now
                </a>
              </div>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="card bg-secondary bg-opacity-10 border-secondary border-opacity-25 rounded-4 p-4 text-center text-white-50">
          <i class="fas fa-id-badge fa-3x mb-2 text-secondary"></i>
          <h5 class="text-white mb-1">Awaiting ID Scan</h5>
          <p class="small mb-0">Present an ADSSU card to the optical camera scanner above or use a handheld barcode scanner.</p>
        </div>
      <?php endif; ?>

    </div>

    <!-- Right Column: Live Checkpoint Stream -->
    <div class="col-lg-5">
      <div class="card bg-secondary bg-opacity-10 border-secondary border-opacity-50 rounded-4 overflow-hidden">
        <div class="card-header bg-black py-3 d-flex justify-content-between align-items-center">
          <h6 class="fw-bold text-warning mb-0"><i class="fas fa-satellite-dish me-2"></i> Live Gate Stream</h6>
          <span class="badge bg-success bg-opacity-25 text-success border border-success">Online</span>
        </div>
        <div class="p-0">
          <ul class="list-group list-group-flush bg-transparent">
            <?php foreach ($recentGateLogs as $gl): ?>
              <li class="list-group-item bg-transparent text-white border-secondary border-opacity-25 py-2 px-3 small">
                <div class="d-flex justify-content-between align-items-center">
                  <div>
                    <strong class="text-white"><?= htmlspecialchars($gl['holder_name']) ?></strong>
                    <div class="font-monospace text-warning" style="font-size: 0.75rem;"><?= htmlspecialchars($gl['identifier']) ?></div>
                    <small class="text-white-50"><?= htmlspecialchars($gl['checkpoint']) ?></small>
                  </div>
                  <div class="text-end">
                    <?php
                    $badgeCol = 'bg-success';
                    if ($gl['verification_status'] === 'Pending') $badgeCol = 'bg-warning text-dark';
                    elseif ($gl['verification_status'] === 'Suspended') $badgeCol = 'bg-warning text-dark';
                    elseif ($gl['verification_status'] === 'Expired' || $gl['verification_status'] === 'Invalid' || $gl['verification_status'] === 'Revoked') $badgeCol = 'bg-danger';
                    ?>
                    <span class="badge <?= $badgeCol ?> text-uppercase"><?= htmlspecialchars($gl['verification_status']) ?></span>
                    <div class="text-white-50" style="font-size: 0.7rem;"><?= date('h:i:s A', strtotime($gl['scanned_at'])) ?></div>
                  </div>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>

  </div>
</div>
</main>
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
/**
 * Guard Kiosk Web Audio API sound feedback
 */
let soundEnabled = true;
let audioCtx = null;

function getAudioContext() {
  if (!audioCtx) {
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (AudioContext) audioCtx = new AudioContext();
  }
  if (audioCtx && audioCtx.state === 'suspended') {
    audioCtx.resume();
  }
  return audioCtx;
}

function playScannerBeep() {
  if (!soundEnabled) return;
  try {
    const ctx = getAudioContext();
    if (!ctx) return;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(2400, ctx.currentTime);
    osc.frequency.exponentialRampToValueAtTime(1600, ctx.currentTime + 0.08);
    gain.gain.setValueAtTime(0.3, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.08);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.08);
  } catch (e) {}
}

function playKioskSound(status) {
  if (!soundEnabled) return;
  try {
    const ctx = getAudioContext();
    if (!ctx) return;

    if (status === 'Valid') {
      // Entrance chime (dual-tone)
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(1318.51, ctx.currentTime);
      gain.gain.setValueAtTime(0.25, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.25);

      setTimeout(() => {
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(1760.00, ctx.currentTime);
        gain2.gain.setValueAtTime(0.3, ctx.currentTime);
        gain2.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);
        osc2.start();
        osc2.stop(ctx.currentTime + 0.4);
      }, 100);

    } else if (status === 'Pending') {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(750, ctx.currentTime);
      gain.gain.setValueAtTime(0.3, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.2);

    } else {
      // Error buzz
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sawtooth';
      osc.frequency.setValueAtTime(200, ctx.currentTime);
      gain.gain.setValueAtTime(0.35, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.35);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.35);
    }
  } catch(e) {}
}

function toggleGuardSound() {
  soundEnabled = !soundEnabled;
  const soundIcon = document.getElementById('sound-icon');
  const soundLabel = document.getElementById('sound-label');
  if (soundEnabled) {
    if (soundIcon) soundIcon.className = "fas fa-volume-up text-success";
    if (soundLabel) soundLabel.textContent = "Audio";
    playScannerBeep();
  } else {
    if (soundIcon) soundIcon.className = "fas fa-volume-mute text-danger";
    if (soundLabel) soundLabel.textContent = "Muted";
  }
}

<?php if (!empty($scanInput)): ?>
  window.addEventListener('DOMContentLoaded', () => {
    playKioskSound('<?= $scanStatus ?>');
  });
<?php endif; ?>

// Auto-focus input on click anywhere outside controls
document.addEventListener('click', (e) => {
  if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'SELECT' && e.target.tagName !== 'BUTTON' && !e.target.closest('button') && !e.target.closest('a')) {
    const input = document.getElementById('scan_input');
    if (input) input.focus();
  }
});

// Guard High-Res Optical Scanner Engine
let guardScanner = null;
let currentCameraDeviceId = null;
let guardNoticeTimer = null;

function showGuardNotice(text, level) {
  const notice = document.getElementById('hud-live-notice');
  const noticeText = document.getElementById('hud-notice-text');
  if (!notice || !noticeText) return;
  let cls = "badge bg-danger text-white shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-light border-opacity-25";
  if (level === 'info') cls = "badge bg-dark bg-opacity-90 text-info shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-info border-opacity-50";
  else if (level === 'warning') cls = "badge bg-warning text-dark shadow-lg px-3 py-1.5 text-uppercase font-monospace border border-dark border-opacity-25";
  noticeText.className = cls;
  noticeText.innerHTML = `<i class="fas fa-search me-1"></i> ${text}`;
  notice.style.display = 'block';
  clearTimeout(guardNoticeTimer);
  guardNoticeTimer = setTimeout(() => { notice.style.display = 'none'; }, 1600);
}

async function loadGuardCameraDevices() {
  const isMobile = /android|iphone|ipad|ipod/i.test(navigator.userAgent) || window.innerWidth < 992;
  const select = document.getElementById('camera-select');
  const flipBtn = document.getElementById('btn-flip-camera');
  if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;

  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const videoDevices = devices.filter(d => d.kind === 'videoinput');
    if (select) select.innerHTML = '';

    if (videoDevices.length > 0) {
      let backCamDevice = null;
      videoDevices.forEach((dev, idx) => {
        const opt = document.createElement('option');
        opt.value = dev.deviceId;
        opt.textContent = dev.label || `Camera ${idx + 1}`;
        if (select) select.appendChild(opt);
        if (/back|rear|environment/i.test(dev.label)) backCamDevice = dev;
      });

      if (isMobile) {
        currentCameraDeviceId = backCamDevice ? backCamDevice.deviceId : null;
        if (select && currentCameraDeviceId) select.value = currentCameraDeviceId;
      } else {
        currentCameraDeviceId = videoDevices[0].deviceId;
      }

      if (flipBtn && (isMobile || videoDevices.length > 1)) {
        flipBtn.style.display = 'inline-flex';
      }
    }
  } catch (err) {}
}

function startGuardCamera() {
  if (guardScanner) guardScanner.startCamera(currentCameraDeviceId);
}

function stopGuardCamera() {
  if (guardScanner) guardScanner.stopCamera();
}

async function flipGuardFacingMode() {
  if (!guardScanner) return;
  const mode = await guardScanner.flipCamera();
  const flipBtn = document.getElementById('btn-flip-camera');
  if (flipBtn) {
    flipBtn.classList.toggle('btn-success', mode === 'user');
    flipBtn.classList.toggle('btn-outline-success', mode !== 'user');
  }
}

function switchGuardCamera() {
  const select = document.getElementById('camera-select');
  if (select) currentCameraDeviceId = select.value;
  if (guardScanner && guardScanner.getIsStreaming()) {
    guardScanner.stopCamera();
    sessionStorage.setItem('guard_camera_active', 'true');
    setTimeout(() => startGuardCamera(), 150);
  }
}

async function toggleGuardTorch() {
  if (!guardScanner) return;
  const active = await guardScanner.toggleTorch();
  const torchBtn = document.getElementById('btn-toggle-torch');
  if (torchBtn) {
    torchBtn.className = active
      ? "btn btn-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-dark"
      : "btn btn-outline-warning btn-sm px-3 py-1.5 shadow-sm fw-bold d-inline-flex align-items-center gap-1.5 text-warning";
  }
}

function refocusGuardCamera() {
  if (guardScanner && guardScanner.getIsStreaming() && !guardScanner.getIsLocked()) {
    guardScanner.refocusCamera();
  }
}

function triggerGuardSharpCapture() {
  if (!guardScanner) return;
  playScannerBeep();
  guardScanner.captureAndScanNow();
}

function setGuardScanMode(mode) {
  if (!guardScanner) return;
  guardScanner.setMode(mode);
  ['auto', 'qr', 'ocr'].forEach((m) => {
    const btn = document.getElementById('guard-mode-' + m);
    if (btn) {
      btn.classList.toggle('btn-success', m === mode);
      btn.classList.toggle('active', m === mode);
      btn.classList.toggle('btn-outline-success', m !== mode);
      btn.classList.toggle('text-white', m !== mode);
    }
  });
  playScannerBeep();
}

function handleGuardCodeDetected(val) {
  if (guardScanner) guardScanner.setLocked(true);

  const reticle = document.getElementById('reticle-box');
  if (reticle) reticle.classList.add('state-capturing');

  if (navigator.vibrate) {
    try { navigator.vibrate([30, 50, 30]); } catch(e) {}
  }

  playScannerBeep();
  stopGuardCamera();
  sessionStorage.setItem('guard_camera_active', 'true');

  const scanInput = document.getElementById('scan_input');
  if (scanInput) scanInput.value = val;

  const form = document.getElementById('scanForm');
  if (form) form.submit();
}

async function handleGuardOcrCandidates(candidates, isManual) {
  if (!candidates || candidates.length === 0) return;

  // Match against registered IDs via verify_api.php before submitting Kiosk form
  const formData = new FormData();
  formData.append('candidates', JSON.stringify(candidates));
  try {
    const res = await fetch(`<?= BASE_URL ?>api/verify_api.php`, { method: 'POST', body: formData });
    const data = await res.json();
    if (data && (data.success || data.status === 'Pending' || data.status === 'Suspended' || data.status === 'Revoked' || data.status === 'Expired')) {
      handleGuardCodeDetected(data.matched_query || data.identifier || candidates[0]);
      return;
    }
    if (isManual) {
      handleGuardCodeDetected(candidates[0]);
      return;
    }
    showGuardNotice(`UNREGISTERED OCR (${candidates[0]}) &bull; RESCANNING`, 'warning');
  } catch (e) {
    if (isManual) handleGuardCodeDetected(candidates[0]);
  }

  if (guardScanner && !guardScanner.getIsLocked()) {
    setTimeout(() => {
      if (guardScanner && !guardScanner.getIsLocked()) guardScanner.unfreezeFrame();
    }, 800);
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  const fileInput = document.getElementById('guard-file-input');
  if (fileInput) {
    fileInput.addEventListener('change', (e) => {
      if (e.target.files.length > 0 && guardScanner) {
        guardScanner.scanImageFile(e.target.files[0]);
        e.target.value = '';
      }
    });
  }

  guardScanner = AdssuOpticalScanner.createScanner({
    videoEl: document.getElementById('guard-scanner-video'),
    analysisCanvas: document.getElementById('guard-analysis-canvas'),
    freezeCanvas: document.getElementById('guard-freeze-canvas'),
    reticleEl: document.getElementById('reticle-box'),
    sharpnessBadgeEl: document.getElementById('guard-sharpness-badge'),
    mode: 'auto',
    onCodeDetected: function (token) {
      handleGuardCodeDetected(token);
    },
    onOcrCandidates: function (candidates, isManual) {
      handleGuardOcrCandidates(candidates, isManual);
    },
    onStatusNotice: function (text, level) {
      showGuardNotice(text, level);
    },
    onFrameFrozen: function () {
      const flash = document.getElementById('camera-capture-flash');
      if (flash) {
        flash.classList.remove('active');
        void flash.offsetWidth;
        flash.classList.add('active');
      }
    },
    onCameraStarted: function (caps) {
      sessionStorage.setItem('guard_camera_active', 'true');
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      const torchBtn = document.getElementById('btn-toggle-torch');
      const flipBtn = document.getElementById('btn-flip-camera');
      if (startBtn) startBtn.disabled = true;
      if (stopBtn) stopBtn.disabled = false;
      if (torchBtn) torchBtn.style.display = caps.hasTorch ? 'inline-flex' : 'none';
      if (flipBtn) flipBtn.style.display = 'inline-flex';
    },
    onCameraStopped: function () {
      sessionStorage.removeItem('guard_camera_active');
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      if (startBtn) startBtn.disabled = false;
      if (stopBtn) stopBtn.disabled = true;
    },
    onCameraError: function (err) {
      console.warn("Camera start error:", err);
      const startBtn = document.getElementById('btn-start-camera');
      const stopBtn = document.getElementById('btn-stop-camera');
      if (startBtn) startBtn.disabled = false;
      if (stopBtn) stopBtn.disabled = true;
      showGuardNotice("CAMERA ACCESS NEEDED &bull; USE IMAGE OR BARCODE GUN", "warning");
    }
  });

  await loadGuardCameraDevices();

  // Auto-start camera if awaiting ID scan
  <?php if (empty($scanInput)): ?>
    startGuardCamera();
  <?php endif; ?>
});
</script>
</body>
</html>
