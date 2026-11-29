<?php
$pageTitle = "Official ID Registration - ADSSU Portal";
require_once __DIR__ . '/includes/header.php';

$successData = null;
$error = '';
$prefillId = clean($_GET['id'] ?? '');

// Fetch colleges and courses for interactive chained selection
try {
    $colleges = $pdo->query("SELECT * FROM departments_colleges ORDER BY id ASC")->fetchAll();
    $coursesStmt = $pdo->query("SELECT p.*, c.code AS college_code FROM courses_programs p JOIN departments_colleges c ON p.college_id = c.id ORDER BY p.college_id, p.id");
    $coursesByCollege = [];
    while ($row = $coursesStmt->fetch()) {
        $coursesByCollege[$row['college_id']][] = $row;
    }
} catch (Exception $e) {
    $colleges = [];
    $coursesByCollege = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicant_type  = clean($_POST['applicant_type'] ?? 'Student');
    $id_number       = strtoupper(trim($_POST['id_number'] ?? ''));
    $first_name      = clean($_POST['first_name'] ?? '');
    $middle_name     = clean($_POST['middle_name'] ?? '');
    $last_name       = clean($_POST['last_name'] ?? '');
    $suffix          = clean($_POST['suffix'] ?? '');
    $full_name       = clean($_POST['full_name'] ?? '');
    $email           = strtolower(trim($_POST['email'] ?? ''));
    $contact_no      = clean($_POST['contact_no'] ?? '');
    $gender          = clean($_POST['gender'] ?? 'Male');
    $birthdate       = clean($_POST['birthdate'] ?? '2004-01-01');
    $blood_type      = clean($_POST['blood_type'] ?? 'O+');
    $home_address    = clean($_POST['home_address'] ?? 'Bunawan, Agusan del Sur');
    $college_id      = (int)($_POST['college_id'] ?? 0);
    $course_id       = (int)($_POST['course_id'] ?? 0);
    $department_name = clean($_POST['department_name'] ?? '');
    $designation     = clean($_POST['designation'] ?? '');
    $year_level      = clean($_POST['year_level'] ?? '1st Year');
    $google_avatar   = trim($_POST['google_avatar_url'] ?? '');
    $photo_choice    = clean($_POST['photo_choice'] ?? 'google');

    // New required fields from real ID specification
    $emergency_person = clean($_POST['emergency_contact_person'] ?? '');
    $emergency_no     = clean($_POST['emergency_contact_no'] ?? '');
    $emergency_addr   = clean($_POST['emergency_address'] ?? '');
    $release_date     = !empty($_POST['release_date']) ? clean($_POST['release_date']) : date('Y-m-d');

    // Resolve separate name components if full_name provided alone
    if (empty($last_name) && !empty($full_name)) {
        $parts = preg_split('/\s+/', trim($full_name));
        $commonSuffixes = ['JR', 'JR.', 'SR', 'SR.', 'II', 'III', 'IV'];
        if (count($parts) > 1 && in_array(strtoupper(end($parts)), $commonSuffixes)) {
            $suffix = array_pop($parts);
        }
        $last_name = count($parts) > 1 ? array_pop($parts) : 'Member';
        $first_name = $parts[0] ?? 'Adssunian';
        $middle_name = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';
    }

    $formattedIdCardName = formatAdssuCardName($last_name, $first_name, $middle_name, $suffix);
    if (empty($full_name)) {
        $full_name = trim("{$first_name} {$middle_name} {$last_name} {$suffix}");
    }

    // 1. Strict Validation: Institutional Email ending with @adssu.edu.ph
    if (empty($id_number) || empty($last_name) || empty($first_name) || empty($email) || empty($contact_no)) {
        $error = 'Please fill in all required personal identification fields (ID Number, Name, Email, Contact No).';
    } elseif (!str_ends_with($email, '@adssu.edu.ph') && !str_ends_with($email, '.adssu.edu.ph')) {
        $error = 'Institutional Email must be an official Agusan del Sur State University account ending with @adssu.edu.ph (e.g., your.name@adssu.edu.ph or id@student.adssu.edu.ph).';
    } else {
        try {
            // Check if ID or Email already exists in registry
            $chkStudent = $pdo->prepare("SELECT id FROM students WHERE student_id = ? OR email = ?");
            $chkStudent->execute([$id_number, $email]);

            $chkFaculty = $pdo->prepare("SELECT id FROM faculty_staff WHERE employee_id = ? OR email = ?");
            $chkFaculty->execute([$id_number, $email]);

            if ($chkStudent->fetch() || $chkFaculty->fetch()) {
                $error = "This ID Number ({$id_number}) or Email ({$email}) is already registered in the ADSSU Digital Identity Registry. You can scan or verify it directly.";
            } else {
                // 2. Process Profile Photo (Google Avatar vs Uploaded Custom Photo vs Webcam Capture)
                $photoFileName = 'default_avatar.png';
                $useGoogleAvatarDirect = false;

                if (!empty($_POST['photo_webcam_data']) && str_starts_with($_POST['photo_webcam_data'], 'data:image')) {
                    $camData = $_POST['photo_webcam_data'];
                    $camData = str_replace(['data:image/png;base64,', 'data:image/jpeg;base64,', ' '], ['', '', '+'], $camData);
                    $decodedCam = base64_decode($camData);
                    if ($decodedCam !== false && strlen($decodedCam) > 100) {
                        $photoFileName = 'std_cam_' . time() . '_' . rand(100, 999) . '.jpg';
                        file_put_contents(__DIR__ . '/uploads/photos/' . $photoFileName, $decodedCam);
                        $google_avatar = '';
                    }
                } elseif ($photo_choice === 'custom' && !empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                        $photoFileName = 'std_' . time() . '_' . rand(100, 999) . '.' . $ext;
                        move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__ . '/uploads/photos/' . $photoFileName);
                        $google_avatar = ''; // clear google avatar if custom uploaded
                    }
                } elseif (!empty($google_avatar)) {
                    $useGoogleAvatarDirect = true;
                }

                // 3. Process Student Signature (Canvas Base64 PNG or Uploaded File)
                $sigFileName = null;
                if (!empty($_POST['signature_data']) && str_starts_with($_POST['signature_data'], 'data:image')) {
                    $sigData = $_POST['signature_data'];
                    $sigData = str_replace(['data:image/png;base64,', 'data:image/jpeg;base64,', ' '], ['', '', '+'], $sigData);
                    $decodedSig = base64_decode($sigData);
                    if ($decodedSig !== false && strlen($decodedSig) > 80) {
                        $sigFileName = 'sig_' . preg_replace('/[^a-zA-Z0-9]/', '_', $id_number) . '_' . time() . '.png';
                        file_put_contents(__DIR__ . '/uploads/signatures/' . $sigFileName, $decodedSig);
                    }
                }
                if (empty($sigFileName) && !empty($_FILES['signature_file']['name']) && $_FILES['signature_file']['error'] === UPLOAD_ERR_OK) {
                    $sigExt = strtolower(pathinfo($_FILES['signature_file']['name'], PATHINFO_EXTENSION));
                    if (in_array($sigExt, ['png', 'jpg', 'jpeg', 'webp'])) {
                        $sigFileName = 'sig_' . preg_replace('/[^a-zA-Z0-9]/', '_', $id_number) . '_' . time() . '.' . $sigExt;
                        move_uploaded_file($_FILES['signature_file']['tmp_name'], __DIR__ . '/uploads/signatures/' . $sigFileName);
                    }
                }

                // Cryptographic token & Barcode for Card and Turnstile Scanner
                $qrToken = generateToken('adssu_qr_');
                $barcode = generateBarcodeNumber($id_number);
                $cardNumber = generateCardNumber('ADSSU', $id_number);
                $cardAY = $sys['academic_year'] ?? '2024-2025';
                $validYears = (int)($sys['id_validity_years'] ?? 4);
                $expiryDate = date('Y-m-d', strtotime("+{$validYears} years"));

                if ($applicant_type === 'Student') {
                    // Fallback to CCIS if not selected
                    if ($college_id === 0 && !empty($colleges)) {
                        $college_id = $colleges[0]['id'];
                    }
                    if ($course_id === 0 && !empty($coursesByCollege[$college_id])) {
                        $course_id = $coursesByCollege[$college_id][0]['id'];
                    }

                    // Insert student with PENDING status awaiting admin review
                    $ins = $pdo->prepare("
                        INSERT INTO students 
                        (student_id, first_name, middle_name, last_name, suffix, gender, birthdate, blood_type, contact_no, email, google_avatar_url, home_address, campus, college_id, course_id, year_level, academic_year_admitted, emergency_contact_person, emergency_contact_no, emergency_relationship, emergency_address, release_date, photo, signature_image, qr_token, barcode, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Bunawan Main Campus', ?, ?, ?, ?, ?, ?, 'Parent / Guardian', ?, ?, ?, ?, ?, ?, 'Pending', NOW())
                    ");
                    $ins->execute([
                        $id_number, $first_name, $middle_name, $last_name, $suffix, $gender, $birthdate, $blood_type,
                        $contact_no, $email, $google_avatar, $home_address, $college_id, $course_id, $year_level,
                        $cardAY, $emergency_person, $emergency_no, $emergency_addr, $release_date,
                        $photoFileName, $sigFileName, $qrToken, $barcode
                    ]);
                    $newMemberId = $pdo->lastInsertId();

                    // Issue ID Card with PENDING status
                    $cardStmt = $pdo->prepare("
                        INSERT INTO id_cards 
                        (card_number, member_type, member_id, member_identifier, academic_year, issue_date, release_date, expiry_date, qr_token, status, printed_count, issued_by)
                        VALUES (?, 'student', ?, ?, ?, CURDATE(), ?, ?, ?, 'Pending', 0, 'ADSSU Digital Registrar')
                    ");
                    $cardStmt->execute([$cardNumber, $newMemberId, $id_number, $cardAY, $release_date, $expiryDate, $qrToken]);

                    // Create user login account (inactive until admin approves)
                    $pwdHash = password_hash('student123', PASSWORD_DEFAULT);
                    $uStmt = $pdo->prepare("
                        INSERT INTO users (username, password, full_name, email, role, related_id, status, profile_image)
                        VALUES (?, ?, ?, ?, 'student', ?, 'inactive', ?)
                    ");
                    $uStmt->execute([$id_number, $pwdHash, $full_name, $email, $id_number, $photoFileName]);

                } else {
                    // Faculty or Staff with PENDING status
                    $roleType = ($applicant_type === 'Staff') ? 'Staff' : 'Faculty';
                    $dept = !empty($department_name) ? $department_name : 'Academic Affairs';
                    $desig = !empty($designation) ? $designation : ($roleType === 'Faculty' ? 'Instructor' : 'Administrative Aide');

                    $insFac = $pdo->prepare("
                        INSERT INTO faculty_staff 
                        (employee_id, first_name, middle_name, last_name, suffix, gender, birthdate, blood_type, contact_no, email, google_avatar_url, role_type, department, designation, employment_type, campus, emergency_contact_person, emergency_contact_no, release_date, photo, signature_image, qr_token, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Permanent', 'Bunawan Main Campus', ?, ?, ?, ?, ?, ?, 'Pending', NOW())
                    ");
                    $insFac->execute([
                        $id_number, $first_name, $middle_name, $last_name, $suffix, $gender, $birthdate, $blood_type,
                        $contact_no, $email, $google_avatar, $roleType, $dept, $desig,
                        $emergency_person, $emergency_no, $release_date, $photoFileName, $sigFileName, $qrToken
                    ]);
                    $newMemberId = $pdo->lastInsertId();

                    // Issue ID Card with PENDING status
                    $cardStmt = $pdo->prepare("
                        INSERT INTO id_cards 
                        (card_number, member_type, member_id, member_identifier, academic_year, issue_date, release_date, expiry_date, qr_token, status, printed_count, issued_by)
                        VALUES (?, 'faculty_staff', ?, ?, ?, CURDATE(), ?, ?, ?, 'Pending', 0, 'ADSSU Digital Registrar')
                    ");
                    $cardStmt->execute([$cardNumber, $newMemberId, $id_number, $cardAY, $release_date, $expiryDate, $qrToken]);

                    // Create user login account (inactive until admin approves)
                    $pwdHash = password_hash('adssu123', PASSWORD_DEFAULT);
                    $uStmt = $pdo->prepare("
                        INSERT INTO users (username, password, full_name, email, role, related_id, status, profile_image)
                        VALUES (?, ?, ?, ?, 'faculty', ?, 'inactive', ?)
                    ");
                    $uStmt->execute([$id_number, $pwdHash, $full_name, $email, $id_number, $photoFileName]);
                }

                // Record in id_requests as Pending
                $trackingNumber = 'REQ-' . date('Y') . '-' . rand(10000, 99999);
                $reqStmt = $pdo->prepare("
                    INSERT INTO id_requests 
                    (tracking_number, applicant_type, id_number, full_name, email, contact_no, college_or_dept, course_or_position, request_type, reason, photo_file, status, processed_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'New ID', 'Online Digital Identity Registration', ?, 'Pending', NULL, NOW())
                ");
                $reqStmt->execute([
                    $trackingNumber, $applicant_type, $id_number, $full_name, $email, $contact_no,
                    ($applicant_type === 'Student' ? 'College' : $department_name),
                    ($applicant_type === 'Student' ? 'Program' : $designation),
                    $photoFileName
                ]);

                // Log Activity
                logActivity($pdo, null, $full_name, 'ID Registration Submitted', "Submitted {$applicant_type} registration for {$id_number} ({$full_name}). Awaiting admin review.");

                // Success payload
                $successData = [
                    'id_number'           => $id_number,
                    'full_name'           => $full_name,
                    'formatted_name'      => $formattedIdCardName,
                    'role'                => $applicant_type,
                    'card_number'         => $cardNumber,
                    'email'               => $email,
                    'photo'               => !empty($google_avatar) ? $google_avatar : BASE_URL . 'uploads/photos/' . $photoFileName,
                    'signature_image'     => $sigFileName ? BASE_URL . 'uploads/signatures/' . $sigFileName : null,
                    'qr_token'            => $qrToken,
                    'tracking'            => $trackingNumber,
                    'emergency_person'    => $emergency_person,
                    'emergency_no'        => $emergency_no,
                    'emergency_addr'      => $emergency_addr,
                    'release_date'        => formatAdssuReleaseDate($release_date),
                    'status'              => 'Pending'
                ];
            }
        } catch (Exception $e) {
            $error = 'Database registration error: ' . $e->getMessage();
        }
    }
}
?>

<div class="container py-4 py-lg-5">
  <div class="row justify-content-center">
    <div class="col-xl-10 col-lg-11">

      <?php if ($successData): ?>
        <!-- REGISTRATION SUBMITTED & UNDER REVIEW CONFIRMATION CARD -->
        <div class="card verify-result-card card-pending border-0 rounded-4 overflow-hidden shadow-lg mb-4">
          <div class="verify-header-pending p-4 text-center">
            <div class="mb-2">
              <i class="fas fa-clock fa-4x text-white"></i>
            </div>
            <h2 class="fw-bold mb-1 text-white">REGISTRATION SUBMITTED &bull; UNDER REVIEW</h2>
            <p class="mb-0 text-white-50 fw-semibold text-uppercase" style="letter-spacing: 1px;">
              Awaiting Administrator Review & Verification &bull; Office of the University Registrar
            </p>
          </div>

          <div class="card-body p-4 p-md-5 bg-white text-center">
            
            <div class="d-inline-block position-relative mb-3">
              <img src="<?= htmlspecialchars($successData['photo']) ?>" alt="Submitted Avatar" class="photo-avatar-lg shadow" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
              <span class="position-absolute bottom-0 end-0 bg-warning text-dark p-2 rounded-circle border border-2 border-white shadow" title="Under Review">
                <i class="fas fa-hourglass-half" style="font-size: 14px;"></i>
              </span>
            </div>

            <h3 class="fw-bold text-dark mb-1"><?= htmlspecialchars($successData['formatted_name']) ?></h3>
            <div class="text-success fw-bold font-monospace fs-4 mb-2">
              Student No. <?= htmlspecialchars($successData['id_number']) ?>
            </div>
            <div class="mb-4">
              <span class="badge bg-secondary text-uppercase px-3 py-2 fw-bold me-1">
                <i class="fas fa-user me-1"></i> <?= htmlspecialchars($successData['role']) ?>
              </span>
              <span class="badge bg-warning text-dark text-uppercase px-3 py-2 fw-bold">
                <i class="fas fa-clock me-1"></i> Status: Under Review by Admin
              </span>
            </div>

            <!-- Review Notice -->
            <div class="p-4 mb-4 rounded-3 border border-warning bg-warning bg-opacity-10 text-start">
              <h5 class="fw-bold text-dark mb-2">
                <i class="fas fa-info-circle text-warning me-2"></i> What happens next?
              </h5>
              <p class="small text-muted mb-2">
                Your ID application has been queued for verification. The Registrar's Office will inspect your institutional credentials, institutional email (<strong><?= htmlspecialchars($successData['email']) ?></strong>), and student records.
              </p>
              <div class="small fw-semibold text-dark">
                <i class="fas fa-barcode text-success me-1"></i> Official Tracking Number: 
                <span class="font-monospace text-primary bg-white px-2 py-1 rounded border"><?= htmlspecialchars($successData['tracking']) ?></span>
              </div>
            </div>

            <!-- Authentic ID Card Preview -->
            <h5 class="fw-bold text-dark text-uppercase mt-4 mb-3"><i class="fas fa-id-card me-2 text-success"></i> Official ADSSU ID Card Generated</h5>
            
            <div class="id-card-stage mb-4">
              <div class="id-card-flipper" id="successCardFlipper" onclick="this.classList.toggle('flipped')">
                <!-- Front -->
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
                    <img src="<?= htmlspecialchars($successData['photo']) ?>" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
                  </div>
                  <div class="real-id-info-container">
                    <div class="real-id-name"><?= htmlspecialchars($successData['formatted_name']) ?></div>
                    <div class="real-id-number">Student No. <?= htmlspecialchars($successData['id_number']) ?></div>
                  </div>
                  <div class="real-id-president-section">
                    <img src="<?= BASE_URL ?>assets/images/president_sig.svg" alt="President Sig" class="real-id-president-sig" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/president_sig.png'">
                    <div class="real-id-president-name">JOY C. CAPISTRANO</div>
                    <div class="real-id-president-title">University President</div>
                  </div>
                  <div class="adssu-stripes-bottom">
                    <div class="stripe-gold"></div>
                    <div class="stripe-green"></div>
                  </div>
                </div>

                <!-- Back -->
                <div class="id-card-side id-card-back">
                  <div class="adssu-stripes-top">
                    <div class="stripe-green"></div>
                    <div class="stripe-gold"></div>
                  </div>
                  <div class="real-id-back-content">
                    <div class="real-id-back-qr-box">
                      <img src="<?= getQrCodeUrl(BASE_URL . 'verify.php?token=' . urlencode($successData['qr_token']), 180) ?>" alt="QR" class="real-id-back-qr-img">
                    </div>
                    <div class="real-id-emergency-title">IN CASE OF EMERGENCY, PLEASE CONTACT</div>
                    <table class="real-id-emergency-table">
                      <tr>
                        <td class="col-label">Name:</td>
                        <td class="col-val"><?= htmlspecialchars($successData['emergency_person']) ?></td>
                      </tr>
                      <tr>
                        <td class="col-label">Contact No:</td>
                        <td class="col-val"><?= htmlspecialchars($successData['emergency_no']) ?></td>
                      </tr>
                      <tr>
                        <td class="col-label">Address:</td>
                        <td class="col-val"><?= htmlspecialchars($successData['emergency_addr']) ?></td>
                      </tr>
                      <tr>
                        <td class="col-label">Release Date:</td>
                        <td class="col-val"><?= htmlspecialchars($successData['release_date']) ?></td>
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
                      <?php if ($successData['signature_image']): ?>
                        <img src="<?= htmlspecialchars($successData['signature_image']) ?>" alt="Signature" class="real-id-signature-img">
                      <?php endif; ?>
                      <div class="real-id-signature-line"></div>
                      <div class="real-id-signature-label">SIGNATURE</div>
                    </div>
                    <div class="real-id-validation-pill">VALIDATION STICKER</div>
                  </div>
                  <div class="adssu-stripes-bottom">
                    <div class="stripe-gold"></div>
                    <div class="stripe-green"></div>
                  </div>
                </div>
              </div>
            </div>
            <p class="small text-muted mb-4"><i class="fas fa-hand-pointer me-1"></i> Tap/click card above to flip and view the back with your signature & QR code.</p>

            <div class="d-flex flex-wrap justify-content-center gap-3">
              <a href="<?= BASE_URL ?>verify.php?query=<?= urlencode($successData['id_number']) ?>" class="btn btn-adssu btn-lg px-4 shadow fw-bold">
                <i class="fas fa-shield-alt me-2"></i> Check Verification Status
              </a>
              <a href="<?= BASE_URL ?>track_request.php?tracking=<?= urlencode($successData['tracking']) ?>" class="btn btn-outline-success btn-lg px-4 shadow fw-bold">
                <i class="fas fa-search-location me-2"></i> Track Approval Status
              </a>
              <a href="<?= BASE_URL ?>apply_id.php" class="btn btn-outline-secondary btn-lg px-4">
                <i class="fas fa-plus-circle me-1"></i> Register Another ID
              </a>
            </div>
          </div>
        </div>

      <?php else: ?>

        <!-- REGISTRATION FORM -->
        <div class="card shadow border-0 rounded-4 p-3 p-md-5 bg-white mb-4 mb-md-5">
          <div class="d-flex align-items-center gap-3 mb-4 border-bottom pb-3">
            <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="60" height="60" class="rounded-circle bg-white p-1 shadow-sm" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
            <div>
              <h3 class="fw-bold text-dark mb-0">ADSSU Digital ID Registration</h3>
              <p class="text-muted small mb-0">Agusan del Sur State University &bull; Official Digital Identification Registry</p>
            </div>
          </div>

          <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <form action="<?= BASE_URL ?>apply_id.php" method="POST" enctype="multipart/form-data" id="registrationForm">
            
            <!-- SECTION 1: INSTITUTIONAL CREDENTIALS -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 1</span>
                <h5 class="fw-bold text-dark mb-0">Institutional Credentials & Google Auto-Fetch</h5>
              </div>
              <p class="small text-muted mb-3">
                Input your official Student ID and your university Google account (<strong>@adssu.edu.ph</strong>). We will automatically fetch your verified name and Google Workspace profile picture.
              </p>

              <div class="row g-3">
                <!-- Applicant Role -->
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Role Classification <span class="text-danger">*</span></label>
                  <select name="applicant_type" id="applicant_type" class="form-select form-select-lg" required onchange="toggleApplicantType(this.value)">
                    <option value="Student" selected>Student</option>
                    <option value="Faculty">Faculty Member</option>
                    <option value="Staff">Administrative Staff</option>
                  </select>
                </div>

                <!-- ID Number -->
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Student ID Number <span class="text-danger">*</span></label>
                  <input type="text" name="id_number" id="id_number" class="form-control form-control-lg font-monospace text-uppercase" placeholder="e.g. 2024-00123" value="<?= htmlspecialchars($prefillId) ?>" required oninput="updateLiveIdCard()">
                  <small class="text-muted" style="font-size: 0.72rem;">Official ID number printed on your card</small>
                </div>

                <!-- Institutional Google Email -->
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">
                    <i class="fab fa-google text-danger me-1"></i> ADSSU Google Email <span class="text-danger">*</span>
                  </label>
                  <div class="input-group input-group-lg">
                    <input type="email" name="email" id="emailInput" class="form-control" placeholder="name@adssu.edu.ph" required onblur="fetchGoogleAccountDetails()">
                    <button type="button" class="btn btn-success" id="btnGoogleFetch" onclick="fetchGoogleAccountDetails()" title="Fetch Name and Google Photo">
                      <i class="fas fa-sync-alt"></i>
                    </button>
                  </div>
                  <small class="text-muted" style="font-size: 0.72rem;">Must be an <strong>@adssu.edu.ph</strong> account</small>
                </div>
              </div>
            </div>

            <!-- SECTION 2: NAME SPECIFICATION (LASTNAME, FIRSTNAME M.) -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 2</span>
                  <h5 class="fw-bold text-dark mb-0">Name Formatting for Official ID</h5>
                </div>
                <div class="small fw-bold text-success bg-white px-3 py-1 rounded-pill border">
                  ID Format: <span id="namePreviewBadge" class="text-dark">SURNAME, FIRSTNAME M.</span>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Last Name <span class="text-danger">*</span></label>
                  <input type="text" name="last_name" id="last_name" class="form-control form-control-lg" placeholder="e.g. DELA CRUZ" required oninput="updateLiveIdCard()">
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">First Name <span class="text-danger">*</span></label>
                  <input type="text" name="first_name" id="first_name" class="form-control form-control-lg" placeholder="e.g. JUAN" required oninput="updateLiveIdCard()">
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-bold small text-muted text-uppercase">Middle Initial / Name</label>
                  <input type="text" name="middle_name" id="middle_name" class="form-control form-control-lg" placeholder="e.g. P." oninput="updateLiveIdCard()">
                </div>
                <div class="col-md-1">
                  <label class="form-label fw-bold small text-muted text-uppercase">Suffix</label>
                  <input type="text" name="suffix" id="suffix" class="form-control form-control-lg" placeholder="e.g. JR" oninput="updateLiveIdCard()">
                </div>
              </div>
            </div>

            <!-- SECTION 3: OFFICIAL PROFILE PICTURE (GOOGLE AVATAR OR UPLOAD) -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 3</span>
                <h5 class="fw-bold text-dark mb-0">Official Profile Photo Selection</h5>
              </div>
              <p class="small text-muted mb-3">
                You can use your real <strong>Google Workspace Profile Picture</strong> from your university account, or upload/snap a custom 2x2 portrait photo.
              </p>

              <div class="row g-3 align-items-center">
                <div class="col-md-3 text-center">
                  <!-- Framed Real Portrait Preview -->
                  <div class="d-inline-block">
                    <img id="avatarPreview" src="<?= BASE_URL ?>assets/images/sample_id_avatar.svg" class="real-id-photo shadow-sm" alt="2x2 Portrait Preview" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
                    <div class="small text-muted mt-1 fw-bold">Official 2x2 Square Photo</div>
                  </div>
                </div>

                <div class="col-md-9">
                  <!-- Option 1: Use Google Profile Picture -->
                  <div class="form-check p-3 bg-white rounded-3 border mb-3">
                    <input class="form-check-input ms-0 me-2" type="radio" name="photo_choice" id="choiceGoogle" value="google" checked onchange="togglePhotoChoice('google')">
                    <label class="form-check-label fw-bold text-dark d-block" for="choiceGoogle">
                      <i class="fab fa-google text-danger me-1"></i> Use Official ADSSU Google Profile Picture
                    </label>
                    <small class="text-muted d-block mt-1">Automatically resolves your verified avatar from your institutional Google Workspace account.</small>
                    <input type="text" name="google_avatar_url" id="google_avatar_url" class="form-control form-control-sm mt-2" placeholder="Google Photo URL (auto-fetched from your @adssu.edu.ph email)" oninput="updateAvatarPreview(this.value)">
                  </div>

                  <!-- Option 2: Upload Custom Photo or Webcam -->
                  <div class="form-check p-3 bg-white rounded-3 border">
                    <input class="form-check-input ms-0 me-2" type="radio" name="photo_choice" id="choiceCustom" value="custom" onchange="togglePhotoChoice('custom')">
                    <label class="form-check-label fw-bold text-dark d-block" for="choiceCustom">
                      <i class="fas fa-camera text-primary me-1"></i> Upload or Capture Custom 2x2 Portrait Photo
                    </label>
                    <small class="text-muted d-block mt-1">Upload a formal high-resolution portrait photo (PNG, JPG, or WEBP) or capture with your webcam.</small>
                    <div class="d-flex gap-2 mt-2">
                      <input type="file" name="photo" id="photoFileInput" class="form-control form-control-sm" accept="image/*" onchange="previewUploadedFile(event)">
                      <button type="button" class="btn btn-outline-success btn-sm text-nowrap" onclick="openPhotoCameraModal()">
                        <i class="fas fa-camera me-1"></i> Webcam
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- SECTION 4: EMERGENCY CONTACT & RELEASE DATE (REAL ID BACK) -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 4</span>
                <h5 class="fw-bold text-dark mb-0">Emergency Contact & Release Details (Back of ID)</h5>
              </div>
              <p class="small text-muted mb-3">
                These authentic fields are printed on the back of your official ADSSU ID card under <em>IN CASE OF EMERGENCY, PLEASE CONTACT</em>.
              </p>

              <div class="row g-3">
                <!-- Parent / Guardian Name -->
                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">Parent / Guardian Complete Name <span class="text-danger">*</span></label>
                  <input type="text" name="emergency_contact_person" id="emergency_contact_person" class="form-control form-control-lg" placeholder="e.g. MARIA DELA CRUZ" required oninput="updateLiveIdCard()">
                </div>

                <!-- Parent / Guardian Contact No -->
                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">Emergency Contact Mobile Number <span class="text-danger">*</span></label>
                  <input type="text" name="emergency_contact_no" id="emergency_contact_no" class="form-control form-control-lg" placeholder="e.g. 09171234567" required oninput="updateLiveIdCard()">
                </div>

                <!-- Address / Location -->
                <div class="col-md-8">
                  <label class="form-label fw-bold small text-muted text-uppercase">Emergency Complete Address / Location <span class="text-danger">*</span></label>
                  <input type="text" name="emergency_address" id="emergency_address" class="form-control form-control-lg" placeholder="e.g. Brgy. Poblacion, Bunawan, Agusan del Sur" required oninput="updateLiveIdCard()">
                </div>

                <!-- Release Date -->
                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">ID Release Date <span class="text-danger">*</span></label>
                  <input type="date" name="release_date" id="release_date" class="form-control form-control-lg" value="<?= date('Y-m-d') ?>" required onchange="updateLiveIdCard()">
                  <small class="text-muted" style="font-size: 0.72rem;">Printed on back e.g., <span id="releaseDatePreviewText" class="fw-bold text-dark"><?= strtoupper(date('F d, Y')) ?></span></small>
                </div>
              </div>
            </div>

            <!-- SECTION 5: STUDENT SIGNATURE SUBMISSION -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 5</span>
                  <h5 class="fw-bold text-dark mb-0">Student Signature Submission</h5>
                </div>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearSignaturePad()">
                  <i class="fas fa-eraser me-1"></i> Clear Signature Pad
                </button>
              </div>
              <p class="small text-muted mb-3">
                Sign inside the interactive signature box below using your mouse, trackpad, finger, or stylus. Your signature will appear on the back of the card above the <strong>SIGNATURE</strong> line.
              </p>

              <div class="row g-3">
                <div class="col-lg-8">
                  <div class="signature-pad-wrapper border rounded-3 p-2 bg-white shadow-sm position-relative">
                    <canvas id="signaturePad" width="500" height="150" style="width: 100%; height: 140px; touch-action: none; cursor: crosshair; display: block;"></canvas>
                    <div class="position-absolute bottom-0 start-50 translate-middle-x mb-1 text-muted text-center" style="font-size: 0.72rem; pointer-events: none;">
                      <i class="fas fa-pencil-alt me-1"></i> Sign Above This Line
                    </div>
                  </div>
                  <input type="hidden" name="signature_data" id="signature_data" value="">
                </div>

                <div class="col-lg-4">
                  <div class="p-3 bg-white rounded-3 border h-100 d-flex flex-column justify-content-between">
                    <div>
                      <label class="form-label fw-bold small text-muted text-uppercase mb-1">
                        <i class="fas fa-file-image me-1 text-primary"></i> Or Upload Signature File
                      </label>
                      <p class="small text-muted mb-2" style="font-size: 0.74rem;">If you have a scanned PNG or JPG of your signature, you can upload it directly:</p>
                      <input type="file" name="signature_file" id="signature_file" class="form-control form-control-sm" accept="image/*" onchange="previewUploadedSignature(event)">
                    </div>
                    <div class="mt-2 text-center">
                      <div class="small text-muted mb-1">Live Signature Preview:</div>
                      <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-center" style="height: 48px;">
                        <img id="sigLivePreviewImg" src="<?= BASE_URL ?>assets/images/sample_signature.png" alt="Signature" style="max-height: 40px; max-width: 100%; object-fit: contain;">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- SECTION 6: ACADEMIC DETAILS -->
            <div class="p-4 rounded-4 bg-light border mb-4">
              <div class="d-flex align-items-center gap-2 mb-3">
                <span class="badge bg-success rounded-pill px-3 py-2 fw-bold">STEP 6</span>
                <h5 class="fw-bold text-dark mb-0">Academic & Personal Particulars</h5>
              </div>

              <!-- Student Academic Information -->
              <div id="studentFields" class="row g-3">
                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">ADSSU College Department <span class="text-danger">*</span></label>
                  <select name="college_id" id="collegeSelect" class="form-select form-select-lg" onchange="updateCourses(this.value)">
                    <option value="">Select College</option>
                    <?php foreach ($colleges as $c): ?>
                      <option value="<?= $c['id'] ?>" <?= $c['code'] === 'CCIS' ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['code'] . ' - ' . $c['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">Degree Program / Course <span class="text-danger">*</span></label>
                  <select name="course_id" id="courseSelect" class="form-select form-select-lg">
                    <!-- Populated dynamically via JS -->
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Year Level</label>
                  <select name="year_level" class="form-select">
                    <option value="1st Year" selected>1st Year</option>
                    <option value="2nd Year">2nd Year</option>
                    <option value="3rd Year">3rd Year</option>
                    <option value="4th Year">4th Year</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Blood Type</label>
                  <select name="blood_type" class="form-select">
                    <option value="O+" selected>O+</option>
                    <option value="A+">A+</option>
                    <option value="B+">B+</option>
                    <option value="AB+">AB+</option>
                    <option value="O-">O-</option>
                    <option value="A-">A-</option>
                    <option value="B-">B-</option>
                    <option value="AB-">AB-</option>
                  </select>
                </div>

                <div class="col-md-4">
                  <label class="form-label fw-bold small text-muted text-uppercase">Student Mobile Number <span class="text-danger">*</span></label>
                  <input type="text" name="contact_no" class="form-control" placeholder="09191234567" required>
                </div>
              </div>

              <!-- Faculty / Staff Information -->
              <div id="personnelFields" class="row g-3 d-none">
                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">Department / Office <span class="text-danger">*</span></label>
                  <input type="text" name="department_name" id="department_name" class="form-control form-control-lg" placeholder="e.g. College of Computing and Information Sciences">
                </div>
                <div class="col-md-6">
                  <label class="form-label fw-bold small text-muted text-uppercase">Designation / Academic Rank <span class="text-danger">*</span></label>
                  <input type="text" name="designation" id="designation" class="form-control form-control-lg" placeholder="e.g. Assistant Professor, Instructor I">
                </div>
              </div>
            </div>

            <!-- LIVE REAL ID PREVIEW SECTION (100% EXACT PHYSICAL REPLICATION) -->
            <div class="p-4 rounded-4 bg-white border border-2 border-success mb-4 shadow-sm">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                  <h5 class="fw-bold text-success mb-0">
                    <i class="fas fa-eye me-2"></i> Real-Time Official ADSSU ID Card Preview
                  </h5>
                  <small class="text-muted">100% Exact replication of Agusan del Sur State University physical PVC card</small>
                </div>
                <div class="btn-group btn-group-sm shadow-sm" role="group">
                  <button type="button" class="btn btn-success fw-semibold active" id="btnViewCardOnly" onclick="toggleCardCaseMode(false)">
                    <i class="fas fa-id-card me-1"></i> Clean PVC Card
                  </button>
                  <button type="button" class="btn btn-outline-secondary fw-semibold" id="btnViewCase" onclick="toggleCardCaseMode(true)">
                    <i class="fas fa-id-badge me-1"></i> Acrylic Badge Sleeve
                  </button>
                </div>
              </div>

              <div class="screen-only-card-view">
                <div class="row justify-content-center g-4">
                  <!-- Front Preview (Template / Generic Layout) -->
                  <div class="col-12 col-md-6 col-lg-5 text-center">
                    <div class="fw-bold text-muted small text-uppercase mb-2">Front Side (Template)</div>
                    
                    <!-- Badge Case Wrapper (Toggled via JS) -->
                    <div class="id-case-wrapper d-inline-block" id="frontCaseWrapper">
                      <div class="badge-holder-top d-none" id="frontCaseTop">
                        <div class="badge-holder-ring"></div>
                        <div class="badge-holder-slot"></div>
                      </div>

                      <div class="id-card-side id-card-front mx-auto shadow" style="position: relative; width: 340px; height: 540px;">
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
                          <img id="liveCardFrontPhoto" src="<?= BASE_URL ?>assets/images/sample_id_avatar.svg" alt="Photo" class="real-id-photo" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
                        </div>
                        <div class="real-id-info-container">
                          <div id="liveCardFrontName" class="real-id-name">SURNAME, FIRSTNAME M.</div>
                          <div id="liveCardFrontNo" class="real-id-number">Student No. YYYY-XXXXX</div>
                        </div>
                        <div class="real-id-president-section">
                          <img src="<?= BASE_URL ?>assets/images/president_sig.svg" alt="President Sig" class="real-id-president-sig" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/president_sig.png'">
                          <div class="real-id-president-name">JOY C. CAPISTRANO</div>
                          <div class="real-id-president-title">University President</div>
                        </div>
                        <div class="adssu-stripes-bottom">
                          <div class="stripe-gold"></div>
                          <div class="stripe-green"></div>
                        </div>
                      </div>
                    </div>
                  </div>

                  <!-- Back Preview (Template / Generic Layout) -->
                  <div class="col-12 col-md-6 col-lg-5 text-center">
                    <div class="fw-bold text-muted small text-uppercase mb-2">Back Side (Template)</div>
                    
                    <!-- Badge Case Wrapper (Toggled via JS) -->
                    <div class="id-case-wrapper d-inline-block" id="backCaseWrapper">
                      <div class="badge-holder-top d-none" id="backCaseTop">
                        <div class="badge-holder-ring"></div>
                        <div class="badge-holder-slot"></div>
                      </div>

                      <div class="id-card-side id-card-back mx-auto shadow" style="position: relative; width: 340px; height: 540px; transform: none;">
                        <div class="adssu-stripes-top">
                          <div class="stripe-green"></div>
                          <div class="stripe-gold"></div>
                        </div>
                        <div class="real-id-back-content">
                          <div class="real-id-back-qr-box" title="Sample Template QR Code">
                            <img id="liveCardBackQrImg" src="<?= BASE_URL ?>assets/images/sample_template_qr.svg" alt="Sample QR Template" class="real-id-back-qr-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_template_qr.svg'">
                          </div>
                          <div class="real-id-emergency-title">IN CASE OF EMERGENCY, PLEASE CONTACT</div>
                          <table class="real-id-emergency-table">
                            <tr>
                              <td class="col-label">Name:</td>
                              <td id="liveCardBackEmergencyName" class="col-val">[NAME OF PARENT / GUARDIAN]</td>
                            </tr>
                            <tr>
                              <td class="col-label">Contact No:</td>
                              <td id="liveCardBackEmergencyNo" class="col-val">09XXXXXXXXX</td>
                            </tr>
                            <tr>
                              <td class="col-label">Address:</td>
                              <td id="liveCardBackEmergencyAddr" class="col-val">[PERMANENT HOME ADDRESS / LOCATION]</td>
                            </tr>
                            <tr>
                              <td class="col-label">Release Date:</td>
                              <td id="liveCardBackReleaseDate" class="col-val"><?= strtoupper(date('F d, Y')) ?></td>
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
                            <img id="liveCardBackSigImg" src="<?= BASE_URL ?>assets/images/sample_id_signature.svg" alt="Sample Signature" class="real-id-signature-img" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_signature.png'">
                            <div class="real-id-signature-line"></div>
                            <div class="real-id-signature-label">SIGNATURE</div>
                          </div>
                          <div class="real-id-validation-pill">VALIDATION STICKER</div>
                        </div>
                        <div class="adssu-stripes-bottom">
                          <div class="stripe-gold"></div>
                          <div class="stripe-green"></div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- SUBMIT BUTTON -->
            <div class="mt-4">
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="termsCheck" required checked>
                <label class="form-check-label small text-muted" for="termsCheck">
                  I certify that all information submitted is true, correct, and corresponds to my authentic Agusan del Sur State University institutional ID and @adssu.edu.ph account.
                </label>
              </div>
              <button type="submit" class="btn btn-adssu-gold btn-lg px-5 py-3 shadow fw-bold w-100" id="btnSubmitRegistration">
                <i class="fas fa-check-circle me-2"></i> Submit Registration for Verification
              </button>
            </div>

          </form>
        </div>

      <?php endif; ?>

    </div>
  </div>
</div>

<script>
// Toggle Clean PVC Card vs Realistic Acrylic Badge Sleeve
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

// JSON course dictionary grouped by college
const coursesByCollege = <?= json_encode($coursesByCollege) ?>;

function updateCourses(collegeId) {
  const courseSelect = document.getElementById('courseSelect');
  if (!courseSelect) return;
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

function toggleApplicantType(type) {
  const std = document.getElementById('studentFields');
  const pers = document.getElementById('personnelFields');
  if (!std || !pers) return;
  if (type === 'Student') {
    std.classList.remove('d-none');
    pers.classList.add('d-none');
  } else {
    std.classList.add('d-none');
    pers.classList.remove('d-none');
  }
  updateLiveIdCard();
}

function togglePhotoChoice(choice) {
  if (choice === 'google') {
    fetchGoogleAccountDetails();
  }
}

// Fetch Google Account Details from @adssu.edu.ph Email
function fetchGoogleAccountDetails() {
  const emailInput = document.getElementById('emailInput');
  if (!emailInput) return;
  const email = emailInput.value.trim().toLowerCase();
  if (!email) return;

  const btnSync = document.getElementById('btnGoogleFetch');
  if (btnSync) {
    btnSync.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    btnSync.disabled = true;
  }

  // 1. Client-side heuristic for instant responsiveness
  const localPart = email.split('@')[0];
  if (localPart) {
    const parts = localPart.split(/[._-]/);
    const lastNameField = document.getElementById('last_name');
    const firstNameField = document.getElementById('first_name');
    const middleNameField = document.getElementById('middle_name');

    if (lastNameField && !lastNameField.value) {
      if (parts.length === 2) {
        firstNameField.value = capitalize(parts[0]);
        lastNameField.value = capitalize(parts[1]);
      } else if (parts.length >= 3) {
        firstNameField.value = capitalize(parts[0]);
        middleNameField.value = parts[1].toUpperCase() + '.';
        lastNameField.value = capitalize(parts[parts.length - 1]);
      }
    }
  }

  // 2. Query official Institutional Google Profile Resolver API
  fetch(`<?= BASE_URL ?>api/fetch_google_avatar.php?email=${encodeURIComponent(email)}`)
    .then(res => res.json())
    .then(data => {
      if (data && data.success) {
        const lastNameField = document.getElementById('last_name');
        const firstNameField = document.getElementById('first_name');
        const middleNameField = document.getElementById('middle_name');

        if (data.last_name && lastNameField && !lastNameField.value) lastNameField.value = data.last_name;
        if (data.first_name && firstNameField && !firstNameField.value) firstNameField.value = data.first_name;
        if (data.middle_name && middleNameField && !middleNameField.value) middleNameField.value = data.middle_name;

        const resolvedPhoto = data.avatar_url || data.gravatar_url;
        const googleAvatarInput = document.getElementById('google_avatar_url');
        if (googleAvatarInput) googleAvatarInput.value = resolvedPhoto;
        
        updateAvatarPreview(resolvedPhoto);
      }
      updateLiveIdCard();
    })
    .catch(err => {
      console.warn('Google Avatar fetch error:', err);
      // Fallback direct URL
      const googlePhotoUrl = `https://unavatar.io/google/${encodeURIComponent(email)}?fallback=https://profiles.google.com/s2/photos/profile/${encodeURIComponent(email)}`;
      const googleAvatarInput = document.getElementById('google_avatar_url');
      if (googleAvatarInput) googleAvatarInput.value = googlePhotoUrl;
      updateAvatarPreview(googlePhotoUrl);
      updateLiveIdCard();
    })
    .finally(() => {
      if (btnSync) {
        btnSync.innerHTML = '<i class="fas fa-sync-alt"></i>';
        btnSync.disabled = false;
      }
    });
}

function capitalize(s) {
  if (!s) return '';
  return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase();
}

function updateAvatarPreview(url) {
  if (!url) return;
  const img1 = document.getElementById('avatarPreview');
  const img2 = document.getElementById('liveCardFrontPhoto');
  if (img1) {
    img1.onerror = function() { this.onerror = null; this.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg'; };
    img1.src = url;
  }
  if (img2) {
    img2.onerror = function() { this.onerror = null; this.src = '<?= BASE_URL ?>assets/images/sample_id_avatar.svg'; };
    img2.src = url;
  }
}

function previewUploadedFile(e) {
  const file = e.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = function(evt) {
      updateAvatarPreview(evt.target.result);
      const googleAvatarInput = document.getElementById('google_avatar_url');
      if (googleAvatarInput) googleAvatarInput.value = '';
      const choiceCustom = document.getElementById('choiceCustom');
      if (choiceCustom) choiceCustom.checked = true;
    }
    reader.readAsDataURL(file);
  }
}

function previewUploadedSignature(e) {
  const file = e.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = function(evt) {
      const sigImg = document.getElementById('sigLivePreviewImg');
      const cardSig = document.getElementById('liveCardBackSigImg');
      if (sigImg) sigImg.src = evt.target.result;
      if (cardSig) cardSig.src = evt.target.result;
      const sigData = document.getElementById('signature_data');
      if (sigData) sigData.value = evt.target.result;
    }
    reader.readAsDataURL(file);
  }
}

// Live ID Card updates (Generic template defaults when empty)
function updateLiveIdCard() {
  const rawLast = (document.getElementById('last_name')?.value || '').trim();
  const rawFirst = (document.getElementById('first_name')?.value || '').trim();
  const rawMid = (document.getElementById('middle_name')?.value || '').trim();
  const rawSuffix = (document.getElementById('suffix')?.value || '').trim();
  
  let formattedName = 'SURNAME, FIRSTNAME M.';
  if (rawLast || rawFirst) {
    const lastName = (rawLast || 'SURNAME').toUpperCase();
    const firstName = (rawFirst || 'FIRSTNAME').toUpperCase();
    let mid = rawMid ? rawMid.toUpperCase() : '';
    if (mid && !mid.endsWith('.')) mid += '.';
    const suffix = rawSuffix ? (' ' + rawSuffix.toUpperCase()) : '';
    formattedName = `${lastName}, ${firstName}${mid ? ' ' + mid : ''}${suffix}`;
  }
  
  const nameBadge = document.getElementById('namePreviewBadge');
  if (nameBadge) nameBadge.textContent = formattedName;

  const cardName = document.getElementById('liveCardFrontName');
  if (cardName) cardName.textContent = formattedName;

  const rawId = (document.getElementById('id_number')?.value || '').trim();
  const role = document.getElementById('applicant_type')?.value || 'Student';
  const prefix = (role === 'Student' ? 'Student No. ' : 'Employee No. ');
  const cardNo = document.getElementById('liveCardFrontNo');
  if (cardNo) {
    cardNo.textContent = prefix + (rawId ? rawId.toUpperCase() : 'YYYY-XXXXX');
  }

  // Emergency fields on back (Generic placeholder defaults)
  const rawEmName = (document.getElementById('emergency_contact_person')?.value || '').trim();
  const rawEmNo = (document.getElementById('emergency_contact_no')?.value || '').trim();
  const rawEmAddr = (document.getElementById('emergency_address')?.value || '').trim();

  const liveEmName = document.getElementById('liveCardBackEmergencyName');
  if (liveEmName) liveEmName.textContent = rawEmName ? rawEmName.toUpperCase() : '[NAME OF PARENT / GUARDIAN]';

  const liveEmNo = document.getElementById('liveCardBackEmergencyNo');
  if (liveEmNo) liveEmNo.textContent = rawEmNo ? rawEmNo : '09XXXXXXXXX';

  const liveEmAddr = document.getElementById('liveCardBackEmergencyAddr');
  if (liveEmAddr) liveEmAddr.textContent = rawEmAddr ? rawEmAddr.toUpperCase() : '[PERMANENT HOME ADDRESS / LOCATION]';

  const relDateField = document.getElementById('release_date');
  let relDateStr = 'OCTOBER 19, 2026';
  if (relDateField && relDateField.value) {
    const d = new Date(relDateField.value + 'T00:00:00');
    if (!isNaN(d.getTime())) {
      const monthNames = ["JANUARY", "FEBRUARY", "MARCH", "APRIL", "MAY", "JUNE", "JULY", "AUGUST", "SEPTEMBER", "OCTOBER", "NOVEMBER", "DECEMBER"];
      relDateStr = `${monthNames[d.getMonth()]} ${d.getDate()}, ${d.getFullYear()}`;
    }
  }

  const liveRelDate = document.getElementById('liveCardBackReleaseDate');
  if (liveRelDate) liveRelDate.textContent = relDateStr;

  const relPreview = document.getElementById('releaseDatePreviewText');
  if (relPreview) relPreview.textContent = relDateStr;
}

// Interactive HTML5 Signature Canvas
let canvas, ctx, isDrawing = false;

function initSignaturePad() {
  canvas = document.getElementById('signaturePad');
  if (!canvas) return;
  ctx = canvas.getContext('2d');
  
  // Set resolution
  const rect = canvas.getBoundingClientRect();
  canvas.width = rect.width * 2;
  canvas.height = rect.height * 2;
  ctx.scale(2, 2);

  ctx.strokeStyle = '#0f172a';
  ctx.lineWidth = 2.4;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';

  function getPos(e) {
    const r = canvas.getBoundingClientRect();
    if (e.touches && e.touches.length > 0) {
      return {
        x: e.touches[0].clientX - r.left,
        y: e.touches[0].clientY - r.top
      };
    }
    return {
      x: e.clientX - r.left,
      y: e.clientY - r.top
    };
  }

  function startDraw(e) {
    isDrawing = true;
    const pos = getPos(e);
    ctx.beginPath();
    ctx.moveTo(pos.x, pos.y);
    e.preventDefault();
  }

  function draw(e) {
    if (!isDrawing) return;
    const pos = getPos(e);
    ctx.lineTo(pos.x, pos.y);
    ctx.stroke();
    e.preventDefault();
  }

  function endDraw() {
    if (isDrawing) {
      isDrawing = false;
      syncSignatureToForm();
    }
  }

  canvas.addEventListener('mousedown', startDraw);
  canvas.addEventListener('mousemove', draw);
  window.addEventListener('mouseup', endDraw);

  canvas.addEventListener('touchstart', startDraw, { passive: false });
  canvas.addEventListener('touchmove', draw, { passive: false });
  window.addEventListener('touchend', endDraw);
}

function clearSignaturePad() {
  if (!canvas || !ctx) return;
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  const sigData = document.getElementById('signature_data');
  if (sigData) sigData.value = '';
  const sigImg = document.getElementById('sigLivePreviewImg');
  const cardSig = document.getElementById('liveCardBackSigImg');
  if (sigImg) sigImg.src = '<?= BASE_URL ?>assets/images/sample_id_signature.svg';
  if (cardSig) cardSig.src = '<?= BASE_URL ?>assets/images/sample_id_signature.svg';
}

function syncSignatureToForm() {
  if (!canvas) return;
  const dataUrl = canvas.toDataURL('image/png');
  const sigData = document.getElementById('signature_data');
  if (sigData) sigData.value = dataUrl;
  const sigImg = document.getElementById('sigLivePreviewImg');
  const cardSig = document.getElementById('liveCardBackSigImg');
  if (sigImg) sigImg.src = dataUrl;
  if (cardSig) cardSig.src = dataUrl;
}

// Webcam Snapshot Modal Handler for Photo
let photoWebcamStream = null;

function openPhotoCameraModal() {
  const modalEl = document.getElementById('photoWebcamModal');
  if (!modalEl) return;
  const modal = new bootstrap.Modal(modalEl);
  modal.show();

  const video = document.getElementById('webcamVideo');
  navigator.mediaDevices.getUserMedia({ video: { width: 480, height: 600, facingMode: 'user' } })
    .then(stream => {
      photoWebcamStream = stream;
      if (video) {
        video.srcObject = stream;
        video.play();
      }
    })
    .catch(err => {
      alert('Unable to access webcam: ' + err.message + '\nPlease ensure camera permission is allowed or use file upload.');
      modal.hide();
    });
}

function stopPhotoWebcam() {
  if (photoWebcamStream) {
    photoWebcamStream.getTracks().forEach(track => track.stop());
    photoWebcamStream = null;
  }
}

function captureWebcamPhoto() {
  const video = document.getElementById('webcamVideo');
  if (!video) return;

  const snapCanvas = document.createElement('canvas');
  snapCanvas.width = 300;
  snapCanvas.height = 360;
  const snapCtx = snapCanvas.getContext('2d');
  
  // Center-crop video to 2x2 portrait ratio
  const vRatio = video.videoWidth / video.videoHeight;
  const tRatio = 300 / 360;
  let sx = 0, sy = 0, sw = video.videoWidth, sh = video.videoHeight;
  if (vRatio > tRatio) {
    sw = video.videoHeight * tRatio;
    sx = (video.videoWidth - sw) / 2;
  } else {
    sh = video.videoWidth / tRatio;
    sy = (video.videoHeight - sh) / 2;
  }

  snapCtx.drawImage(video, sx, sy, sw, sh, 0, 0, 300, 360);
  const dataUrl = snapCanvas.toDataURL('image/jpeg', 0.92);

  // Put into form hidden input
  let hiddenCamInput = document.getElementById('photo_webcam_data');
  if (!hiddenCamInput) {
    hiddenCamInput = document.createElement('input');
    hiddenCamInput.type = 'hidden';
    hiddenCamInput.name = 'photo_webcam_data';
    hiddenCamInput.id = 'photo_webcam_data';
    document.getElementById('registrationForm').appendChild(hiddenCamInput);
  }
  hiddenCamInput.value = dataUrl;

  const choiceCustom = document.getElementById('choiceCustom');
  if (choiceCustom) choiceCustom.checked = true;

  updateAvatarPreview(dataUrl);
  updateLiveIdCard();

  stopPhotoWebcam();
  const modalEl = document.getElementById('photoWebcamModal');
  const modal = bootstrap.Modal.getInstance(modalEl);
  if (modal) modal.hide();
}

// Initialise on DOM Ready
document.addEventListener('DOMContentLoaded', () => {
  const colSelect = document.getElementById('collegeSelect');
  if (colSelect && colSelect.value) {
    updateCourses(colSelect.value);
  }
  initSignaturePad();
  updateLiveIdCard();

  // If prefilled ID exists, trigger update
  const prefill = '<?= addslashes($prefillId) ?>';
  if (prefill) {
    updateLiveIdCard();
  }

  // Stop camera when webcam modal closes
  const modalEl = document.getElementById('photoWebcamModal');
  if (modalEl) {
    modalEl.addEventListener('hidden.bs.modal', stopPhotoWebcam);
  }
});
</script>

<!-- WEBCAM 2x2 PHOTO CAPTURE MODAL -->
<div class="modal fade" id="photoWebcamModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow-lg">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title fw-bold"><i class="fas fa-camera me-2"></i> Take 2x2 Portrait Photo</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="stopPhotoWebcam()"></button>
      </div>
      <div class="modal-body text-center p-4">
        <div class="position-relative d-inline-block rounded-3 overflow-hidden border border-3 border-success mb-3 shadow" style="width: 280px; height: 336px; background: #0f172a;">
          <video id="webcamVideo" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover;"></video>
          <!-- 2x2 face guideline frame -->
          <div class="position-absolute top-50 start-50 translate-middle border border-warning border-opacity-75 rounded-pill pointer-events-none" style="width: 160px; height: 210px;"></div>
        </div>
        <p class="small text-muted mb-0">Center your face inside the guideline frame and click Capture.</p>
      </div>
      <div class="modal-footer justify-content-between bg-light">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" onclick="stopPhotoWebcam()">Cancel</button>
        <button type="button" class="btn btn-success fw-bold px-4" onclick="captureWebcamPhoto()">
          <i class="fas fa-camera me-1"></i> Capture Photo
        </button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
