<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Core Helper Functions
 */

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    @session_start();
}

/**
 * Fetch system settings from DB with fallback
 */
function getSystemSettings($pdo) {
    static $settings = null;
    if ($settings === null) {
        try {
            $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1 LIMIT 1");
            $settings = $stmt->fetch();
            if (!$settings) {
                $settings = [
                    'system_title' => 'ADSSU Digital Identification & Verification Application',
                    'system_acronym' => 'ADSSU-DIVA',
                    'university_name' => 'Agusan del Sur State University',
                    'university_tagline' => 'Cultivating Excellence, Transforming Lives, Sustaining Communities',
                    'campus_main' => 'San Teodoro, Bunawan, Agusan del Sur, Philippines 8506',
                    'contact_email' => 'info@adssu.edu.ph',
                    'contact_phone' => '(+63) 912-345-6789',
                    'academic_year' => '2024-2025',
                    'current_semester' => '1st Semester',
                    'president_name' => 'Dr. Joy C. Capistrano',
                    'president_title' => 'University President',
                    'president_signature' => 'president_sig.png',
                    'university_seal' => 'adssu_seal.png',
                    'id_validity_years' => 4
                ];
            }
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

/**
 * Sanitize user input
 */
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate cryptographically secure random token for QR code
 */
function generateToken($prefix = 'adssu_qr_') {
    return $prefix . bin2hex(random_bytes(16));
}

/**
 * Generate unique Barcode number
 */
function generateBarcodeNumber($student_id) {
    $clean_id = preg_replace('/[^0-9]/', '', $student_id);
    return str_pad($clean_id, 10, '0', STR_PAD_RIGHT) . rand(10, 99);
}

/**
 * Generate Card Number
 */
function generateCardNumber($prefix = 'ADSSU', $identifier = '') {
    $year = date('Y');
    $clean_id = preg_replace('/[^0-9]/', '', $identifier);
    if (empty($clean_id)) {
        $clean_id = rand(10000, 99999);
    }
    return sprintf('%s-%s-%s', $prefix, $year, substr($clean_id, -5));
}

/**
 * Log gate verification scans
 */
function logVerification($pdo, $identifier, $holder_name, $member_type, $mode, $checkpoint, $status, $guard_name = 'System', $remarks = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO verification_logs 
            (identifier, holder_name, member_type, verification_mode, checkpoint, verification_status, verified_by_user, remarks, ip_address, scanned_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$identifier, $holder_name, $member_type, $mode, $checkpoint, $status, $guard_name, $remarks, $ip]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Log admin / user activity
 */
function logActivity($pdo, $user_id, $username, $action, $details = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, username, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $username, $action, $details, $ip]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Format standard date
 */
function formatDate($date, $format = 'M d, Y') {
    if (empty($date) || $date === '0000-00-00') return 'N/A';
    return date($format, strtotime($date));
}

/**
 * Set flash alert message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Display flash message
 */
function showFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $icon = 'info-circle';
        if ($flash['type'] === 'success') $icon = 'check-circle';
        if ($flash['type'] === 'danger') $icon = 'exclamation-triangle';
        if ($flash['type'] === 'warning') $icon = 'exclamation-circle';
        
        return "
        <div class='alert alert-{$flash['type']} alert-dismissible fade show shadow-sm' role='alert'>
            <div class='d-flex align-items-center'>
                <i class='fas fa-{$icon} me-2 fs-5'></i>
                <div>{$flash['message']}</div>
            </div>
            <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
        </div>";
    }
    return '';
}

/**
 * Format Student / Member name for official ADSSU ID Card
 * Specification: LASTNAME, FIRSTNAME M. (e.g. CULLANTES, LYKA M.)
 */
function formatAdssuCardName($lastName, $firstName = '', $middleName = '', $suffix = '') {
    // If only one string passed, attempt sensible split
    if (empty($firstName) && !empty($lastName)) {
        $parts = preg_split('/\s+/', trim((string)$lastName));
        if (count($parts) === 1) {
            return strtoupper($parts[0]);
        } elseif (count($parts) === 2) {
            return strtoupper($parts[1] . ', ' . $parts[0]);
        } else {
            $last = array_pop($parts);
            $first = implode(' ', $parts);
            return strtoupper($last . ', ' . $first);
        }
    }

    $last = strtoupper(trim((string)$lastName));
    $first = strtoupper(trim((string)$firstName));
    $mid = trim((string)$middleName);
    $suf = strtoupper(trim((string)$suffix));

    $mInitial = '';
    if (!empty($mid)) {
        $cleanMid = trim(preg_replace('/[^a-zA-Z]/', '', $mid));
        if (!empty($cleanMid)) {
            $mInitial = ' ' . strtoupper(substr($cleanMid, 0, 1)) . '.';
        }
    }

    $sufPart = !empty($suf) ? ' ' . $suf : '';
    return "{$last}, {$first}{$mInitial}{$sufPart}";
}

/**
 * Format Official ADSSU Release Date
 * e.g., OCTOBER 19, 2026
 */
function formatAdssuReleaseDate($date = null) {
    if (empty($date) || $date === '0000-00-00') {
        return strtoupper(date('F d, Y'));
    }
    return strtoupper(date('F d, Y', strtotime($date)));
}

/**
 * Generate QR Code data URL or API URL
 */
function getQrCodeUrl($content, $size = 200) {
    // Uses QuickChart or QR Server with fallback data URI
    return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&margin=10&data=" . urlencode($content);
}

/**
 * Extract clean verification token or ID number from raw QR URLs, prefixes, or OCR text
 */
function extractVerificationQuery($raw) {
    $val = trim((string)$raw);
    if ($val === '') {
        return '';
    }

    // 1. If raw string is a verification URL (e.g. https://.../verify.php?token=adssu_qr_...), extract token/query/id
    if (preg_match('/^https?:\/\//i', $val) || stripos($val, 'verify.php') !== false) {
        $queryStr = parse_url($val, PHP_URL_QUERY);
        if (!empty($queryStr)) {
            parse_str($queryStr, $params);
            foreach (['token', 'query', 'id', 'scan_input'] as $key) {
                if (!empty($params[$key])) {
                    return trim((string)$params[$key]);
                }
            }
        }
    }

    // 2. Strip common printed card label prefixes (e.g. "Student No. 2024-0001", "Employee No. EMP-01")
    $val = preg_replace('/^(?:student\s*no\.?|employee\s*no\.?|id\s*(?:no\.?|number)?)\s*[:#]?\s*/i', '', $val);

    return trim($val);
}
