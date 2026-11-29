<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireStaffOrAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, email, photo FROM students WHERE id = ?");
        $stmt->execute([$id]);
        $student = $stmt->fetch();

        if ($student) {
            $studentId = $student['student_id'];
            $email = $student['email'] ?? '';

            // 1. Delete associated Digital ID cards
            $delCard = $pdo->prepare("DELETE FROM id_cards WHERE member_identifier = ?");
            $delCard->execute([$studentId]);

            // 2. Delete linked user account
            $delUser = $pdo->prepare("DELETE FROM users WHERE username = ? OR related_id = ? OR email = ?");
            $delUser->execute([$studentId, $studentId, $email]);

            // 3. Delete related ID Applications & Replacement Requests
            $delReq = $pdo->prepare("DELETE FROM id_requests WHERE id_number = ? OR email = ?");
            $delReq->execute([$studentId, $email]);

            // 4. Delete related Campus Verification & Gate Audit Logs
            $delLogs = $pdo->prepare("DELETE FROM verification_logs WHERE identifier = ?");
            $delLogs->execute([$studentId]);

            // 5. Delete student record
            $delStudent = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $delStudent->execute([$id]);

            // 6. Clean up uploaded photo if exists
            if (!empty($student['photo']) && file_exists(__DIR__ . '/../uploads/photos/' . $student['photo'])) {
                @unlink(__DIR__ . '/../uploads/photos/' . $student['photo']);
            }

            logActivity($pdo, currentUser()['id'], currentUser()['username'], 'Student Deleted', "Deleted student {$studentId} ({$student['first_name']} {$student['last_name']}) and all related ID requests, cards, and gate audit logs.");
            setFlash('success', "Student {$studentId} and all associated ID requests, cards, and gate audit logs have been completely deleted.");
        }
    } catch (Exception $e) {
        setFlash('danger', "Error deleting student: " . $e->getMessage());
    }
}

header("Location: " . BASE_URL . "admin/students.php");
exit;
