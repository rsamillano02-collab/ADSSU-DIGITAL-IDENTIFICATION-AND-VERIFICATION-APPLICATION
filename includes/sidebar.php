<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Universal Left Sidebar Navigation
 * Supports: Public/Guest, Student, Security Guard, Registrar Staff, and Administrator
 * Responsive Architecture:
 * - Desktop (>= 992px): Fixed left-docked sidebar (width: 260px, 100vh)
 * - Mobile (< 992px): Left offcanvas sliding drawer triggered by mobile top bar MENU button
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentUri  = $_SERVER['REQUEST_URI'] ?? '';
$sys = getSystemSettings($pdo);
$user = currentUser() ?? [];
$isUserLoggedIn = isLoggedIn();
$userRole = strtolower($user['role'] ?? 'guest');

// Determine identity details
$displayName = !empty($user['full_name']) ? (string)$user['full_name'] : (!empty($user['username']) ? (string)$user['username'] : 'Public Visitor');
$displayImage = BASE_URL . 'assets/images/adssu_logo.png';
$roleTitle = 'Public Access Portal';
$idBadge = 'Guest Access';

if ($userRole === 'student') {
    $roleTitle = 'Bona Fide Student';
    $idBadge = 'Student';
    try {
        $stStmt = $pdo->prepare("SELECT student_id, photo, google_avatar_url, program_id, course_id FROM students WHERE student_id = ? OR email = ? LIMIT 1");
        $stStmt->execute([$user['related_id'] ?? $user['username'] ?? '', $user['email'] ?? '']);
        $stData = $stStmt->fetch();
        if ($stData) {
            $idBadge = 'ID: ' . $stData['student_id'];
            $displayImage = !empty($stData['google_avatar_url']) ? $stData['google_avatar_url'] : (!empty($stData['photo']) ? BASE_URL . 'uploads/photos/' . $stData['photo'] : BASE_URL . 'assets/images/default_avatar.png');
        }
    } catch (Exception $e) {}
} elseif (in_array($userRole, ['admin', 'staff'])) {
    $roleTitle = $userRole === 'admin' ? 'System Administrator' : 'Office of the Registrar';
    $idBadge = $userRole === 'admin' ? 'Super Admin' : 'Registrar Staff';
    $displayImage = !empty($user['profile_image']) ? BASE_URL . 'uploads/photos/' . $user['profile_image'] : BASE_URL . 'assets/images/admin_avatar.png';
} elseif ($userRole === 'security') {
    $roleTitle = 'Campus Security Officer';
    $idBadge = 'Gate Checkpoint';
    $displayImage = !empty($user['profile_image']) ? BASE_URL . 'uploads/photos/' . $user['profile_image'] : BASE_URL . 'assets/images/guard_avatar.png';
}

// Pending ID Requests count for badge
$pendingRequestsCount = 0;
if (in_array($userRole, ['admin', 'staff'])) {
    try {
        $stmtCount = $pdo->query("SELECT COUNT(*) FROM id_requests WHERE status = 'Pending'");
        $pendingRequestsCount = (int)$stmtCount->fetchColumn();
    } catch (Exception $e) {}
}
?>
<!-- Mobile Left Sidebar Backdrop -->
<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>

<aside class="app-sidebar no-print" id="appSidebar">
  <!-- Brand Header -->
  <div class="sidebar-brand d-flex align-items-center gap-2 p-3 border-bottom border-secondary border-opacity-25">
    <img src="<?= BASE_URL ?>assets/images/adssu_logo.png" alt="ADSSU Seal" width="40" height="40" class="rounded-circle bg-white p-1 shadow-sm flex-shrink-0" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/adssu_seal.png'">
    <div class="overflow-hidden flex-grow-1">
      <div class="fw-bold text-white text-truncate lh-1" style="font-size: 0.92rem; letter-spacing: 0.5px;">ADSSU DIGITAL ID</div>
      <small class="text-warning text-uppercase fw-semibold" style="font-size: 0.62rem; letter-spacing: 0.8px;">Identity &amp; Gate System</small>
    </div>
    <!-- Mobile Close Drawer Button -->
    <button type="button" class="btn-close btn-close-white ms-auto d-lg-none flex-shrink-0" id="btnCloseMobileSidebar" aria-label="Close Left Navigation"></button>
  </div>

  <!-- User / Visitor Identity Card -->
  <div class="p-3 border-bottom border-secondary border-opacity-25 d-flex align-items-center gap-2 bg-dark bg-opacity-25">
    <img src="<?= htmlspecialchars($displayImage) ?>" alt="User Avatar" width="42" height="42" class="rounded-circle border border-2 border-warning object-fit-cover shadow-sm flex-shrink-0" onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png'">
    <div class="overflow-hidden flex-grow-1">
      <div class="text-white fw-bold small text-truncate lh-sm"><?= htmlspecialchars($displayName) ?></div>
      <div class="d-flex align-items-center gap-1 mt-1">
        <span class="badge bg-warning text-dark text-uppercase fw-bold" style="font-size: 0.62rem; padding: 0.2rem 0.45rem;"><?= htmlspecialchars($idBadge) ?></span>
      </div>
    </div>
  </div>

  <!-- Navigation Menu List (Strictly Vertical Scrolling, No Horizontal Scroll) -->
  <nav class="nav flex-column flex-nowrap py-2 flex-grow-1 sidebar-nav-scroll">
    
    <?php if ($userRole === 'student'): ?>
      <!-- ================= STUDENT NAVIGATION ================= -->
      <div class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">My Credentials</div>

      <a class="nav-link <?= $currentPage === 'index.php' && strpos($currentUri, '/student/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>student/index.php">
        <i class="fas fa-id-card fa-fw text-warning"></i>
        <span>My Digital ID Card</span>
      </a>

      <a class="nav-link <?= $currentPage === 'request.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>student/request.php">
        <i class="fas fa-id-card-alt fa-fw text-info"></i>
        <span>Request Replacement</span>
      </a>

      <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>student/profile.php">
        <i class="fas fa-user-edit fa-fw text-success"></i>
        <span>Student Profile</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Gate & Verification</div>

      <a class="nav-link <?= $currentPage === 'verify.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>verify.php">
        <i class="fas fa-shield-alt fa-fw text-warning"></i>
        <span>Verify ID Status</span>
      </a>

      <a class="nav-link <?= $currentPage === 'scan.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>scan.php">
        <i class="fas fa-qrcode fa-fw text-info"></i>
        <span>Live Camera Scanner</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">General</div>

      <a class="nav-link <?= $currentPage === 'index.php' && strpos($currentUri, '/student/') === false ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">
        <i class="fas fa-globe fa-fw text-light"></i>
        <span>Public Portal Home</span>
      </a>

      <a class="nav-link" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download fa-fw text-warning"></i>
        <span>Install Web App</span>
      </a>

    <?php elseif (in_array($userRole, ['admin', 'staff'])): ?>
      <!-- ================= ADMIN & REGISTRAR NAVIGATION ================= -->
      <div class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Core Management</div>

      <a class="nav-link <?= $currentPage === 'index.php' && strpos($currentUri, '/admin/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/index.php">
        <i class="fas fa-tachometer-alt fa-fw text-warning"></i>
        <span>Institutional Dashboard</span>
      </a>

      <a class="nav-link <?= in_array($currentPage, ['students.php', 'student_add.php', 'student_edit.php']) ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/students.php">
        <i class="fas fa-user-graduate fa-fw text-success"></i>
        <span>Student Records</span>
      </a>

      <a class="nav-link <?= in_array($currentPage, ['faculty.php', 'faculty_add.php', 'faculty_edit.php']) ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/faculty.php">
        <i class="fas fa-chalkboard-teacher fa-fw text-info"></i>
        <span>Faculty &amp; Staff</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Digital ID Operations</div>

      <a class="nav-link <?= $currentPage === 'id_cards.php' || $currentPage === 'id_card_view.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/id_cards.php">
        <i class="fas fa-id-card fa-fw text-warning"></i>
        <span>Issued ID Cards</span>
      </a>

      <a class="nav-link <?= $currentPage === 'batch_print.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/batch_print.php">
        <i class="fas fa-print fa-fw text-primary"></i>
        <span>Batch Print IDs</span>
      </a>

      <a class="nav-link <?= $currentPage === 'requests.php' ? 'active' : '' ?> d-flex align-items-center justify-content-between" href="<?= BASE_URL ?>admin/requests.php">
        <div class="d-flex align-items-center gap-2">
          <i class="fas fa-envelope-open-text fa-fw text-warning"></i>
          <span>ID Requests</span>
        </div>
        <?php if ($pendingRequestsCount > 0): ?>
          <span class="badge bg-warning text-dark fw-bold px-2 py-1" style="font-size: 0.65rem;"><?= $pendingRequestsCount ?></span>
        <?php endif; ?>
      </a>

      <a class="nav-link <?= $currentPage === 'logs.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/logs.php">
        <i class="fas fa-clipboard-list fa-fw text-info"></i>
        <span>Verification Logs</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">System Setup</div>

      <a class="nav-link <?= $currentPage === 'colleges.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/colleges.php">
        <i class="fas fa-university fa-fw text-success"></i>
        <span>Colleges &amp; Programs</span>
      </a>

      <?php if ($userRole === 'admin'): ?>
        <a class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/users.php">
          <i class="fas fa-users-cog fa-fw text-info"></i>
          <span>User Accounts</span>
        </a>

        <a class="nav-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/settings.php">
          <i class="fas fa-cogs fa-fw text-secondary"></i>
          <span>System Settings</span>
        </a>
      <?php endif; ?>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Gate &amp; Public</div>

      <a class="nav-link text-warning" href="<?= BASE_URL ?>guard/index.php">
        <i class="fas fa-shield-alt fa-fw"></i>
        <span>Guard Scanner Kiosk</span>
      </a>

      <a class="nav-link text-light" href="<?= BASE_URL ?>index.php">
        <i class="fas fa-globe fa-fw"></i>
        <span>Public Portal</span>
      </a>

      <a class="nav-link" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download fa-fw text-warning"></i>
        <span>Install Web App</span>
      </a>

    <?php elseif ($userRole === 'security'): ?>
      <!-- ================= SECURITY GUARD NAVIGATION ================= -->
      <div class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Gate Checkpoints</div>

      <a class="nav-link <?= $currentPage === 'index.php' && strpos($currentUri, '/guard/') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>guard/index.php">
        <i class="fas fa-shield-alt fa-fw text-warning"></i>
        <span>Gate Checkpoint Kiosk</span>
      </a>

      <a class="nav-link <?= $currentPage === 'scan.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>scan.php">
        <i class="fas fa-camera fa-fw text-info"></i>
        <span>Live Camera Scanner</span>
      </a>

      <a class="nav-link <?= $currentPage === 'verify.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>verify.php">
        <i class="fas fa-search fa-fw text-success"></i>
        <span>Manual ID Verification</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">General</div>

      <a class="nav-link text-light" href="<?= BASE_URL ?>index.php">
        <i class="fas fa-globe fa-fw"></i>
        <span>Public Portal</span>
      </a>

      <a class="nav-link" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download fa-fw text-warning"></i>
        <span>Install Web App</span>
      </a>

    <?php else: ?>
      <!-- ================= PUBLIC / GUEST NAVIGATION ================= -->
      <div class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Public Services</div>

      <a class="nav-link <?= $currentPage === 'index.php' && strpos($currentUri, '/admin/') === false && strpos($currentUri, '/student/') === false && strpos($currentUri, '/guard/') === false ? 'active' : '' ?>" href="<?= BASE_URL ?>index.php">
        <i class="fas fa-home fa-fw text-warning"></i>
        <span>Home Portal</span>
      </a>

      <a class="nav-link <?= $currentPage === 'verify.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>verify.php">
        <i class="fas fa-shield-alt fa-fw text-success"></i>
        <span>Instant ID Verification</span>
      </a>

      <a class="nav-link <?= $currentPage === 'scan.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>scan.php">
        <i class="fas fa-qrcode fa-fw text-info"></i>
        <span>Live Camera Scanner</span>
      </a>

      <a class="nav-link <?= $currentPage === 'apply_id.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>apply_id.php">
        <i class="fas fa-id-card-alt fa-fw text-warning"></i>
        <span>Online ID Registration</span>
      </a>

      <a class="nav-link <?= $currentPage === 'track_request.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>track_request.php">
        <i class="fas fa-search-location fa-fw text-secondary"></i>
        <span>Track Request Status</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Gate Checkpoint</div>

      <a class="nav-link" href="<?= BASE_URL ?>guard/index.php">
        <i class="fas fa-shield-halved fa-fw text-danger"></i>
        <span>Guard Scanner Kiosk</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Institutional Access</div>

      <a class="nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>login.php">
        <i class="fas fa-sign-in-alt fa-fw text-warning"></i>
        <span>Portal Sign In</span>
      </a>

      <div class="px-3 pt-3 pb-1 text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 1px;">Application</div>

      <a class="nav-link" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#pwaInstallGuideModal">
        <i class="fas fa-download fa-fw text-warning"></i>
        <span>Install Web App</span>
      </a>

    <?php endif; ?>

  </nav>

  <!-- Bottom Action Footer (Sign in or Log Out) -->
  <div class="p-3 border-top border-secondary border-opacity-25 mt-auto">
    <?php if ($isUserLoggedIn): ?>
      <a href="<?= BASE_URL ?>logout.php" class="btn btn-outline-danger btn-sm w-100 d-flex align-items-center justify-content-center gap-2 fw-semibold">
        <i class="fas fa-sign-out-alt"></i>
        <span>Log Out</span>
      </a>
    <?php else: ?>
      <a href="<?= BASE_URL ?>login.php" class="btn btn-adssu-gold btn-sm w-100 d-flex align-items-center justify-content-center gap-2 fw-bold text-dark shadow-sm">
        <i class="fas fa-sign-in-alt"></i>
        <span>Institutional Sign In</span>
      </a>
    <?php endif; ?>
  </div>
</aside>

<script>
(function() {
  function initLeftSidebar() {
    const navbarToggleBtn = document.getElementById('btnNavbarToggleSidebar');
    const closeBtn = document.getElementById('btnCloseMobileSidebar');
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
      if (sidebar) sidebar.classList.add('sidebar-open');
      if (backdrop) backdrop.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      if (sidebar) sidebar.classList.remove('sidebar-open');
      if (backdrop) backdrop.classList.remove('show');
      document.body.style.overflow = '';
    }

    if (navbarToggleBtn) {
      navbarToggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (sidebar && sidebar.classList.contains('sidebar-open')) {
          closeSidebar();
        } else {
          openSidebar();
        }
      });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Auto-close on link click on mobile
    if (sidebar) {
      sidebar.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', () => {
          if (window.innerWidth < 992) closeSidebar();
        });
      });
    }

    // Close on Escape key
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeSidebar();
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLeftSidebar);
  } else {
    initLeftSidebar();
  }
})();
</script>
