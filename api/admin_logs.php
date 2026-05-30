<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
$db = getDBConnection();

// Authenticate Admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok.']);
    exit;
}

try {
    // Fetch logs with admin username
    $stmt = $db->query("
        SELECT al.*, u.username 
        FROM audit_logs al 
        JOIN users u ON al.user_id = u.id 
        ORDER BY al.created_at DESC
    ");
    $logs = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => $logs
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
