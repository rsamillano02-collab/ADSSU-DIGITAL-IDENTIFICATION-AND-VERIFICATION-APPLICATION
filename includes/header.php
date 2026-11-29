<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Main Public / Shared Header
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$sys = getSystemSettings($pdo);
$pageTitle = isset($pageTitle) ? $pageTitle . ' - ' . ($sys['system_title'] ?? APP_NAME) : ($sys['system_title'] ?? APP_NAME);
$user = currentUser() ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  
  <!-- Favicon & PWA App Icons -->
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/images/icons/icon-192x192.png">
  <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/images/icons/apple-touch-icon.png">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= BASE_URL ?>assets/images/icons/apple-touch-icon.png">
  <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
  <meta name="theme-color" content="#064e3b">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="ADSSU Digital ID">
  
  <!-- Fonts (Inter, Montserrat, Cinzel for Official University Title, Nunito for Card Reminders) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&family=Inter:wght@300;400;500;600;700;800&family=Montserrat:wght@600;700;800;900&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Bootstrap 5.3.3 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- FontAwesome 6.5.2 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  
  <!-- SweetAlert2 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.8/dist/sweetalert2.min.css">
  
  <!-- Custom Application CSS -->
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/id_card.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<?php include __DIR__ . '/navbar.php'; ?>

<!-- Left Sidebar Offcanvas Drawer (Mobile View Only on Public Pages) -->
<div class="d-lg-none">
  <?php include __DIR__ . '/sidebar.php'; ?>
</div>

<main class="flex-grow-1">
