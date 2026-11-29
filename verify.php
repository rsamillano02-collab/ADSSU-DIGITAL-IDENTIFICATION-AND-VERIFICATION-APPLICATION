<?php
$pageTitle = "ID Verification - ADSSU Portal";
require_once __DIR__ . '/includes/header.php';

$query = extractVerificationQuery($_GET['query'] ?? $_GET['token'] ?? $_GET['id'] ?? '');
$result = null;
$verificationStatus = null; // 'Valid', 'Expired', 'Revoked', 'Suspended', 'Invalid'
$holderType = null;
$statusRemarks = '';

if (!empty($query)) {
    // 1. Check if token or ID matches a Student
    $stmt = $pdo->prepare("
        SELECT 
            s.*, 
            c.name AS college_name, c.code AS college_code,
            p.name AS program_name, p.code AS program_code, p.major AS program_major,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date, 
            ic.status AS card_status, ic.qr_token AS card_token
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
        WHERE s.qr_token = ? OR s.student_id = ? OR ic.card_number = ? OR ic.qr_token = ?
        LIMIT 1
    ");
    $stmt->execute([$query, $query, $query, $query]);
    $studentData = $stmt->fetch();

    if ($studentData) {
        $holderType = 'Student';
        $result = $studentData;
        $today = date('Y-m-d');

        if ($studentData['status'] === 'Pending' || ($studentData['card_status'] ?? '') === 'Pending') {
            $verificationStatus = 'Pending';
            $statusRemarks = 'Your ID registration has been submitted and is currently UNDER REVIEW by the Office of the University Registrar. Campus gate entrance is not yet permitted until an administrator approves and activates your record.';
        } elseif ($studentData['status'] === 'Suspended') {
            $verificationStatus = 'Suspended';
            $statusRemarks = 'Student privileges are currently suspended by the Office of Student Affairs (OSA).';
        } elseif ($studentData['card_status'] === 'Lost') {
            $verificationStatus = 'Revoked';
            $statusRemarks = 'This ID Card has been formally reported as LOST and is no longer valid.';
        } elseif ($studentData['card_status'] === 'Revoked') {
            $verificationStatus = 'Revoked';
            $statusRemarks = 'This ID Card has been revoked by the University Administration.';
        } elseif (!empty($studentData['expiry_date']) && $studentData['expiry_date'] < $today) {
            $verificationStatus = 'Expired';
            $statusRemarks = 'This ID Card has expired. The holder must apply for renewal.';
        } elseif ($studentData['status'] === 'Active') {
            $verificationStatus = 'Valid';
            $statusRemarks = 'Officially enrolled and recognized bona fide student of Agusan del Sur State University.';
        } else {
            $verificationStatus = 'Invalid';
            $statusRemarks = 'Student status is marked as ' . $studentData['status'];
        }

        // Log Verification
        $fullName = $studentData['first_name'] . ' ' . $studentData['last_name'];
        logVerification($pdo, $studentData['student_id'], $fullName, 'Student', 'Public_Portal', 'Web Verification Portal', $verificationStatus, 'Public User', $statusRemarks);

    } else {
        // 2. Check Faculty / Staff
        $stmtFac = $pdo->prepare("
            SELECT 
                f.*,
                ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date, 
                ic.status AS card_status, ic.qr_token AS card_token
            FROM faculty_staff f
            LEFT JOIN id_cards ic ON ic.member_identifier = f.employee_id
            WHERE f.qr_token = ? OR f.employee_id = ? OR ic.card_number = ? OR ic.qr_token = ?
            LIMIT 1
        ");
        $stmtFac->execute([$query, $query, $query, $query]);
        $facData = $stmtFac->fetch();

        if ($facData) {
            $holderType = 'Faculty/Staff';
            $result = $facData;
            $today = date('Y-m-d');

            if ($facData['status'] === 'Pending' || ($facData['card_status'] ?? '') === 'Pending') {
                $verificationStatus = 'Pending';
                $statusRemarks = 'Personnel ID registration is currently UNDER REVIEW by the University Administrator / HR.';
            } elseif ($facData['status'] === 'Resigned' || $facData['status'] === 'Retired') {
                $verificationStatus = 'Revoked';
                $statusRemarks = 'Personnel is no longer in active university service (' . $facData['status'] . ').';
            } elseif ($facData['card_status'] === 'Lost') {
                $verificationStatus = 'Revoked';
                $statusRemarks = 'This Employee ID Card has been reported LOST.';
            } elseif (!empty($facData['expiry_date']) && $facData['expiry_date'] < $today) {
                $verificationStatus = 'Expired';
                $statusRemarks = 'This Faculty/Staff ID Card has expired.';
            } elseif ($facData['status'] === 'Active') {
                $verificationStatus = 'Valid';
                $statusRemarks = 'Active Personnel / Faculty member of Agusan del Sur State University.';
            } else {
                $verificationStatus = 'Invalid';
                $statusRemarks = 'Personnel status is marked as ' . $facData['status'];
            }

            // Log Verification
            $fullName = $facData['first_name'] . ' ' . $facData['last_name'];
            logVerification($pdo, $facData['employee_id'], $fullName, 'Faculty', 'Public_Portal', 'Web Verification Portal', $verificationStatus, 'Public User', $statusRemarks);
        } else {
            // 3. Also check if there is an unapproved request in id_requests
            $stmtReq = $pdo->prepare("
                SELECT * FROM id_requests 
                WHERE (id_number = ? OR tracking_number = ?) 
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmtReq->execute([$query, $query]);
            $pendingReq = $stmtReq->fetch();

            if ($pendingReq && in_array($pendingReq['status'], ['Pending', 'Under Review'])) {
                $verificationStatus = 'Pending';
                $holderType = $pendingReq['applicant_type'];
                $statusRemarks = 'Your ID registration application is currently UNDER REVIEW by the Office of the University Registrar (Tracking Ref: ' . $pendingReq['tracking_number'] . '). Gate access will be enabled once your registration is approved by the administrator.';
                $result = [
                    'first_name'        => $pendingReq['full_name'],
                    'last_name'         => '',
                    'middle_name'       => '',
                    'suffix'            => '',
                    'student_id'        => $pendingReq['id_number'],
                    'employee_id'       => $pendingReq['id_number'],
                    'photo'             => $pendingReq['photo_file'] ?? 'default_avatar.png',
                    'google_avatar_url' => '',
                    'program_name'      => $pendingReq['course_or_position'],
                    'college_name'      => $pendingReq['college_or_dept'],
                    'year_level'        => 'Registration Under Review',
                    'campus'            => 'Bunawan Main Campus',
                    'card_ay'           => $sys['academic_year'] ?? '2024-2025',
                    'expiry_date'       => null,
                    'qr_token'          => 'PENDING_APPROVAL'
                ];
                logVerification($pdo, $pendingReq['id_number'], $pendingReq['full_name'], $pendingReq['applicant_type'], 'Public_Portal', 'Web Verification Portal', 'Pending', 'Public User', $statusRemarks);
            } else {
                $verificationStatus = 'Invalid';
                $statusRemarks = 'No matching student or personnel record was found in the ADSSU registry for this token or ID.';
                logVerification($pdo, $query, 'Unknown Holder', 'Unknown', 'Public_Portal', 'Web Verification Portal', 'Invalid', 'Public User', 'Search query returned no record');
            }
        }
    }
}
?>

<div class="container py-3 py-md-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      
      <!-- Verification Search Bar -->
      <div class="card shadow-sm border-0 mb-4 p-4 rounded-4">
        <h4 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
          <i class="fas fa-shield-alt text-success"></i> Official ID Verification
        </h4>
        <p class="text-muted small mb-3">
          Authenticate student and employee identity credentials against the Agusan del Sur State University centralized digital registry.
        </p>

        <form action="<?= BASE_URL ?>verify.php" method="GET" class="d-flex gap-2">
          <div class="input-group">
            <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="query" class="form-control border-start-0" placeholder="Scan QR code token or enter Student/Employee ID" value="<?= htmlspecialchars($query) ?>" required autofocus>
          </div>
          <button type="submit" class="btn btn-adssu px-4">Verify</button>
        </form>
      </div>

      <?php if (!empty($query)): ?>
        <?php if ($verificationStatus === 'Valid'): ?>
          <!-- VALID VERIFIED ADSSUNIAN -->
          <div class="card verify-result-card card-valid border-0 mb-4 shadow-lg">
            <div class="verify-header-valid">
              <div class="mb-2">
                <i class="fas fa-check-circle fa-4x text-white"></i>
              </div>
              <h2 class="fw-bold mb-1 text-white">VERIFIED ADSSUNIAN - ACCESS GRANTED</h2>
              <p class="mb-0 text-white-50 fw-semibold text-uppercase" style="letter-spacing: 1px; font-size: 0.95rem;">
                <i class="fas fa-door-open me-1 text-warning"></i> You may now proceed to the entrance gate
              </p>
            </div>

            <div class="card-body p-4 bg-white">
              <div class="alert alert-success d-flex align-items-center justify-content-between flex-wrap gap-2 py-2 mb-4">
                <div class="d-flex align-items-center gap-2">
                  <i class="fas fa-shield-check fs-4 text-success"></i>
                  <span class="small fw-semibold"><?= htmlspecialchars($statusRemarks) ?></span>
                </div>
                <span class="badge bg-success text-uppercase px-3 py-2"><i class="fas fa-check me-1"></i> Authorized Entry</span>
              </div>

              <!-- Campus Gate Access Pass -->
              <div class="p-3 mb-4 rounded-3 border border-success border-opacity-25 bg-success bg-opacity-10 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                  <small class="text-uppercase fw-bold text-success d-block" style="font-size: 0.72rem;">Authorized Entrance Checkpoints</small>
                  <strong class="text-dark small"><i class="fas fa-map-marker-alt text-success me-1"></i> Main Gate &bull; CEIT Building Gate &bull; RIDE Gate (ICT Building)</strong>
                </div>
                <span class="badge bg-success">Status: CLEAR TO ENTER</span>
              </div>

              <div class="row align-items-center g-4">
                <div class="col-sm-4 text-center">
                  <div class="position-relative d-inline-block">
                    <?php
                    $photoSrc = !empty($result['google_avatar_url']) ? $result['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($result['photo']) ? $result['photo'] : 'default_avatar.png');
                    ?>
                    <img src="<?= htmlspecialchars($photoSrc) ?>" 
                         alt="Holder Photo" 
                         class="photo-avatar-lg shadow" 
                         onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                    <span class="position-absolute bottom-0 end-0 bg-success text-white p-2 rounded-circle border border-2 border-white shadow" title="Verified Adssunian">
                      <i class="fas fa-check" style="font-size: 12px;"></i>
                    </span>
                  </div>
                  <div class="mt-3">
                    <span class="badge bg-success text-uppercase px-3 py-2 fw-bold" style="letter-spacing: 0.5px;">
                      <i class="fas fa-id-badge me-1"></i> <?= htmlspecialchars($holderType) ?>
                    </span>
                  </div>
                </div>

                <div class="col-sm-8">
                  <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Official Complete Name (ID Format)</small>
                  <h3 class="fw-bold text-success mb-1">
                    <?= htmlspecialchars(formatAdssuCardName($result['last_name'] ?? '', $result['first_name'] ?? '', $result['middle_name'] ?? '', $result['suffix'] ?? '')) ?>
                  </h3>
                  <div class="text-dark fw-bold font-monospace fs-5 mb-3">
                    <i class="fas fa-id-badge text-success me-1"></i><?= $holderType === 'Student' ? 'Student No. ' . htmlspecialchars($result['student_id']) : 'Employee No. ' . htmlspecialchars($result['employee_id']) ?>
                  </div>

                  <table class="table table-sm table-borderless small mb-0">
                    <tbody>
                      <?php if ($holderType === 'Student'): ?>
                        <tr>
                          <td class="text-muted fw-semibold" style="width: 140px;">Program / Degree:</td>
                          <td class="fw-bold text-dark"><?= htmlspecialchars($result['program_name'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                          <td class="text-muted fw-semibold">College:</td>
                          <td class="fw-semibold text-dark"><?= htmlspecialchars($result['college_name'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                          <td class="text-muted fw-semibold">Year Level:</td>
                          <td><span class="badge bg-secondary"><?= htmlspecialchars($result['year_level'] ?? 'N/A') ?></span></td>
                        </tr>
                      <?php else: ?>
                        <tr>
                          <td class="text-muted fw-semibold" style="width: 140px;">Department / Office:</td>
                          <td class="fw-bold text-dark"><?= htmlspecialchars($result['department'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                          <td class="text-muted fw-semibold">Designation:</td>
                          <td class="fw-semibold text-dark"><?= htmlspecialchars($result['designation'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                          <td class="text-muted fw-semibold">Role Classification:</td>
                          <td><span class="badge bg-secondary"><?= htmlspecialchars($result['role_type'] ?? 'Faculty') ?></span></td>
                        </tr>
                      <?php endif; ?>
                      <tr>
                        <td class="text-muted fw-semibold">Campus:</td>
                        <td><?= htmlspecialchars($result['campus'] ?? 'Bunawan Main Campus') ?></td>
                      </tr>
                      <tr>
                        <td class="text-muted fw-semibold">Academic Year:</td>
                        <td><span class="badge bg-warning text-dark fw-bold"><?= htmlspecialchars($result['card_ay'] ?? $sys['academic_year']) ?></span></td>
                      </tr>
                      <tr>
                        <td class="text-muted fw-semibold">Credential Validity:</td>
                        <td class="text-success fw-bold"><?= formatDate($result['expiry_date'] ?? date('Y-12-31', strtotime('+3 years'))) ?></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <hr class="my-4 no-print">

              <!-- Security Hash & Tamper-proof stamp -->
              <div class="p-3 bg-light rounded-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small no-print">
                <div>
                  <div class="text-muted fw-bold text-uppercase" style="font-size: 0.68rem;">Verification Timestamp</div>
                  <div class="fw-semibold text-dark"><?= date('F d, Y &bull; h:i:s A') ?></div>
                </div>
                <div>
                  <div class="text-muted fw-bold text-uppercase" style="font-size: 0.68rem;">Security Token Hash</div>
                  <div class="font-monospace text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($result['qr_token'] ?? 'N/A') ?></div>
                </div>
                <div>
                  <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                    <i class="fas fa-print me-1"></i> Print Verification Proof
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- ================= DEDICATED OFFICIAL PRINT CERTIFICATE / GATE PASS ================= -->
          <div class="verify-print-certificate d-none d-print-block">
            <!-- Institutional Header -->
            <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
              <div class="d-flex align-items-center gap-3">
                <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="65" height="65" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
                <div>
                  <div class="small text-uppercase text-muted fw-bold" style="letter-spacing: 0.5px;">Republic of the Philippines</div>
                  <h4 class="fw-bold mb-0 text-dark" style="font-family: serif; letter-spacing: 0.5px;">AGUSAN DEL SUR STATE UNIVERSITY</h4>
                  <div class="small text-muted">San Teodoro, Bunawan, Agusan del Sur, Philippines 8506</div>
                  <div class="small fw-bold text-success text-uppercase" style="letter-spacing: 0.5px;">Office of the University Registrar &amp; Security Office</div>
                </div>
              </div>
              <div class="text-center">
                <img src="<?= getQrCodeUrl($verificationUrl ?? (BASE_URL . 'verify.php?query=' . urlencode($query)), 90) ?>" alt="QR" width="75" height="75" class="border p-1 rounded">
                <div style="font-size: 0.6rem;" class="text-muted text-uppercase fw-bold mt-1">Verified Token</div>
              </div>
            </div>

            <!-- Pass Title & Status Clearance -->
            <div class="p-2 px-3 rounded bg-light border border-success mb-3 d-flex justify-content-between align-items-center">
              <div>
                <h5 class="fw-bold mb-0 text-success">OFFICIAL DIGITAL GATE ACCESS CLEARANCE</h5>
                <div class="small text-muted fw-semibold">STATUS: <strong>VERIFIED ADSSUNIAN — ACCESS GRANTED</strong></div>
              </div>
              <span class="badge bg-success text-uppercase px-3 py-2 fs-6">AUTHORIZED ENTRY</span>
            </div>

            <!-- Details Section -->
            <div class="row align-items-start g-3 mb-3">
              <div class="col-3 text-center">
                <img src="<?= htmlspecialchars($photoSrc) ?>" alt="Photo" width="110" height="135" class="border border-2 border-dark rounded object-fit-cover shadow-sm mb-1" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
                <div class="fw-bold small text-uppercase text-success"><?= htmlspecialchars($holderType) ?></div>
              </div>
              <div class="col-9">
                <h4 class="fw-bold text-dark mb-0"><?= htmlspecialchars(formatAdssuCardName($result['last_name'] ?? '', $result['first_name'] ?? '', $result['middle_name'] ?? '', $result['suffix'] ?? '')) ?></h4>
                <div class="text-success font-monospace fw-bold fs-6 mb-2">
                  <?= $holderType === 'Student' ? 'Student No. ' . htmlspecialchars($result['student_id']) : 'Employee No. ' . htmlspecialchars($result['employee_id']) ?>
                </div>

                <table class="table table-sm table-bordered small mb-0">
                  <tbody>
                    <?php if ($holderType === 'Student'): ?>
                      <tr>
                        <th class="bg-light text-muted" style="width: 140px;">Program / Degree:</th>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($result['program_name'] ?? 'N/A') ?></td>
                        <th class="bg-light text-muted" style="width: 110px;">Year Level:</th>
                        <td><?= htmlspecialchars($result['year_level'] ?? 'N/A') ?></td>
                      </tr>
                      <tr>
                        <th class="bg-light text-muted">College:</th>
                        <td colspan="3"><?= htmlspecialchars($result['college_name'] ?? 'N/A') ?></td>
                      </tr>
                    <?php else: ?>
                      <tr>
                        <th class="bg-light text-muted" style="width: 140px;">Department:</th>
                        <td class="fw-bold text-dark"><?= htmlspecialchars($result['department'] ?? 'N/A') ?></td>
                        <th class="bg-light text-muted" style="width: 110px;">Designation:</th>
                        <td><?= htmlspecialchars($result['designation'] ?? 'N/A') ?></td>
                      </tr>
                    <?php endif; ?>
                    <tr>
                      <th class="bg-light text-muted">Campus:</th>
                      <td><?= htmlspecialchars($result['campus'] ?? 'Bunawan Main Campus') ?></td>
                      <th class="bg-light text-muted">Academic Year:</th>
                      <td><?= htmlspecialchars($result['card_ay'] ?? $sys['academic_year']) ?></td>
                    </tr>
                    <tr>
                      <th class="bg-light text-muted">Clearance Gates:</th>
                      <td colspan="3" class="fw-bold text-success">Main Gate &bull; CEIT Building Gate &bull; RIDE Gate (ICT Building)</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- Signatory & Audit Footer -->
            <div class="border-top pt-3 d-flex justify-content-between align-items-end small text-muted">
              <div>
                <div><strong>Verification Timestamp:</strong> <?= date('F d, Y &bull; h:i:s A') ?></div>
                <div><strong>Security Token Hash:</strong> <span class="font-monospace"><?= htmlspecialchars($result['qr_token'] ?? 'N/A') ?></span></div>
                <div class="mt-1" style="font-size: 0.7rem;">System-generated official security clearance from Agusan del Sur State University.</div>
              </div>
              <div class="text-center" style="min-width: 180px;">
                <img src="<?= BASE_URL ?>assets/images/president_sig.png" alt="Sig" height="32" class="mb-1" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/president_sig.svg'">
                <div class="fw-bold text-dark border-top pt-1" style="font-size: 0.75rem;">JOY C. CAPISTRANO</div>
                <div style="font-size: 0.65rem;">University President</div>
              </div>
            </div>
          </div>

        <?php elseif ($verificationStatus === 'Pending'): ?>
          <!-- REGISTRATION UNDER REVIEW -->
          <div class="card verify-result-card card-pending border-0 mb-4 shadow-lg">
            <div class="verify-header-pending">
              <div class="mb-2">
                <i class="fas fa-hourglass-half fa-4x text-white"></i>
              </div>
              <h2 class="fw-bold mb-1 text-white">REGISTRATION UNDER REVIEW</h2>
              <p class="mb-0 text-white-50 fw-semibold text-uppercase" style="letter-spacing: 1px; font-size: 0.95rem;">
                <i class="fas fa-user-clock me-1 text-warning"></i> Access Hold &bull; Pending Administrator Review &amp; Approval
              </p>
            </div>

            <div class="card-body p-4 bg-white">
              <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 mb-4">
                <div class="d-flex align-items-center gap-2">
                  <i class="fas fa-exclamation-circle fs-4 text-warning"></i>
                  <div>
                    <strong class="d-block text-dark">Application Status: Under Review</strong>
                    <span class="small text-muted"><?= htmlspecialchars((string)($statusRemarks ?? '')) ?></span>
                  </div>
                </div>
                <span class="badge bg-warning text-dark text-uppercase px-3 py-2 fw-bold">
                  <i class="fas fa-clock me-1"></i> Awaiting Approval
                </span>
              </div>

              <!-- Gate Hold Notice -->
              <div class="p-3 mb-4 rounded-3 border border-warning border-opacity-50 bg-warning bg-opacity-10 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                  <small class="text-uppercase fw-bold text-dark d-block" style="font-size: 0.72rem;">Entrance Gate Clearance</small>
                  <strong class="text-danger small"><i class="fas fa-ban text-danger me-1"></i> Gate Access Held &bull; Registration Not Yet Activated</strong>
                </div>
                <span class="badge bg-danger">Status: ACCESS HOLD</span>
              </div>

              <div class="row align-items-center g-4">
                <div class="col-sm-4 text-center">
                  <div class="position-relative d-inline-block">
                    <?php
                    $photoSrc = !empty($result['google_avatar_url']) ? $result['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($result['photo']) ? $result['photo'] : 'default_avatar.png');
                    ?>
                    <img src="<?= htmlspecialchars((string)$photoSrc) ?>" 
                         alt="Applicant Photo" 
                         class="photo-avatar-lg shadow" 
                         onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/sample_id_avatar.svg'">
                    <span class="position-absolute bottom-0 end-0 bg-warning text-dark p-2 rounded-circle border border-2 border-white shadow" title="Registration Under Review">
                      <i class="fas fa-clock" style="font-size: 12px;"></i>
                    </span>
                  </div>
                  <div class="mt-3">
                    <span class="badge bg-warning text-dark text-uppercase px-3 py-2 fw-bold" style="letter-spacing: 0.5px;">
                      <i class="fas fa-id-badge me-1"></i> <?= htmlspecialchars((string)($holderType ?? 'Applicant')) ?> (Pending)
                    </span>
                  </div>
                </div>

                <div class="col-sm-8">
                  <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">Official Applicant Name (ID Format)</small>
                  <h3 class="fw-bold text-dark mb-1">
                    <?= htmlspecialchars(formatAdssuCardName($result['last_name'] ?? '', $result['first_name'] ?? '', $result['middle_name'] ?? '', $result['suffix'] ?? '')) ?>
                  </h3>
                  <div class="text-warning fw-bold font-monospace fs-5 mb-3">
                    <i class="fas fa-id-badge text-warning me-1"></i><?= $holderType === 'Student' ? 'Student No. ' . htmlspecialchars((string)($result['student_id'] ?? '')) : 'Employee No. ' . htmlspecialchars((string)($result['employee_id'] ?? '')) ?>
                  </div>

                  <table class="table table-sm table-borderless small mb-0">
                    <tbody>
                      <tr>
                        <td class="text-muted fw-semibold" style="width: 140px;">Program / Role:</td>
                        <td class="fw-bold text-dark"><?= htmlspecialchars((string)($result['program_name'] ?? $result['designation'] ?? 'Pending Review')) ?></td>
                      </tr>
                      <tr>
                        <td class="text-muted fw-semibold">College / Department:</td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars((string)($result['college_name'] ?? $result['department'] ?? 'Pending Review')) ?></td>
                      </tr>
                      <tr>
                        <td class="text-muted fw-semibold">Campus:</td>
                        <td><?= htmlspecialchars((string)($result['campus'] ?? 'Bunawan Main Campus')) ?></td>
                      </tr>
                      <tr>
                        <td class="text-muted fw-semibold">Registration Status:</td>
                        <td><span class="badge bg-warning text-dark fw-bold"><i class="fas fa-hourglass-half me-1"></i> Pending University Approval</span></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="p-4 bg-light rounded-3 text-start mt-4 border">
                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-info-circle text-primary me-2"></i> What happens next?</h6>
                <p class="small text-muted mb-0">
                  Your registration information has been securely stored in the university registry. Once the Office of the University Registrar or System Administrator reviews and approves your submission, your status will turn to <strong>VERIFIED ADSSUNIAN</strong>, and access will be immediately cleared at the <strong>Main Gate</strong>, <strong>CEIT Building Gate</strong>, and <strong>RIDE Gate</strong>.
                </p>
              </div>

              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                <a href="<?= BASE_URL ?>track_request.php?tracking=<?= urlencode((string)($result['student_id'] ?? $result['employee_id'] ?? '')) ?>" class="btn btn-outline-warning text-dark fw-bold btn-sm">
                  <i class="fas fa-search-location me-1"></i> Track Registration Progress
                </a>
                <a href="<?= BASE_URL ?>verify.php" class="btn btn-outline-secondary btn-sm">
                  <i class="fas fa-redo me-1"></i> Verify Another ID
                </a>
              </div>
            </div>
          </div>

        <?php else: ?>
          <!-- THIS ID IS NOT A VERIFIED ADSSUNIAN -->
          <div class="card verify-result-card card-invalid border-0 mb-4 shadow-lg">
            <div class="verify-header-invalid">
              <div class="mb-2">
                <i class="fas fa-times-circle fa-4x text-white"></i>
              </div>
              <h2 class="fw-bold mb-1 text-white">THIS ID IS NOT A VERIFIED ADSSUNIAN</h2>
              <p class="mb-0 text-white-50 fw-semibold text-uppercase" style="letter-spacing: 1px; font-size: 0.95rem;">
                <i class="fas fa-ban me-1 text-warning"></i> Access Denied &bull; Entry Not Permitted Through Gate
              </p>
            </div>

            <div class="card-body p-4 bg-white text-center">
              <div class="alert alert-danger py-3 mb-4 text-start">
                <h6 class="fw-bold mb-1 text-danger"><i class="fas fa-exclamation-triangle me-1"></i> Unregistered or Invalid Credential</h6>
                <p class="small mb-0">
                  The scanned ID identifier <strong><?= htmlspecialchars($query) ?></strong> is <strong>NOT</strong> registered in the official Agusan del Sur State University Digital Identity Registry.
                </p>
                <div class="mt-2 text-danger small fw-semibold">
                  <?= htmlspecialchars($statusRemarks) ?>
                </div>
              </div>

              <div class="p-4 bg-light rounded-3 text-start mb-4 border">
                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-clipboard-check text-success me-2"></i> How to Register and Verify This ID:</h6>
                <ol class="small text-muted mb-0 ps-3">
                  <li class="mb-1">All bona fide students, faculty, and personnel must register their official <strong>@adssu.edu.ph</strong> Google account.</li>
                  <li class="mb-1">Input your complete legal name, ID number, college department, and Google profile picture.</li>
                  <li class="mb-1">Once saved in the database, scanning your ID card or QR code at any gate (<strong>Main Gate</strong>, <strong>CEIT Building Gate</strong>, or <strong>RIDE Gate</strong>) will verify that you are a bona fide Adssunian and grant entry.</li>
                </ol>
              </div>

              <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= BASE_URL ?>apply_id.php?id=<?= urlencode($query) ?>" class="btn btn-adssu-gold btn-lg px-4 shadow fw-bold">
                  <i class="fas fa-id-card-alt me-2"></i> Register This ID Now
                </a>
                <a href="<?= BASE_URL ?>verify.php" class="btn btn-outline-secondary btn-lg px-4">
                  <i class="fas fa-redo me-1"></i> Scan / Search Another ID
                </a>
              </div>
            </div>
          </div>
        <?php endif; ?>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
