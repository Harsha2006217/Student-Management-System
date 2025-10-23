<?php
include 'config.php';

header('Content-Type: application/json');

if (isset($_GET['department_id'])) {
    $department_id = (int)$_GET['department_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM courses WHERE department_id = ? ORDER BY course_name");
        $stmt->execute([$department_id]);
        $courses = $stmt->fetchAll();
        
        echo json_encode($courses);
    } catch(PDOException $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode([]);
}
?>