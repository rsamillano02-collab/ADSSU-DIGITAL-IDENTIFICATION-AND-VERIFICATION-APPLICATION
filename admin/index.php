<?php
$pageTitle = "Admin Dashboard";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$sys = getSystemSettings($pdo);
$user = currentUser() ?? [];

// KPI Metrics
try {
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $totalFaculty = $pdo->query("SELECT COUNT(*) FROM faculty_staff")->fetchColumn();
    $activeCards = $pdo->query("SELECT COUNT(*) FROM id_cards WHERE status = 'Active'")->fetchColumn();
    
    // Today's verifications
    $todayScans = $pdo->query("SELECT COUNT(*) FROM verification_logs WHERE DATE(scanned_at) = CURDATE()")->fetchColumn();
    $validToday = $pdo->query("SELECT COUNT(*) FROM verification_logs WHERE DATE(scanned_at) = CURDATE() AND verification_status = 'Valid'")->fetchColumn();
    
    $pendingRequests = $pdo->query("SELECT COUNT(*) FROM id_requests WHERE status = 'Pending'")->fetchColumn();

    // Recent Scans
    $recentScans = $pdo->query("
        SELECT * FROM verification_logs 
        ORDER BY scanned_at DESC 
        LIMIT 6
    ")->fetchAll();

    // Recent Requests
    $recentRequests = $pdo->query("
        SELECT * FROM id_requests 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll();

    // Chart Data: Students per College
    $collegeDataStmt = $pdo->query("
        SELECT c.code, COUNT(s.id) AS student_count
        FROM departments_colleges c
        LEFT JOIN students s ON s.college_id = c.id
        GROUP BY c.id, c.code
    ");
    $collegeLabels = [];
    $collegeCounts = [];
    while ($row = $collegeDataStmt->fetch()) {
        $collegeLabels[] = $row['code'];
        $collegeCounts[] = (int)$row['student_count'];
    }

} catch (Exception $e) {
    $totalStudents = 0; $totalFaculty = 0; $activeCards = 0; $todayScans = 0; $validToday = 0; $pendingRequests = 0;
    $recentScans = []; $recentRequests = []; $collegeLabels = []; $collegeCounts = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($sys['system_acronym'] ?? 'ADSSU-DIVA') ?></title>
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
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="app-wrapper">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="app-content">
    <?= showFlash() ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">Institutional Dashboard</h3>
        <p class="text-muted small mb-0">Overview of student & employee digital identification and campus checkpoint verifications.</p>
      </div>
      <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto mt-2 mt-sm-0">
        <a href="<?= BASE_URL ?>admin/student_add.php" class="btn btn-adssu btn-sm flex-fill flex-sm-grow-0">
          <i class="fas fa-user-plus me-1"></i> Register Student
        </a>
        <a href="<?= BASE_URL ?>admin/batch_print.php" class="btn btn-adssu-gold btn-sm flex-fill flex-sm-grow-0">
          <i class="fas fa-print me-1"></i> Batch Print IDs
        </a>
      </div>
    </div>

    <!-- KPI Cards Row (Responsive 2-per-row on phones, 4 on desktop) -->
    <div class="row g-2 g-md-3 mb-4">
      <div class="col-6 col-xl-3">
        <div class="card card-adssu stat-card-compact p-3 border-start border-4 border-success h-100">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.68rem;">Total Students</span>
              <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format($totalStudents) ?></h3>
              <small class="text-success d-none d-sm-inline"><i class="fas fa-check-circle me-1"></i> Active Database</small>
            </div>
            <div class="stat-icon bg-success bg-opacity-10 text-success">
              <i class="fas fa-user-graduate"></i>
            </div>
          </div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card card-adssu stat-card-compact p-3 border-start border-4 border-warning h-100">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.68rem;">Faculty & Staff</span>
              <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format($totalFaculty) ?></h3>
              <small class="text-warning d-none d-sm-inline"><i class="fas fa-chalkboard-teacher me-1"></i> Academic & Admin</small>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
              <i class="fas fa-users"></i>
            </div>
          </div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card card-adssu stat-card-compact p-3 border-start border-4 border-primary h-100">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.68rem;">Active IDs</span>
              <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format($activeCards) ?></h3>
              <small class="text-primary d-none d-sm-inline"><i class="fas fa-qrcode me-1"></i> Crypto Tokens</small>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
              <i class="fas fa-id-card"></i>
            </div>
          </div>
        </div>
      </div>

      <div class="col-6 col-xl-3">
        <div class="card card-adssu stat-card-compact p-3 border-start border-4 border-danger h-100">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.68rem;">Requests</span>
              <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format($pendingRequests) ?></h3>
              <small class="text-danger d-none d-sm-inline"><i class="fas fa-clock me-1"></i> Needs Review</small>
            </div>
            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
              <i class="fas fa-envelope-open-text"></i>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
      <div class="col-lg-7">
        <div class="card card-adssu p-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold text-dark mb-0">Students by College Department</h6>
            <span class="badge bg-light text-muted border">Academic Year <?= htmlspecialchars($sys['academic_year'] ?? '2024-2025') ?></span>
          </div>
          <div style="height: 250px;">
            <canvas id="collegeChart"></canvas>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card card-adssu p-4 h-100">
          <h6 class="fw-bold text-dark mb-3">Checkpoint Security Today</h6>
          <div class="d-flex align-items-center justify-content-around p-3 bg-light rounded-3 mb-3 text-center">
            <div>
              <span class="text-muted small text-uppercase fw-bold">Total Scans</span>
              <h4 class="fw-bold text-dark mb-0"><?= number_format($todayScans) ?></h4>
            </div>
            <div class="vr"></div>
            <div>
              <span class="text-success small text-uppercase fw-bold">Authorized</span>
              <h4 class="fw-bold text-success mb-0"><?= number_format($validToday) ?></h4>
            </div>
            <div class="vr"></div>
            <div>
              <span class="text-danger small text-uppercase fw-bold">Flagged</span>
              <h4 class="fw-bold text-danger mb-0"><?= number_format(max(0, $todayScans - $validToday)) ?></h4>
            </div>
          </div>

          <div class="d-grid gap-2">
            <a href="<?= BASE_URL ?>guard/index.php" target="_blank" class="btn btn-outline-success btn-sm">
              <i class="fas fa-shield-alt me-1"></i> Open Live Guard Checkpoint Kiosk
            </a>
            <a href="<?= BASE_URL ?>admin/logs.php" class="btn btn-light btn-sm text-muted">
              <i class="fas fa-list me-1"></i> View Full Audit Log
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Tables Row -->
    <div class="row g-4">
      <!-- Recent Verifications -->
      <div class="col-lg-7">
        <div class="card card-adssu overflow-hidden">
          <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-history me-2 text-success"></i> Recent Campus Gate Scans</h6>
            <a href="<?= BASE_URL ?>admin/logs.php" class="small text-success text-decoration-none fw-bold">View All &rarr;</a>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th>Holder</th>
                  <th>ID Number</th>
                  <th>Checkpoint</th>
                  <th>Status</th>
                  <th>Time</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($recentScans)): ?>
                  <?php foreach ($recentScans as $sc): ?>
                    <tr>
                      <td class="fw-bold text-dark"><?= htmlspecialchars($sc['holder_name']) ?></td>
                      <td class="font-monospace"><?= htmlspecialchars($sc['identifier']) ?></td>
                      <td><?= htmlspecialchars($sc['checkpoint']) ?></td>
                      <td>
                        <?php
                        $stClass = 'badge-active';
                        if ($sc['verification_status'] === 'Expired') $stClass = 'badge-expired';
                        if ($sc['verification_status'] === 'Suspended') $stClass = 'badge-suspended';
                        if ($sc['verification_status'] === 'Invalid' || $sc['verification_status'] === 'Revoked') $stClass = 'badge-revoked';
                        ?>
                        <span class="badge-status <?= $stClass ?>"><?= htmlspecialchars($sc['verification_status']) ?></span>
                      </td>
                      <td class="text-muted"><?= date('h:i A', strtotime($sc['scanned_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="5" class="text-center py-3 text-muted">No gate scans recorded yet.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Pending Applications -->
      <div class="col-lg-5">
        <div class="card card-adssu overflow-hidden">
          <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0"><i class="fas fa-envelope-open-text me-2 text-warning"></i> Latest ID Requests</h6>
            <a href="<?= BASE_URL ?>admin/requests.php" class="small text-success text-decoration-none fw-bold">Manage &rarr;</a>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
              <thead class="table-light">
                <tr>
                  <th>Applicant</th>
                  <th>Type</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($recentRequests)): ?>
                  <?php foreach ($recentRequests as $req): ?>
                    <tr>
                      <td>
                        <div class="fw-bold text-dark"><?= htmlspecialchars($req['full_name']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($req['id_number']) ?></small>
                      </td>
                      <td><?= htmlspecialchars($req['request_type']) ?></td>
                      <td>
                        <span class="badge bg-warning text-dark"><?= htmlspecialchars($req['status']) ?></span>
                      </td>
                      <td>
                        <a href="<?= BASE_URL ?>admin/requests.php?id=<?= $req['id'] ?>" class="btn btn-outline-success btn-sm py-0 px-2">Review</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="4" class="text-center py-3 text-muted">No pending requests.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const ctx = document.getElementById('collegeChart');
  if (ctx) {
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($collegeLabels) ?>,
        datasets: [{
          label: 'Enrolled Students',
          data: <?= json_encode($collegeCounts) ?>,
          backgroundColor: '#064e3b',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 }
          }
        }
      }
    });
  }
});
</script>
</body>
</html>
