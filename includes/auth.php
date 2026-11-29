<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Authentication & Access Control Handler
 */

if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    @session_start();
}

/**
 * Check if any user is currently logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user data
 */
function currentUser() {
    if (!isLoggedIn()) return [];
    return [
        'id'            => $_SESSION['user_id'] ?? null,
        'username'      => (string)($_SESSION['username'] ?? ''),
        'full_name'     => (string)($_SESSION['full_name'] ?? ''),
        'email'         => (string)($_SESSION['email'] ?? ''),
        'role'          => (string)($_SESSION['role'] ?? ''),
        'related_id'    => (string)($_SESSION['related_id'] ?? ''),
        'profile_image' => (string)($_SESSION['profile_image'] ?? 'default_avatar.png'),
    ];
}

/**
 * Role checks
 */
function isAdmin() {
    return isLoggedIn() && (($_SESSION['role'] ?? '') === 'admin');
}

function isStaff() {
    return isLoggedIn() && (in_array($_SESSION['role'] ?? '', ['admin', 'staff']));
}

function isGuard() {
    return isLoggedIn() && (in_array($_SESSION['role'] ?? '', ['admin', 'security']));
}

function isStudent() {
    return isLoggedIn() && (($_SESSION['role'] ?? '') === 'student');
}

/**
 * Access gates / middleware
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: " . BASE_URL . "login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: " . BASE_URL . "index.php?error=unauthorized");
        exit;
    }
}

function requireStaffOrAdmin() {
    requireLogin();
    if (!isStaff()) {
        header("Location: " . BASE_URL . "index.php?error=unauthorized");
        exit;
    }
}

function requireGuard() {
    requireLogin();
    if (!isGuard()) {
        header("Location: " . BASE_URL . "index.php?error=unauthorized");
        exit;
    }
}

function requireStudent() {
    requireLogin();
    if (!isStudent()) {
        header("Location: " . BASE_URL . "index.php?error=unauthorized");
        exit;
    }
}
