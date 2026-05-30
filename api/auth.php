<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
$db = getDBConnection();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin($db);
        break;
    case 'register':
        handleRegister($db);
        break;
    case 'logout':
        handleLogout();
        break;
    case 'status':
        handleStatus();
        break;
    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Geçersiz işlem.']);
        break;
}

function handleLogin($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['username']) || empty($input['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Kullanıcı adı ve şifre gereklidir.']);
        return;
    }
    
    $username = trim($input['username']);
    $password = $input['password'];
    
    try {
        $stmt = $db->prepare("SELECT * FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            
            // Reinitialize cart on login if not set
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }
            
            echo json_encode([
                'success' => true,
                'message' => 'Giriş başarılı.',
                'user' => $_SESSION['user']
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı adı veya şifre.']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleRegister($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (empty($input['username']) || empty($input['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Kullanıcı adı ve şifre gereklidir.']);
        return;
    }
    
    $username = trim($input['username']);
    $password = $input['password'];
    
    if (strlen($username) < 3 || strlen($password) < 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Kullanıcı adı en az 3, şifre en az 5 karakter olmalıdır.']);
        return;
    }
    
    try {
        // Check if username exists
        $checkStmt = $db->prepare("SELECT id FROM users WHERE username = :username");
        $checkStmt->execute(['username' => $username]);
        if ($checkStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Bu kullanıcı adı zaten alınmış.']);
            return;
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, 'customer')");
        $stmt->execute([
            'username' => $username,
            'password' => $hashedPassword
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Kayıt başarıyla tamamlandı. Giriş yapabilirsiniz.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function handleLogout() {
    session_unset();
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Oturum kapatıldı.']);
}

function handleStatus() {
    if (isset($_SESSION['user'])) {
        echo json_encode([
            'success' => true,
            'logged_in' => true,
            'user' => $_SESSION['user']
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'logged_in' => false
        ]);
    }
}
?>
