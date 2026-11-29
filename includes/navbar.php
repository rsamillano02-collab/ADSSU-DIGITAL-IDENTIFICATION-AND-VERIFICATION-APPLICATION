<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Official University Navigation Bar
 * Desktop (>= 992px): Classic full horizontal top navbar
 * Mobile (< 992px): Slim header with MENU button triggering the Left Sidebar drawer
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentUser = currentUser() ?? [];
$isUserLoggedIn = isLoggedIn();

$userFullName = !empty($currentUser['full_name']) ? (string)$currentUser['full_name'] : (!empty($currentUser['username']) ? (string)$currentUser['username'] : 'User');
$userRole     = !empty($currentUser['role']) ? strtolower((string)$currentUser['role']) : 'guest';
$userLogin    = !empty($currentUser['username']) ? (string)$currentUser['username'] : 'User';
$userImg      = !empty($currentUser['profile_image']) ? (string)$currentUser['profile_image'] : 'default_avatar.png';

$dashboardUrl = BASE_URL . 'login.php';
if ($isUserLoggedIn) {
    if (in_array($userRole, ['admin', 'staff'])) {
        $dashboardUrl = BASE_URL . 'admin/index.php';
    } elseif ($userRole === 'security') {
        $dashboardUrl = BASE_URL . 'guard/index.php';
    } else {
        $dashboardUrl = BASE_URL . 'student/index.php';
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-adssu sticky-top shadow-sm no-print">
  <div class="container-fluid px-lg-4">
    <div class="d-flex align-items-center">
      <!-- Mobile-only Hamburger Menu Button to trigger Left Sidebar drawer -->
      <button class="btn btn-warning btn-sm px-2 py-1 me-2 d-lg-none text-dark fw-bold d-flex align-items-center gap-1 shadow-sm" type="button" id="btnNavbarToggleSidebar" aria-label="Open Left Navigation Menu">
        <i class="fas fa-bars"></i>
        <span class="small fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">MENU</span>
      </button>

      <a class="navbar-brand d-flex align-items-center gap-2 mb-0" href="<?= BASE_URL ?>index.php">
        <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="40" height="40" class="rounded-circle bg-white p-1 shadow-sm" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
        <div>
          <div class="fw-bold fs-6 lh-1 text-white letter-spacing-1">ADSSU DIGITAL ID</div>
          <small class="text-warning text-uppercase fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.8px;">Identity &amp; Gate Verification</small>
        </div>
      </a>
    </div>

    <!-- Desktop Navigation Links (Visible on Desktop >= 992px, Old Structure) -->
    <div class="collapse navbar-collapse d-none d-lg-flex" id="navbarMain">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">
            <i class="fas fa-home me-1"></i> Home
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'verify.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>verify.php">
            <i class="fas fa-shield-alt me-1 text-warning"></i> Verify ID
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'scan.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>scan.php">
            <i class="fas fa-qrcode me-1"></i> Live Scanner
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'apply_id.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>apply_id.php">
            <i class="fas fa-id-card-alt me-1"></i> ID Registration
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentPage === 'track_request.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>track_request.php">
            <i class="fas fa-search-location me-1"></i> Track Status
          </a>
        </li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <!-- PWA Install Button -->
        <button class="btn btn-outline-warning btn-sm d-flex align-items-center gap-1 text-white border-warning px-2" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal" id="pwaNavInstallBtn" title="Install ADSSU Digital ID App">
          <i class="fas fa-download text-warning"></i>
          <span class="fw-semibold" style="font-size: 0.78rem;">Install App</span>
        </button>

        <?php if ($isUserLoggedIn): ?>
          <div class="dropdown">
            <button class="btn btn-outline-light btn-sm dropdown-toggle d-flex align-items-center gap-2 py-1 px-3" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fas fa-user-circle fs-5 text-warning"></i>
              <div class="text-start">
                <span class="fw-bold d-block lh-1 text-truncate" style="max-width: 140px;"><?= htmlspecialchars($userFullName) ?></span>
                <span class="badge bg-warning text-dark text-uppercase mt-1" style="font-size: 0.62rem;"><?= htmlspecialchars($userRole) ?></span>
              </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
              <li class="dropdown-header text-uppercase text-muted" style="font-size: 0.7rem;">Signed in as <strong><?= htmlspecialchars($userLogin) ?></strong></li>
              <li><hr class="dropdown-divider"></li>
              
              <?php if (in_array($userRole, ['admin', 'staff'])): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/index.php"><i class="fas fa-tachometer-alt me-2 text-success"></i> Admin Dashboard</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/students.php"><i class="fas fa-user-graduate me-2 text-primary"></i> Student Directory</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>admin/id_cards.php"><i class="fas fa-id-card me-2 text-info"></i> Issued ID Cards</a></li>
              <?php elseif ($userRole === 'security'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>guard/index.php"><i class="fas fa-shield-alt me-2 text-warning"></i> Guard Gate Kiosk</a></li>
              <?php elseif ($userRole === 'student'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>student/index.php"><i class="fas fa-id-card me-2 text-success"></i> My Digital ID</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>student/profile.php"><i class="fas fa-user-cog me-2 text-muted"></i> My Profile</a></li>
              <?php endif; ?>

              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i> Log Out</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= BASE_URL ?>login.php" class="btn btn-adssu-gold btn-sm px-3 fw-bold text-dark shadow-sm">
            <i class="fas fa-sign-in-alt me-1"></i> System Login
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Mobile-only Quick Shortcut on Right (< 992px) -->
    <div class="d-flex align-items-center gap-2 d-lg-none">
      <?php if ($isUserLoggedIn): ?>
        <a href="<?= $dashboardUrl ?>" class="btn btn-outline-warning btn-sm py-1 px-2 d-flex align-items-center gap-1 text-truncate" style="max-width: 120px;" title="My Dashboard">
          <i class="fas fa-user-circle text-warning"></i>
          <span class="small text-truncate fw-semibold" style="font-size: 0.72rem;"><?= htmlspecialchars($userLogin) ?></span>
        </a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>login.php" class="btn btn-adssu-gold btn-sm py-1 px-2 fw-bold text-dark d-flex align-items-center gap-1" style="font-size: 0.75rem;">
          <i class="fas fa-sign-in-alt"></i>
          <span>Login</span>
        </a>
      <?php endif; ?>
    </div>

  </div>
</nav>
