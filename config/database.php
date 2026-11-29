<?php
/**
 * ADSSU DIGITAL IDENTIFICATION AND VERIFICATION APPLICATION
 * Database Configuration & Connection (PDO)
 * Agusan del Sur State University
 * Supports Automatic Switching: Localhost (XAMPP) & Online Hosting (InfinityFree / Custom Domain)
 */

// ============================================================================
// ENVIRONMENT DETECTION: LOCALHOST (XAMPP) VS ONLINE (INFINITYFREE / CLOUD)
// ============================================================================
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';

// Check if running in a local development environment
$isLocalhost = (
    $httpHost === 'localhost' ||
    $httpHost === '127.0.0.1' ||
    strpos($httpHost, '192.168.') === 0 ||
    strpos($httpHost, '10.') === 0 ||
    strpos($httpHost, '::1') !== false
);

if ($isLocalhost) {
    // ------------------------------------------------------------------------
    // 1. LOCALHOST / XAMPP ENVIRONMENT CONFIGURATION
    // ------------------------------------------------------------------------
    define('IS_ONLINE', false);
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'adssu_db');
    define('DB_CHARSET', 'utf8mb4');
} else {
    // ------------------------------------------------------------------------
    // 2. ONLINE HOSTING / INFINITYFREE CONFIGURATION
    // Enter your InfinityFree vPanel MySQL credentials below:
    // (Found in InfinityFree Client Area -> Manage -> Database Details)
    // ------------------------------------------------------------------------
    define('IS_ONLINE', true);
    
    // InfinityFree MySQL Hostname (e.g. sql100.infinityfree.com or sql205.epizy.com)
    define('DB_HOST', getenv('DB_HOST') ?: 'sql303.infinityfree.com'); 
    
    // InfinityFree MySQL Username (e.g. epiz_12345678)
    define('DB_USER', getenv('DB_USER') ?: 'if0_43484017');
    
    // InfinityFree MySQL Password (Your vPanel account password)
    define('DB_PASS', getenv('DB_PASS') ?: 'XVdezoCX1yf');
    
    // InfinityFree Database Name (e.g. epiz_12345678_adssu_db)
    define('DB_NAME', getenv('DB_NAME') ?: 'if0_43484017_verify_adssu');
    
    define('DB_CHARSET', 'utf8mb4');
}

// System Info
define('APP_NAME', 'ADSSU Digital ID & Verification');
define('APP_ACRONYM', 'ADSSU-DIVA');
define('UNIVERSITY_NAME', 'Agusan del Sur State University');

// Establish PDO Connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // On localhost: If the database does not exist yet, try to auto-create and import schema
    if (!$isLocalhost) {
        die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border:1px solid #f87171;border-radius:8px;max-width:700px;margin:50px auto;'>"
            . "<h2>InfinityFree Database Connection Notice</h2>"
            . "<p>Could not connect to the remote MySQL database. Please verify your InfinityFree MySQL settings in <code>config/database.php</code>:</p>"
            . "<ul>"
            . "<li><strong>Host:</strong> " . htmlspecialchars(DB_HOST) . "</li>"
            . "<li><strong>User:</strong> " . htmlspecialchars(DB_USER) . "</li>"
            . "<li><strong>Database:</strong> " . htmlspecialchars(DB_NAME) . "</li>"
            . "</ul>"
            . "<p><strong>Details:</strong> " . htmlspecialchars($e->getMessage()) . "</p>"
            . "</div>");
    }

    if ($e->getCode() == 1049) {
        try {
            $rootPdo = new PDO("mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]);
            $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Reconnect to newly created database
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Auto-load database.sql if present
            $sqlFile = __DIR__ . '/../database.sql';
            if (file_exists($sqlFile)) {
                $sqlContent = file_get_contents($sqlFile);
                $pdo->exec($sqlContent);
            }
        } catch (PDOException $ex) {
            die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border:1px solid #f87171;border-radius:8px;max-width:700px;margin:50px auto;'>"
                . "<h2>Database Connection Error</h2>"
                . "<p>Could not connect to MySQL server. Please ensure MySQL is running in your XAMPP Control Panel.</p>"
                . "<p><strong>Error details:</strong> " . htmlspecialchars($ex->getMessage()) . "</p>"
                . "<hr style='border:0;border-top:1px solid #f87171;margin:15px 0;'>"
                . "<p><strong>Quick Fix:</strong> Open phpMyAdmin (<a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a>) and import the <code>database.sql</code> file included in this project.</p>"
                . "</div>");
        }
    } else {
        die("<div style='font-family:sans-serif;padding:30px;background:#fee2e2;color:#991b1b;border:1px solid #f87171;border-radius:8px;max-width:700px;margin:50px auto;'>"
            . "<h2>Database Connection Error</h2>"
            . "<p>Please ensure MySQL is running in your XAMPP Control Panel.</p>"
            . "<p><strong>Details:</strong> " . htmlspecialchars($e->getMessage()) . "</p>"
            . "<hr style='border:0;border-top:1px solid #f87171;margin:15px 0;'>"
            . "<p>Please import <code>database.sql</code> in phpMyAdmin.</p>"
            . "</div>");
    }
}

// Dynamic Base URL detection (Fully compatible with Localhost, InfinityFree, and Reverse Proxies)
if (!function_exists('getBaseUrl')) {
    function getBaseUrl() {
        $isHttps = (
            (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ||
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
            (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') ||
            (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false)
        );
        $protocol = $isHttps ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // Find folder path
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = dirname($script);
        
        // Normalize backslashes to forward slashes for Windows
        $dir = str_replace('\\', '/', $dir);
        
        // If we are in subfolders like /admin, /student, /guard, /api, strip them
        $dir = preg_replace('/(\/admin|\/student|\/guard|\/includes|\/config|\/api).*$/i', '', $dir);
        if ($dir === '/' || $dir === '\\') {
            $dir = '';
        }
        
        return rtrim($protocol . $host . $dir, '/') . '/';
    }
}

define('BASE_URL', getBaseUrl());
