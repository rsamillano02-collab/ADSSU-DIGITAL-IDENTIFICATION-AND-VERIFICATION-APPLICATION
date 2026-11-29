<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Public & Guard JSON Verification Endpoint
 */
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$rawQuery = trim($_GET['query'] ?? $_POST['query'] ?? $_GET['token'] ?? '');
$query = extractVerificationQuery($rawQuery);

// Support batch OCR candidates (JSON array or comma-separated)
$candidates = [];
if (!empty($_POST['candidates']) || !empty($_GET['candidates'])) {
    $rawCandidates = $_POST['candidates'] ?? $_GET['candidates'];
    if (is_array($rawCandidates)) {
        $candidates = $rawCandidates;
    } else {
        $decoded = json_decode((string)$rawCandidates, true);
        $candidates = is_array($decoded) ? $decoded : explode(',', (string)$rawCandidates);
    }
}
if ($query !== '') {
    array_unshift($candidates, $query);
}
$candidates = array_values(array_unique(array_filter(array_map('extractVerificationQuery', $candidates))));

if (empty($candidates)) {
    echo json_encode([
        'success' => false,
        'status'  => 'Invalid',
        'message' => 'No identifier or cryptographic token provided.'
    ]);
    exit;
}

$query = $candidates[0];

/**
 * Helper to look up a single candidate across Students, Faculty/Staff, and Pending Requests
 */
function findMemberByQuery(PDO $pdo, string $q) {
    $qCompact = preg_replace('/[\s\-]+/', '', $q);

    // 1. Check Student (exact match first, then compact dash/space-insensitive match on student_id/card_number)
    $stmt = $pdo->prepare("
        SELECT 
            s.*, 
            c.name AS college_name, c.code AS college_code,
            p.name AS program_name, p.code AS program_code,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date, 
            ic.status AS card_status
        FROM students s
        LEFT JOIN departments_colleges c ON s.college_id = c.id
        LEFT JOIN courses_programs p ON s.course_id = p.id
        LEFT JOIN id_cards ic ON ic.member_identifier = s.student_id
        WHERE s.qr_token = ? OR s.student_id = ? OR s.barcode = ? OR ic.card_number = ? OR ic.qr_token = ?
           OR (LENGTH(?) >= 5 AND REPLACE(REPLACE(s.student_id, ' ', ''), '-', '') = ?)
        LIMIT 1
    ");
    $stmt->execute([$q, $q, $q, $q, $q, $qCompact, $qCompact]);
    $student = $stmt->fetch();
    if ($student) {
        return ['type' => 'student', 'data' => $student, 'matched_query' => $q];
    }

    // 2. Check Faculty / Staff
    $stmtFac = $pdo->prepare("
        SELECT 
            f.*,
            ic.card_number, ic.academic_year AS card_ay, ic.issue_date, ic.expiry_date, 
            ic.status AS card_status
        FROM faculty_staff f
        LEFT JOIN id_cards ic ON ic.member_identifier = f.employee_id
        WHERE f.qr_token = ? OR f.employee_id = ? OR ic.card_number = ? OR ic.qr_token = ?
           OR (LENGTH(?) >= 5 AND REPLACE(REPLACE(f.employee_id, ' ', ''), '-', '') = ?)
        LIMIT 1
    ");
    $stmtFac->execute([$q, $q, $q, $q, $qCompact, $qCompact]);
    $fac = $stmtFac->fetch();
    if ($fac) {
        return ['type' => 'faculty', 'data' => $fac, 'matched_query' => $q];
    }

    // 3. Check Pending Requests
    $stmtReq = $pdo->prepare("
        SELECT * FROM id_requests 
        WHERE (id_number = ? OR tracking_number = ? OR (LENGTH(?) >= 5 AND REPLACE(REPLACE(id_number, ' ', ''), '-', '') = ?)) 
        ORDER BY created_at DESC LIMIT 1
    ");
    $stmtReq->execute([$q, $q, $qCompact, $qCompact]);
    $pendingReq = $stmtReq->fetch();
    if ($pendingReq && in_array($pendingReq['status'], ['Pending', 'Under Review'])) {
        return ['type' => 'pending_request', 'data' => $pendingReq, 'matched_query' => $q];
    }

    return null;
}

$match = null;
foreach ($candidates as $cand) {
    $match = findMemberByQuery($pdo, $cand);
    if ($match !== null) {
        $query = $match['matched_query'];
        break;
    }
}

$student = ($match && $match['type'] === 'student') ? $match['data'] : null;

if ($student) {
    $today = date('Y-m-d');
    $verStatus = 'Valid';
    $msg = 'VERIFIED ADSSUNIAN - ACCESS GRANTED. You may now proceed to the entrance gate.';

    if ($student['status'] === 'Pending' || ($student['card_status'] ?? '') === 'Pending') {
        $verStatus = 'Pending';
        $msg = 'REGISTRATION UNDER REVIEW - PENDING ADMINISTRATOR APPROVAL. Gate access is not yet permitted until approved by the university registrar.';
    } elseif ($student['status'] === 'Suspended') {
        $verStatus = 'Suspended';
        $msg = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: Student privileges are currently suspended by the Office of Student Affairs (OSA).';
    } elseif ($student['card_status'] === 'Lost' || $student['card_status'] === 'Revoked') {
        $verStatus = 'Revoked';
        $msg = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: This ID card has been reported LOST or REVOKED.';
    } elseif (!empty($student['expiry_date']) && $student['expiry_date'] < $today) {
        $verStatus = 'Expired';
        $msg = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: This ID card has expired. Renewal required.';
    }

    // Robust photo URL resolution (Supports Google Avatar, uploaded photo, or sample avatar fallback)
    $photoUrl = '';
    if (!empty($student['google_avatar_url'])) {
        $photoUrl = $student['google_avatar_url'];
    } elseif (!empty($student['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $student['photo'])) {
        $photoUrl = BASE_URL . 'uploads/photos/' . $student['photo'];
    } elseif (!empty($student['photo'])) {
        $photoUrl = BASE_URL . 'uploads/photos/' . $student['photo'];
    } else {
        $photoUrl = BASE_URL . 'assets/images/sample_id_avatar.svg';
    }

    echo json_encode([
        'success'         => ($verStatus === 'Valid'),
        'status'          => $verStatus,
        'message'         => $msg,
        'member_type'     => 'Student',
        'identifier'      => $student['student_id'],
        'student_no'      => 'Student No. ' . $student['student_id'],
        'formatted_name'  => formatAdssuCardName($student['last_name'] ?? '', $student['first_name'] ?? '', $student['middle_name'] ?? '', $student['suffix'] ?? ''),
        'full_name'       => trim($student['first_name'] . ' ' . ($student['middle_name'] ? substr($student['middle_name'], 0, 1) . '. ' : '') . $student['last_name'] . ' ' . ($student['suffix'] ?? '')),
        'department'      => $student['program_name'] ?? 'Student',
        'program_code'    => $student['program_code'] ?? '',
        'college'         => $student['college_name'] ?? 'ADSSU',
        'college_code'    => $student['college_code'] ?? '',
        'year_level'      => $student['year_level'],
        'campus'          => $student['campus'],
        'blood_type'      => $student['blood_type'],
        'photo_url'       => $photoUrl,
        'card_number'     => $student['card_number'] ?? 'N/A',
        'academic_year'   => $student['card_ay'] ?? '2024-2025',
        'expiry_date'     => $student['expiry_date'] ?? null,
        'matched_query'   => $query
    ], JSON_PRETTY_PRINT);
    exit;
}

// 2. Check Faculty / Staff
$fac = ($match && $match['type'] === 'faculty') ? $match['data'] : null;

if ($fac) {
    if ($fac['status'] === 'Pending' || ($fac['card_status'] ?? '') === 'Pending') {
        $verStatus = 'Pending';
        $msg = 'REGISTRATION UNDER REVIEW - PENDING ADMINISTRATOR APPROVAL. Gate access is not yet permitted until approved by the university registrar.';
    } elseif ($fac['status'] === 'Active') {
        $verStatus = 'Valid';
        $msg = 'VERIFIED ADSSUNIAN - ACCESS GRANTED. You may now proceed to the entrance gate.';
    } else {
        $verStatus = 'Revoked';
        $msg = 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: Inactive employment record (' . $fac['status'] . ').';
    }

    // Robust faculty photo URL resolution
    $photoUrl = '';
    if (!empty($fac['google_avatar_url'])) {
        $photoUrl = $fac['google_avatar_url'];
    } elseif (!empty($fac['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $fac['photo'])) {
        $photoUrl = BASE_URL . 'uploads/photos/' . $fac['photo'];
    } elseif (!empty($fac['photo'])) {
        $photoUrl = BASE_URL . 'uploads/photos/' . $fac['photo'];
    } else {
        $photoUrl = BASE_URL . 'assets/images/sample_id_avatar.svg';
    }

    echo json_encode([
        'success'         => ($verStatus === 'Valid'),
        'status'          => $verStatus,
        'message'         => $msg,
        'member_type'     => $fac['role_type'] ?? 'Faculty',
        'identifier'      => $fac['employee_id'],
        'student_no'      => 'Employee No. ' . $fac['employee_id'],
        'formatted_name'  => formatAdssuCardName($fac['last_name'] ?? '', $fac['first_name'] ?? '', $fac['middle_name'] ?? '', $fac['suffix'] ?? ''),
        'full_name'       => trim($fac['first_name'] . ' ' . ($fac['middle_name'] ? substr($fac['middle_name'], 0, 1) . '. ' : '') . $fac['last_name'] . ' ' . ($fac['suffix'] ?? '')),
        'department'      => $fac['department'],
        'designation'     => $fac['designation'],
        'employment_type' => $fac['employment_type'],
        'campus'          => $fac['campus'],
        'photo_url'       => $photoUrl,
        'card_number'     => $fac['card_number'] ?? 'N/A',
        'academic_year'   => $fac['card_ay'] ?? '2024-2025',
        'expiry_date'     => $fac['expiry_date'] ?? null,
        'matched_query'   => $query
    ], JSON_PRETTY_PRINT);
    exit;
}

// 3. Check if there is an unapproved request in id_requests
$pendingReq = ($match && $match['type'] === 'pending_request') ? $match['data'] : null;

if ($pendingReq) {
    $photoUrl = !empty($pendingReq['photo_file']) ? (BASE_URL . 'uploads/photos/' . $pendingReq['photo_file']) : (BASE_URL . 'assets/images/default_avatar.png');
    echo json_encode([
        'success'         => false,
        'status'          => 'Pending',
        'message'         => 'REGISTRATION UNDER REVIEW - PENDING ADMINISTRATOR APPROVAL. Gate access is not yet permitted until approved by the university registrar (Tracking Ref: ' . $pendingReq['tracking_number'] . ').',
        'member_type'     => $pendingReq['applicant_type'],
        'identifier'      => $pendingReq['id_number'],
        'full_name'       => $pendingReq['full_name'],
        'department'      => $pendingReq['course_or_position'],
        'college'         => $pendingReq['college_or_dept'],
        'campus'          => 'Bunawan Main Campus',
        'photo_url'       => $photoUrl,
        'tracking_number' => $pendingReq['tracking_number']
    ], JSON_PRETTY_PRINT);
    exit;
}

// Not Found in System
echo json_encode([
    'success' => false,
    'status'  => 'Invalid',
    'message' => 'THIS ID IS NOT A VERIFIED ADSSUNIAN. Access Denied: This ID is not registered in the ADSSU Digital Identity Registry. This ID needs to be registered before campus entrance is permitted.',
    'need_registration' => true,
    'register_url' => BASE_URL . 'apply_id.php?id=' . urlencode($query)
], JSON_PRETTY_PRINT);
