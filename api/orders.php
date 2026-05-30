<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
$db = getDBConnection();

// Check authentication
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Lütfen giriş yapın.']);
    exit;
}

$user = $_SESSION['user'];
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($db, $user);
        break;
    case 'POST':
        handlePost($db, $user);
        break;
    case 'PUT':
        handlePut($db, $user);
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        break;
}

/**
 * Handle GET: Customers see their own orders; Admins see all system orders
 */
function handleGet($db, $user) {
    try {
        if ($user['role'] === 'admin') {
            // Admins see all orders with user details
            $stmt = $db->query("
                SELECT o.*, u.username 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC
            ");
            $orders = $stmt->fetchAll();
        } else {
            // Customers see only their own orders
            $stmt = $db->prepare("
                SELECT * FROM orders 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC
            ");
            $stmt->execute(['user_id' => $user['id']]);
            $orders = $stmt->fetchAll();
        }
        
        // Fetch items for each order
        $detailedOrders = [];
        foreach ($orders as $order) {
            $itemStmt = $db->prepare("
                SELECT oi.*, p.name as product_name, p.category 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = :order_id
            ");
            $itemStmt->execute(['order_id' => $order['id']]);
            $items = $itemStmt->fetchAll();
            
            $order['items'] = $items;
            $detailedOrders[] = $order;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $detailedOrders
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Handle POST: Submit cart as a new Order
 */
function handlePost($db, $user) {
    if (empty($_SESSION['cart'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Sepetiniz boş.']);
        return;
    }
    
    try {
        // Fetch cart items from DB to compute final prices
        $productIds = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        
        $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll();
        
        $totalPrice = 0.00;
        $orderItems = [];
        
        foreach ($products as $p) {
            $qty = intval($_SESSION['cart'][$p['id']]);
            $itemTotal = floatval($p['price']) * $qty;
            $totalPrice += $itemTotal;
            
            $orderItems[] = [
                'product_id' => $p['id'],
                'quantity' => $qty,
                'price' => floatval($p['price'])
            ];
        }
        
        // Start Database Transaction
        $db->beginTransaction();
        
        // 1. Insert into orders
        $orderStmt = $db->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (:user_id, :total_price, 'pending')");
        $orderStmt->execute([
            'user_id' => $user['id'],
            'total_price' => $totalPrice
        ]);
        $orderId = $db->lastInsertId();
        
        // 2. Insert order items
        $itemStmt = $db->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price_at_order) 
            VALUES (:order_id, :product_id, :quantity, :price_at_order)
        ");
        
        foreach ($orderItems as $item) {
            $itemStmt->execute([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price_at_order' => $item['price']
            ]);
        }
        
        // Commit Transaction
        $db->commit();
        
        // Clear Cart
        $_SESSION['cart'] = [];
        
        echo json_encode([
            'success' => true,
            'message' => 'Siparişiniz başarıyla alındı.',
            'order_id' => $orderId
        ]);
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Sipariş oluşturulurken hata: ' . $e->getMessage()]);
    }
}

/**
 * Handle PUT: Admins update order status & log the action
 */
function handlePut($db, $user) {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Bu işlem için yetkiniz yok.']);
        return;
    }
    
    $id = $_GET['id'] ?? null;
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Sipariş ID gereklidir.']);
        return;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Durum bilgisi gereklidir.']);
        return;
    }
    
    $newStatus = $input['status'];
    if (!in_array($newStatus, ['pending', 'preparing', 'completed', 'cancelled'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Geçersiz sipariş durumu.']);
        return;
    }
    
    try {
        // Fetch current order status for logs
        $checkStmt = $db->prepare("SELECT status, total_price FROM orders WHERE id = :id");
        $checkStmt->execute(['id' => $id]);
        $order = $checkStmt->fetch();
        
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Sipariş bulunamadı.']);
            return;
        }
        
        $oldStatus = $order['status'];
        
        if ($oldStatus === $newStatus) {
            echo json_encode(['success' => true, 'message' => 'Durum zaten aynı.']);
            return;
        }
        
        // Start transaction
        $db->beginTransaction();
        
        // 1. Update status
        $updateStmt = $db->prepare("UPDATE orders SET status = :status WHERE id = :id");
        $updateStmt->execute(['status' => $newStatus, 'id' => $id]);
        
        // 2. Log the administrative audit action
        $logStmt = $db->prepare("
            INSERT INTO audit_logs (user_id, action, details, ip_address) 
            VALUES (:user_id, :action, :details, :ip_address)
        ");
        
        $details = "Sipariş #$id durumu '$oldStatus' değerinden '$newStatus' değerine güncellendi. Toplam Tutar: {$order['total_price']} TL.";
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        
        $logStmt->execute([
            'user_id' => $user['id'],
            'action' => 'Sipariş Durumu Güncellendi',
            'details' => $details,
            'ip_address' => $ip
        ]);
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Sipariş durumu başarıyla güncellendi.',
            'data' => ['status' => $newStatus]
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
