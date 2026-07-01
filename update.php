<?php
session_start();
header('Content-Type: application/json');
require_once '../../database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Hết phiên đăng nhập.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

$cart_item_id = isset($data['cart_item_id']) ? intval($data['cart_item_id']) : 0;
$action = isset($data['action']) ? $data['action'] : ''; // 'increase', 'decrease', 'remove'

try {
    // Xác thực item này có đúng thuộc về giỏ hàng của user đang đăng nhập không
    $stmtCheck = $pdo->prepare("
        SELECT ci.id, ci.quantity 
        FROM cart_items ci
        JOIN carts c ON ci.cart_id = c.id
        WHERE ci.id = ? AND c.user_id = ?
    ");
    $stmtCheck->execute([$cart_item_id, $user_id]);
    $item = $stmtCheck->fetch();

    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Không tìm thấy sản phẩm hợp lệ.']);
        exit;
    }

    if ($action === 'remove') {
        $pdo->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$cart_item_id]);
    } elseif ($action === 'increase') {
        $pdo->prepare("UPDATE cart_items SET quantity = quantity + 1 WHERE id = ?")->execute([$cart_item_id]);
    } elseif ($action === 'decrease') {
        if ($item['quantity'] > 1) {
            $pdo->prepare("UPDATE cart_items SET quantity = quantity - 1 WHERE id = ?")->execute([$cart_item_id]);
        } else {
            // Nếu giảm về 0 thì tự xóa
            $pdo->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$cart_item_id]);
        }
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>