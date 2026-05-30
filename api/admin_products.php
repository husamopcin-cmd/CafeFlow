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

$user = $_SESSION['user'];
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($db);
        break;
    case 'POST':
        handlePost($db, $user);
        break;
    case 'PUT':
        handlePut($db, $user);
        break;
    case 'DELETE':
        handleDelete($db, $user);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        break;
}

/**
 * Handle GET: Return all products (even unavailable ones)
 */
function handleGet($db) {
    try {
        $stmt = $db->query("SELECT * FROM products ORDER BY category ASC, name ASC");
        $products = $stmt->fetchAll();
        echo json_encode([
            'success' => true,
            'data' => $products
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Helper to insert audit logs
 */
function writeAuditLog($db, $userId, $action, $details) {
    $logStmt = $db->prepare("
        INSERT INTO audit_logs (user_id, action, details, ip_address) 
        VALUES (:user_id, :action, :details, :ip_address)
    ");
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $logStmt->execute([
        'user_id' => $userId,
        'action' => $action,
        'details' => $details,
        'ip_address' => $ip
    ]);
}

/**
 * Handle POST: Create new product
 */
function handlePost($db, $user) {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input['name']) || empty($input['category']) || !isset($input['price'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Lütfen tüm zorunlu alanları doldurun.']);
            return;
        }
        
        $name = trim($input['name']);
        $category = trim($input['category']);
        $price = floatval($input['price']);
        $is_available = isset($input['is_available']) ? intval($input['is_available']) : 1;
        
        if ($price <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Fiyat 0\'dan büyük olmalıdır.']);
            return;
        }
        
        $db->beginTransaction();
        
        $stmt = $db->prepare("INSERT INTO products (name, category, price, is_available) VALUES (:name, :category, :price, :is_available)");
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'is_available' => $is_available
        ]);
        
        $productId = $db->lastInsertId();
        
        // Log action
        $details = "Yeni ürün eklendi. ID: #$productId, İsim: '$name', Kategori: '$category', Fiyat: $price TL, Durum: " . ($is_available ? 'Aktif' : 'Pasif');
        writeAuditLog($db, $user['id'], 'Ürün Eklendi', $details);
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün başarıyla eklendi.'
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle PUT: Update product details
 */
function handlePut($db, $user) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ürün ID gereklidir.']);
        return;
    }
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (empty($input['name']) || empty($input['category']) || !isset($input['price'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Lütfen tüm zorunlu alanları doldurun.']);
            return;
        }
        
        $name = trim($input['name']);
        $category = trim($input['category']);
        $price = floatval($input['price']);
        $is_available = intval($input['is_available'] ?? 1);
        
        if ($price <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Fiyat 0\'dan büyük olmalıdır.']);
            return;
        }
        
        // Fetch current details for comparing in logs
        $check = $db->prepare("SELECT * FROM products WHERE id = :id");
        $check->execute(['id' => $id]);
        $oldProduct = $check->fetch();
        
        if (!$oldProduct) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
            return;
        }
        
        $db->beginTransaction();
        
        $stmt = $db->prepare("
            UPDATE products 
            SET name = :name, category = :category, price = :price, is_available = :is_available 
            WHERE id = :id
        ");
        
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'is_available' => $is_available,
            'id' => $id
        ]);
        
        // Log details
        $changes = [];
        if ($oldProduct['name'] !== $name) $changes[] = "İsim: '{$oldProduct['name']}' -> '$name'";
        if ($oldProduct['category'] !== $category) $changes[] = "Kategori: '{$oldProduct['category']}' -> '$category'";
        if (floatval($oldProduct['price']) !== $price) $changes[] = "Fiyat: {$oldProduct['price']} TL -> $price TL";
        if (intval($oldProduct['is_available']) !== $is_available) {
            $changes[] = "Durum: " . ($oldProduct['is_available'] ? 'Aktif' : 'Pasif') . " -> " . ($is_available ? 'Aktif' : 'Pasif');
        }
        
        $changeDesc = empty($changes) ? "Değişiklik yapılmadı." : implode(', ', $changes);
        $details = "Ürün güncellendi. ID: #$id, İsim: '$name'. Yapılan Değişiklikler: $changeDesc";
        
        writeAuditLog($db, $user['id'], 'Ürün Güncellendi', $details);
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün başarıyla güncellendi.'
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle DELETE: Delete a product
 */
function handleDelete($db, $user) {
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ürün ID gereklidir.']);
        return;
    }
    
    try {
        // Fetch product details first for logging
        $check = $db->prepare("SELECT * FROM products WHERE id = :id");
        $check->execute(['id' => $id]);
        $prod = $check->fetch();
        
        if (!$prod) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
            return;
        }
        
        $db->beginTransaction();
        
        $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute(['id' => $id]);
        
        // Log action
        $details = "Ürün kalıcı olarak silindi. ID: #$id, İsim: '{$prod['name']}', Kategori: '{$prod['category']}', Fiyat: {$prod['price']} TL";
        writeAuditLog($db, $user['id'], 'Ürün Silindi', $details);
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Ürün başarıyla silindi.'
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
