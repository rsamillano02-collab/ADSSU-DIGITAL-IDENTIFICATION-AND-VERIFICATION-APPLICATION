<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Institutional Google Profile & Name Resolver API
 * Agusan del Sur State University
 */
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$email = strtolower(trim($_GET['email'] ?? $_POST['email'] ?? ''));

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please provide a valid institutional email address.'
    ]);
    exit;
}

// 1. Check if email already registered in students or faculty
try {
    $stStudent = $pdo->prepare("SELECT student_id AS id_number, first_name, middle_name, last_name, suffix, photo, google_avatar_url FROM students WHERE email = ? LIMIT 1");
    $stStudent->execute([$email]);
    $existing = $stStudent->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        $stFac = $pdo->prepare("SELECT employee_id AS id_number, first_name, middle_name, last_name, suffix, photo, google_avatar_url FROM faculty_staff WHERE email = ? LIMIT 1");
        $stFac->execute([$email]);
        $existing = $stFac->fetch(PDO::FETCH_ASSOC);
    }

    if ($existing) {
        $photo = !empty($existing['google_avatar_url']) ? $existing['google_avatar_url'] : BASE_URL . 'uploads/photos/' . (!empty($existing['photo']) ? $existing['photo'] : 'default_avatar.png');
        echo json_encode([
            'success'        => true,
            'is_existing'    => true,
            'id_number'      => $existing['id_number'],
            'email'          => $email,
            'first_name'     => $existing['first_name'],
            'middle_name'    => $existing['middle_name'],
            'last_name'      => $existing['last_name'],
            'suffix'         => $existing['suffix'] ?? '',
            'formatted_name' => formatAdssuCardName($existing['last_name'], $existing['first_name'], $existing['middle_name'], $existing['suffix'] ?? ''),
            'avatar_url'     => $photo,
            'message'        => 'Existing verified institutional profile retrieved.'
        ], JSON_PRETTY_PRINT);
        exit;
    }
} catch (Exception $e) {
    // continue to parse
}

// 2. Extract Name Components from email prefix (e.g. firstname.middle.lastname@adssu.edu.ph)
$localPart = explode('@', $email)[0];
$rawParts = preg_split('/[._\-+]/', $localPart);

$firstName = '';
$middleName = '';
$lastName = '';

if (count($rawParts) === 1) {
    $single = $rawParts[0];
    if (strlen($single) > 3) {
        // e.g. jpacot -> First: J., Last: Pacot
        $firstName = strtoupper(substr($single, 0, 1)) . '.';
        $lastName = ucfirst(substr($single, 1));
    } else {
        $firstName = ucfirst($single);
        $lastName = 'STUDENT';
    }
} elseif (count($rawParts) === 2) {
    $firstName = ucfirst($rawParts[0]);
    $lastName = ucfirst($rawParts[1]);
} elseif (count($rawParts) === 3) {
    // Check if middle element is single letter (middle initial)
    if (strlen($rawParts[1]) === 1) {
        $firstName = ucfirst($rawParts[0]);
        $middleName = strtoupper($rawParts[1]) . '.';
        $lastName = ucfirst($rawParts[2]);
    } else {
        $firstName = ucfirst($rawParts[0]) . ' ' . ucfirst($rawParts[1]);
        $lastName = ucfirst($rawParts[2]);
    }
} else {
    $lastName = ucfirst(array_pop($rawParts));
    $firstName = implode(' ', array_map('ucfirst', $rawParts));
}

$formattedName = formatAdssuCardName($lastName, $firstName, $middleName);

// High-resolution Google Workspace Profile Endpoints
$googleAvatarUrl = "https://unavatar.io/google/" . urlencode($email) . "?fallback=https://profiles.google.com/s2/photos/profile/" . urlencode($email);
$gravatarHash = md5(strtolower(trim($email)));
$gravatarUrl = "https://www.gravatar.com/avatar/{$gravatarHash}?s=300&d=mp";

echo json_encode([
    'success'         => true,
    'email'           => $email,
    'first_name'      => $firstName,
    'middle_name'     => $middleName,
    'last_name'       => $lastName,
    'formatted_name'  => $formattedName,
    'avatar_url'      => $googleAvatarUrl,
    'gravatar_url'    => $gravatarUrl,
    'message'         => 'Profile details resolved successfully from institutional email.'
], JSON_PRETTY_PRINT);
