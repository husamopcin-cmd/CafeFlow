<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
$db = getDBConnection();

// Ensure cart is initialized
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($db);
        break;
    case 'POST':
        handlePost($db);
        break;
    case 'DELETE':
        handleDelete();
        break;
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
        break;
}

function handleGet($db) {
    if (empty($_SESSION['cart'])) {
        echo json_encode([
            'success' => true,
            'data' => [
                'items' => [],
                'total_price' => 0.00
            ]
        ]);
        return;
    }
    
    try {
        $productIds = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        
        $stmt = $db->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll();
        
        $cartItems = [];
        $totalPrice = 0.00;
        
        foreach ($products as $p) {
            $qty = intval($_SESSION['cart'][$p['id']]);
            $itemTotal = floatval($p['price']) * $qty;
            $totalPrice += $itemTotal;
            
            $cartItems[] = [
                'product_id' => $p['id'],
                'name' => $p['name'],
                'category' => $p['category'],
                'price' => floatval($p['price']),
                'quantity' => $qty,
                'total' => $itemTotal
            ];
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'items' => $cartItems,
                'total_price' => $totalPrice
            ]
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handlePost($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['product_id']) || !isset($input['quantity'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Product ID ve miktar gereklidir.']);
        return;
    }
    
    $productId = intval($input['product_id']);
    $qty = intval($input['quantity']);
    
    if ($qty <= 0) {
        // Remove item if quantity is set to 0 or less
        unset($_SESSION['cart'][$productId]);
        echo json_encode(['success' => true, 'message' => 'Ürün sepetten kaldırıldı.']);
        return;
    }
    
    try {
        // Validate product exists
        $stmt = $db->prepare("SELECT id FROM products WHERE id = :id AND is_available = 1");
        $stmt->execute(['id' => $productId]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı veya stokta yok.']);
            return;
        }
        
        // Save in session
        $_SESSION['cart'][$productId] = $qty;
        
        echo json_encode([
            'success' => true,
            'message' => 'Sepet güncellendi.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleDelete() {
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        $productId = intval($id);
        unset($_SESSION['cart'][$productId]);
        echo json_encode(['success' => true, 'message' => 'Ürün sepetten kaldırıldı.']);
    } else {
        $_SESSION['cart'] = [];
        echo json_encode(['success' => true, 'message' => 'Sepet tamamen temizlendi.']);
    }
}
?>
