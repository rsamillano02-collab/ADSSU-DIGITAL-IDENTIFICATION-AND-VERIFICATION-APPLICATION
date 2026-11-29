<?php
$pageTitle = "Track Application Status - ADSSU Portal";
require_once __DIR__ . '/includes/header.php';

$tracking = trim($_GET['tracking'] ?? '');
$requests = [];

if (!empty($tracking)) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM id_requests 
            WHERE tracking_number = ? OR id_number = ?
            ORDER BY created_at DESC
        ");
        $stmt->execute([$tracking, $tracking]);
        $requests = $stmt->fetchAll();
    } catch (Exception $e) {
        $requests = [];
    }
}
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">

      <div class="card shadow-sm border-0 rounded-4 p-4 mb-4 bg-white">
        <h4 class="fw-bold text-dark mb-1">
          <i class="fas fa-search-location text-success me-2"></i> Track ID Application Status
        </h4>
        <p class="text-muted small mb-3">
          Check real-time issuance status using your Tracking Reference Number (e.g. <code>REQ-2024-00101</code>) or your Student/Employee ID.
        </p>

        <form action="<?= BASE_URL ?>track_request.php" method="GET" class="d-flex gap-2">
          <input type="text" name="tracking" class="form-control" placeholder="Enter Tracking No. (e.g. REQ-2024-00101) or ID Number" value="<?= htmlspecialchars($tracking) ?>" required autofocus>
          <button type="submit" class="btn btn-adssu px-4">Track</button>
        </form>
      </div>

      <?php if (!empty($tracking)): ?>
        <?php if (!empty($requests)): ?>
          <?php foreach ($requests as $req): ?>
            <div class="card shadow-sm border-0 rounded-4 mb-4 overflow-hidden bg-white">
              <div class="card-header bg-light py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                  <span class="text-muted small">Tracking No:</span>
                  <span class="font-monospace fw-bold text-success fs-6 ms-1"><?= htmlspecialchars($req['tracking_number']) ?></span>
                </div>
                <div>
                  <?php
                  $st = $req['status'];
                  $badgeClass = 'bg-secondary';
                  if ($st === 'Pending') $badgeClass = 'bg-warning text-dark';
                  if ($st === 'Approved') $badgeClass = 'bg-info text-dark';
                  if ($st === 'Printing') $badgeClass = 'bg-primary';
                  if ($st === 'Ready for Pickup') $badgeClass = 'bg-success';
                  if ($st === 'Completed') $badgeClass = 'bg-success';
                  if ($st === 'Rejected') $badgeClass = 'bg-danger';
                  ?>
                  <span class="badge <?= $badgeClass ?> px-3 py-2 text-uppercase"><?= htmlspecialchars($st) ?></span>
                </div>
              </div>

              <div class="card-body p-4">
                <div class="row g-3">
                  <div class="col-sm-6">
                    <small class="text-muted d-block">Applicant Name:</small>
                    <strong class="text-dark"><?= htmlspecialchars($req['full_name']) ?></strong>
                  </div>
                  <div class="col-sm-6">
                    <small class="text-muted d-block">ID Number:</small>
                    <strong class="text-dark font-monospace"><?= htmlspecialchars($req['id_number']) ?></strong>
                  </div>
                  <div class="col-sm-6">
                    <small class="text-muted d-block">Request Type:</small>
                    <span class="fw-semibold text-primary"><?= htmlspecialchars($req['request_type']) ?></span>
                  </div>
                  <div class="col-sm-6">
                    <small class="text-muted d-block">Department / Course:</small>
                    <span class="text-dark"><?= htmlspecialchars($req['course_or_position']) ?></span>
                  </div>
                  <div class="col-12">
                    <small class="text-muted d-block">Date Submitted:</small>
                    <span class="text-dark"><?= formatDate($req['created_at'], 'F d, Y &bull; h:i A') ?></span>
                  </div>
                </div>

                <!-- Status Progress bar -->
                <div class="mt-4 pt-3 border-top">
                  <h6 class="fw-bold text-dark small text-uppercase mb-3">Workflow Timeline:</h6>
                  <?php if ($req['status'] === 'Rejected'): ?>
                    <div class="alert alert-danger py-2 small mb-0">
                      <i class="fas fa-times-circle me-1"></i> <strong>Request Rejected:</strong> <?= htmlspecialchars($req['admin_remarks'] ?? 'Please contact the Registrar office for clarification.') ?>
                    </div>
                  <?php else: ?>
                    <div class="position-relative m-4">
                      <div class="progress" style="height: 4px;">
                        <?php
                        $progress = 20;
                        if ($req['status'] === 'Under Review') $progress = 40;
                        if ($req['status'] === 'Approved') $progress = 60;
                        if ($req['status'] === 'Printing') $progress = 80;
                        if ($req['status'] === 'Ready for Pickup' || $req['status'] === 'Completed') $progress = 100;
                        ?>
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $progress ?>%"></div>
                      </div>
                      <div class="d-flex justify-content-between position-absolute top-50 start-0 end-0 translate-middle-y">
                        <span class="badge <?= $progress >= 20 ? 'bg-success' : 'bg-light text-muted border' ?> rounded-pill" title="Pending">1. Submitted</span>
                        <span class="badge <?= $progress >= 60 ? 'bg-success' : 'bg-light text-muted border' ?> rounded-pill" title="Approved">2. Approved</span>
                        <span class="badge <?= $progress >= 80 ? 'bg-success' : 'bg-light text-muted border' ?> rounded-pill" title="Printing">3. Printing</span>
                        <span class="badge <?= $progress >= 100 ? 'bg-success' : 'bg-light text-muted border' ?> rounded-pill" title="Ready">4. Ready for Pickup</span>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>

                <?php if (!empty($req['admin_remarks']) && $req['status'] !== 'Rejected'): ?>
                  <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
                    <i class="fas fa-comment-alt me-1"></i> <strong>Registrar Note:</strong> <?= htmlspecialchars($req['admin_remarks']) ?>
                  </div>
                <?php endif; ?>

                <?php if ($req['status'] === 'Ready for Pickup'): ?>
                  <div class="alert alert-success py-2 px-3 small mt-3 mb-0 text-center">
                    <i class="fas fa-check-circle me-1"></i> <strong>Your PVC ID Card is ready for release!</strong> Please proceed to the Office of the Registrar (Window 3) with your valid claim slip or valid government ID.
                  </div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="alert alert-warning text-center p-4 rounded-4 shadow-sm">
            <i class="fas fa-exclamation-triangle fa-3x mb-2 text-warning"></i>
            <h5>No Application Found</h5>
            <p class="small text-muted mb-0">We could not find any ID application with tracking number or student ID <strong><?= htmlspecialchars($tracking) ?></strong>. Please double-check your input.</p>
          </div>
        <?php endif; ?>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
