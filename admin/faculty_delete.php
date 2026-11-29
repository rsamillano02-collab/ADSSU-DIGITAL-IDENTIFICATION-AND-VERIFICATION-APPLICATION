<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT employee_id, first_name, last_name, email, photo FROM faculty_staff WHERE id = ?");
        $stmt->execute([$id]);
        $fac = $stmt->fetch();

        if ($fac) {
            $empId = $fac['employee_id'];
            $email = $fac['email'] ?? '';

            // 1. Delete associated Digital ID cards
            $delCard = $pdo->prepare("DELETE FROM id_cards WHERE member_identifier = ?");
            $delCard->execute([$empId]);

            // 2. Delete linked user account
            $delUser = $pdo->prepare("DELETE FROM users WHERE username = ? OR related_id = ? OR email = ?");
            $delUser->execute([$empId, $empId, $email]);

            // 3. Delete related ID Applications & Replacement Requests
            $delReq = $pdo->prepare("DELETE FROM id_requests WHERE id_number = ? OR email = ?");
            $delReq->execute([$empId, $email]);

            // 4. Delete related Campus Verification & Gate Audit Logs
            $delLogs = $pdo->prepare("DELETE FROM verification_logs WHERE identifier = ?");
            $delLogs->execute([$empId]);

            // 5. Delete faculty/staff record
            $delFac = $pdo->prepare("DELETE FROM faculty_staff WHERE id = ?");
            $delFac->execute([$id]);

            // 6. Clean up uploaded photo if exists
            if (!empty($fac['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $fac['photo'])) {
                @unlink(__DIR__ . '/../uploads/photos/' . $fac['photo']);
            }

            logActivity($pdo, currentUser()['id'], currentUser()['username'], 'Personnel Deleted', "Deleted employee {$empId} ({$fac['first_name']} {$fac['last_name']}) and all related ID requests, cards, and gate audit logs.");
            setFlash('success', "Faculty/Staff member {$empId} and all associated ID requests, cards, and gate audit logs have been completely deleted.");
        }
    } catch (Exception $e) {
        setFlash('danger', "Error deleting faculty: " . $e->getMessage());
    }
}

header("Location: " . BASE_URL . "admin/faculty.php");
exit;
