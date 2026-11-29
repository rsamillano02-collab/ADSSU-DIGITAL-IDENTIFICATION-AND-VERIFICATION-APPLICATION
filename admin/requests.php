<?php
$pageTitle = "ID Applications & Replacement Requests";
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$user = currentUser() ?? [];

// Handle Delete Request
if (isset($_GET['action'], $_GET['delete_id']) && $_GET['action'] === 'delete') {
    $delId = (int)$_GET['delete_id'];
    try {
        $stmtDel = $pdo->prepare("SELECT tracking_number, id_number, photo_file, proof_document FROM id_requests WHERE id = ?");
        $stmtDel->execute([$delId]);
        $reqToDelete = $stmtDel->fetch();
        if ($reqToDelete) {
            // Remove uploaded files if present
            if (!empty($reqToDelete['photo_file']) && file_exists(__DIR__ . '/../uploads/photos/' . $reqToDelete['photo_file'])) {
                @unlink(__DIR__ . '/../uploads/photos/' . $reqToDelete['photo_file']);
            }
            if (!empty($reqToDelete['proof_document']) && file_exists(__DIR__ . '/../uploads/documents/' . $reqToDelete['proof_document'])) {
                @unlink(__DIR__ . '/../uploads/documents/' . $reqToDelete['proof_document']);
            }

            $pdo->prepare("DELETE FROM id_requests WHERE id = ?")->execute([$delId]);
            logActivity($pdo, $user['id'] ?? null, $user['username'] ?? 'staff', 'ID Request Deleted', "Deleted ID application {$reqToDelete['tracking_number']} (ID {$reqToDelete['id_number']})");
            setFlash('success', "Application request <strong>{$reqToDelete['tracking_number']}</strong> has been permanently deleted.");
        }
    } catch (Exception $e) {
        setFlash('danger', "Error deleting request: " . $e->getMessage());
    }
    header("Location: " . BASE_URL . "admin/requests.php");
    exit;
}

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['status'])) {
    $reqId = (int)$_POST['request_id'];
    $newStatus = clean($_POST['status']);
    $remarks = clean($_POST['admin_remarks'] ?? '');

    try {
        $upd = $pdo->prepare("
            UPDATE id_requests 
            SET status = ?, admin_remarks = ?, processed_by = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $processor = !empty($user['full_name']) ? $user['full_name'] : 'Registrar Staff';
        $upd->execute([$newStatus, $remarks, $processor, $reqId]);

        // If Approved, Printing, Ready for Pickup, or Completed: ACTIVATE student/personnel & ID card!
        $reqDataStmt = $pdo->prepare("SELECT id_number, applicant_type FROM id_requests WHERE id = ?");
        $reqDataStmt->execute([$reqId]);
        $reqData = $reqDataStmt->fetch();

        if ($reqData) {
            $idNum = $reqData['id_number'];
            $appType = $reqData['applicant_type'];

            if (in_array($newStatus, ['Approved', 'Completed', 'Ready for Pickup', 'Printing'])) {
                if ($appType === 'Student') {
                    $pdo->prepare("UPDATE students SET status = 'Active' WHERE student_id = ?")->execute([$idNum]);
                } else {
                    $pdo->prepare("UPDATE faculty_staff SET status = 'Active' WHERE employee_id = ?")->execute([$idNum]);
                }
                $pdo->prepare("UPDATE id_cards SET status = 'Active' WHERE member_identifier = ?")->execute([$idNum]);
                $pdo->prepare("UPDATE users SET status = 'active' WHERE related_id = ? OR username = ?")->execute([$idNum, $idNum]);
            } elseif ($newStatus === 'Rejected') {
                if ($appType === 'Student') {
                    $pdo->prepare("UPDATE students SET status = 'Inactive' WHERE student_id = ?")->execute([$idNum]);
                } else {
                    $pdo->prepare("UPDATE faculty_staff SET status = 'Resigned' WHERE employee_id = ?")->execute([$idNum]);
                }
                $pdo->prepare("UPDATE id_cards SET status = 'Revoked' WHERE member_identifier = ?")->execute([$idNum]);
            }
        }

        logActivity($pdo, $user['id'] ?? null, $user['username'] ?? 'staff', 'Request Status Updated', "Updated request ID {$reqId} to {$newStatus}");
        setFlash('success', "Request status successfully updated to <strong>{$newStatus}</strong>. Digital ID credential state updated.");
        header("Location: " . BASE_URL . "admin/requests.php");
        exit;
    } catch (Exception $e) {
        setFlash('danger', "Error updating request: " . $e->getMessage());
    }
}

$status_filter = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$query = "SELECT * FROM id_requests WHERE 1=1";
$params = [];

if (!empty($status_filter)) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (tracking_number LIKE ? OR id_number LIKE ? OR full_name LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term; $params[] = $term; $params[] = $term;
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>assets/images/adssu_logo.png">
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
        <h3 class="fw-bold text-dark mb-0 fs-4 fs-md-3">ID Applications & Requests</h3>
        <p class="text-muted small mb-0">Review online applications, renewals, and lost ID card replacement requests.</p>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="card card-adssu p-3 mb-4">
      <form action="<?= BASE_URL ?>admin/requests.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-6">
          <div class="input-group input-group-sm">
            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
            <input type="text" name="search" class="form-control" placeholder="Search tracking number, ID number, applicant name..." value="<?= htmlspecialchars($search) ?>">
          </div>
        </div>

        <div class="col-md-4">
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending Review</option>
            <option value="Approved" <?= $status_filter === 'Approved' ? 'selected' : '' ?>>Approved</option>
            <option value="Printing" <?= $status_filter === 'Printing' ? 'selected' : '' ?>>In Printing Queue</option>
            <option value="Ready for Pickup" <?= $status_filter === 'Ready for Pickup' ? 'selected' : '' ?>>Ready for Pickup</option>
            <option value="Completed" <?= $status_filter === 'Completed' ? 'selected' : '' ?>>Completed / Released</option>
            <option value="Rejected" <?= $status_filter === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
          </select>
        </div>

        <div class="col-md-2 d-flex gap-1">
          <button type="submit" class="btn btn-adssu btn-sm w-100">Filter</button>
          <a href="<?= BASE_URL ?>admin/requests.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-times"></i></a>
        </div>
      </form>
    </div>

    <!-- Requests Table -->
    <div class="card card-adssu overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Tracking No.</th>
              <th>Applicant</th>
              <th>ID Number</th>
              <th>Request Type</th>
              <th>Department / Course</th>
              <th>Date Submitted</th>
              <th>Status</th>
              <th class="text-end">Manage</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($requests)): ?>
              <?php foreach ($requests as $r): ?>
                <tr>
                  <td class="font-monospace fw-bold text-success"><?= htmlspecialchars($r['tracking_number']) ?></td>
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['full_name']) ?></div>
                    <small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
                  </td>
                  <td class="font-monospace"><?= htmlspecialchars($r['id_number']) ?></td>
                  <td>
                    <span class="badge bg-light text-primary border"><?= htmlspecialchars($r['request_type']) ?></span>
                  </td>
                  <td><?= htmlspecialchars($r['course_or_position']) ?></td>
                  <td><?= formatDate($r['created_at'], 'M d, Y') ?></td>
                  <td>
                    <?php
                    $b = 'bg-secondary';
                    if ($r['status'] === 'Pending') $b = 'bg-warning text-dark';
                    if ($r['status'] === 'Approved') $b = 'bg-info text-dark';
                    if ($r['status'] === 'Printing') $b = 'bg-primary';
                    if ($r['status'] === 'Ready for Pickup') $b = 'bg-success';
                    if ($r['status'] === 'Completed') $b = 'bg-success';
                    if ($r['status'] === 'Rejected') $b = 'bg-danger';
                    ?>
                    <span class="badge <?= $b ?> text-uppercase"><?= htmlspecialchars($r['status']) ?></span>
                  </td>
                  <td class="text-end text-nowrap">
                    <button class="btn btn-sm btn-outline-success me-1" data-bs-toggle="modal" data-bs-target="#modalReq<?= $r['id'] ?>" title="Review Application">
                      <i class="fas fa-edit me-1"></i> Review
                    </button>
                    <a href="<?= BASE_URL ?>admin/requests.php?action=delete&delete_id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to permanently delete this application request (<?= htmlspecialchars($r['tracking_number']) ?>)?');" title="Delete Request">
                      <i class="fas fa-trash"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="text-center py-4 text-muted">No ID requests found.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Review & Status Modals (Positioned outside table without fade to completely eliminate blinking/flickering) -->
    <?php if (!empty($requests)): ?>
      <?php foreach ($requests as $r): ?>
        <div class="modal" id="modalReq<?= $r['id'] ?>" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
          <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
              <div class="modal-header bg-success text-white">
                <h6 class="modal-title fw-bold">
                  <i class="fas fa-id-card me-2"></i> Review ID Application: <span class="font-monospace text-warning"><?= htmlspecialchars($r['tracking_number']) ?></span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
              </div>
              <form action="<?= BASE_URL ?>admin/requests.php" method="POST">
                <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                <div class="modal-body p-4">
                  <div class="row g-3">
                    <div class="col-md-6">
                      <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Applicant Full Name:</small>
                      <strong class="text-dark fs-6"><?= htmlspecialchars($r['full_name']) ?></strong>
                    </div>
                    <div class="col-md-6">
                      <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Student / Employee ID:</small>
                      <strong class="text-success font-monospace fs-6"><?= htmlspecialchars($r['id_number']) ?></strong>
                    </div>
                    <div class="col-md-6">
                      <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Classification & Program:</small>
                      <span class="text-dark"><?= htmlspecialchars($r['applicant_type']) ?> &bull; <?= htmlspecialchars($r['course_or_position']) ?></span>
                    </div>
                    <div class="col-md-6">
                      <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Contact Information:</small>
                      <span class="text-dark"><?= htmlspecialchars($r['contact_no']) ?> &bull; <?= htmlspecialchars($r['email']) ?></span>
                    </div>
                    <div class="col-12">
                      <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.7rem;">Applicant Stated Reason / Details:</small>
                      <div class="p-3 bg-light rounded-3 border small text-dark mt-1"><?= nl2br(htmlspecialchars($r['reason'] ?: 'No additional notes provided.')) ?></div>
                    </div>

                    <!-- Uploaded Image / Document Attachments Preview -->
                    <?php if (!empty($r['photo_file']) || !empty($r['proof_document'])): ?>
                      <div class="col-12">
                        <small class="text-muted d-block text-uppercase fw-semibold mb-2" style="font-size: 0.7rem;">Attached Files & Photo:</small>
                        <div class="d-flex flex-wrap gap-3 align-items-center p-3 bg-white border rounded-3">
                          <?php if (!empty($r['photo_file'])): ?>
                            <div class="text-center">
                              <img src="<?= BASE_URL ?>uploads/photos/<?= htmlspecialchars($r['photo_file']) ?>" 
                                   alt="Applicant ID Photo" 
                                   width="80" height="96" 
                                   class="rounded border shadow-sm object-fit-cover bg-light" 
                                   loading="eager"
                                   onerror="this.onerror=null; this.src='<?= BASE_URL ?>assets/images/default_avatar.png';">
                              <div style="font-size: 0.68rem;" class="text-muted mt-1 fw-bold">ID Photo</div>
                            </div>
                          <?php endif; ?>
                          <?php if (!empty($r['proof_document'])): ?>
                            <div>
                              <a href="<?= BASE_URL ?>uploads/attachments/<?= htmlspecialchars($r['proof_document']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-file-pdf me-1"></i> View Supporting Document
                              </a>
                            </div>
                          <?php endif; ?>
                        </div>
                      </div>
                    <?php endif; ?>

                    <div class="col-12"><hr class="my-2"></div>

                    <!-- Status Change Form -->
                    <div class="col-md-6">
                      <label class="form-label fw-bold text-dark small text-uppercase">Update Application Status</label>
                      <select name="status" class="form-select form-select-lg" required>
                        <option value="Pending" <?= $r['status'] === 'Pending' ? 'selected' : '' ?>>Pending Review</option>
                        <option value="Approved" <?= $r['status'] === 'Approved' ? 'selected' : '' ?>>Approve for PVC Printing</option>
                        <option value="Printing" <?= $r['status'] === 'Printing' ? 'selected' : '' ?>>Printing in Progress</option>
                        <option value="Ready for Pickup" <?= $r['status'] === 'Ready for Pickup' ? 'selected' : '' ?>>Ready for Pickup at Registrar</option>
                        <option value="Completed" <?= $r['status'] === 'Completed' ? 'selected' : '' ?>>Completed / Claimed</option>
                        <option value="Rejected" <?= $r['status'] === 'Rejected' ? 'selected' : '' ?>>Reject Application</option>
                      </select>
                    </div>

                    <div class="col-12">
                      <label class="form-label fw-bold text-dark small text-uppercase">Registrar Remarks / Pickup Instructions</label>
                      <textarea name="admin_remarks" class="form-control" rows="2" placeholder="e.g. Approved. Please proceed to Registrar window 3 and present COR."><?= htmlspecialchars($r['admin_remarks'] ?? '') ?></textarea>
                    </div>
                  </div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between">
                  <a href="<?= BASE_URL ?>admin/requests.php?action=delete&delete_id=<?= $r['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to permanently delete this application request?');">
                    <i class="fas fa-trash me-1"></i> Delete Request
                  </a>
                  <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-adssu btn-sm fw-bold px-4">Save &amp; Update Request</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
