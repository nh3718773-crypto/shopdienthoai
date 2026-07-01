<?php
session_start();
header('Content-Type: application/json');

// Vì file này nằm trong api/cart/, ta cần lùi lại 2 thư mục để gọi database.php
require_once '../../database.php'; 

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!']);
    exit;
}

$user_id = $_SESSION['user_id'];
// Đọc dữ liệu JSON gửi lên từ fetch API
$data = json_decode(file_get_contents('php://input'), true);

$product_id = isset($data['product_id']) ? intval($data['product_id']) : 0;
$variant_id = isset($data['variant_id']) ? intval($data['variant_id']) : 0;
$quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Dữ liệu không hợp lệ.']);
    exit;
}

try {
    // 1. Kiểm tra giỏ hàng của user, chưa có thì tạo mới
    $stmtCart = $pdo->prepare("SELECT id FROM carts WHERE user_id = ?");
    $stmtCart->execute([$user_id]);
    $cart = $stmtCart->fetch();
    
    if (!$cart) {
        $stmtInsertCart = $pdo->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $stmtInsertCart->execute([$user_id]);
        $cart_id = $pdo->lastInsertId();
    } else {
        $cart_id = $cart['id'];
    }

    // 2. Nếu từ trang chủ (variant_id = 0), tự động lấy biến thể rẻ nhất
    if ($variant_id == 0) {
        $stmtVar = $pdo->prepare("SELECT id FROM product_variants WHERE product_id = ? ORDER BY extra_price ASC LIMIT 1");
        $stmtVar->execute([$product_id]);
        $variant = $stmtVar->fetch();
        
        if ($variant) {
            $variant_id = $variant['id'];
        } else {
            echo json_encode(['success' => false, 'message' => 'Sản phẩm này chưa có phiên bản cấu hình.']);
            exit;
        }
    }

    // 3. Kiểm tra sản phẩm đã có trong giỏ hàng chưa
    $stmtCheck = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND variant_id = ?");
    $stmtCheck->execute([$cart_id, $variant_id]);
    $existingItem = $stmtCheck->fetch();

    if ($existingItem) {
        // Có rồi thì cộng dồn số lượng
        $new_qty = $existingItem['quantity'] + $quantity;
        $stmtUpdate = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
        $stmtUpdate->execute([$new_qty, $existingItem['id']]);
    } else {
        // Chưa có thì thêm dòng mới
        $stmtInsertItem = $pdo->prepare("INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (?, ?, ?)");
        $stmtInsertItem->execute([$cart_id, $variant_id, $quantity]);
    }

    echo json_encode(['success' => true, 'message' => 'Đã thêm sản phẩm vào giỏ hàng thành công!']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>