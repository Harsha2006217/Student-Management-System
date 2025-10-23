<?php
// config.php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'studentdb');

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to generate alphanumeric role number
function generateRoleNumber($pdo) {
    $prefix = 'STU';
    $unique = false;
    $roleNumber = '';
    
    while (!$unique) {
        $random = strtoupper(substr(md5(uniqid()), 0, 7));
        $roleNumber = $prefix . $random;
        
        // Check if it already exists
        $stmt = $pdo->prepare("SELECT id FROM students WHERE rolenumber = ?");
        $stmt->execute([$roleNumber]);
        if ($stmt->rowCount() == 0) {
            $unique = true;
        }
    }
    
    return $roleNumber;
}

// Function to calculate grade based on marks
function calculateGrade($marks) {
    if ($marks >= 90) return 'A+';
    if ($marks >= 80) return 'A';
    if ($marks >= 70) return 'B+';
    if ($marks >= 60) return 'B';
    if ($marks >= 50) return 'C';
    if ($marks >= 40) return 'D';
    return 'F';
}
?>