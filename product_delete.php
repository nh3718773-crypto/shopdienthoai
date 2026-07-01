<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    echo json_encode(['success' => false, 'message' => 'Không có quyền truy cập.']);
    exit;
}

require_once '../database.php';

// Đọc dữ liệu JSON gửi lên từ Javascript
$data = json_decode(file_get_contents('php://input'), true);
$product_id = isset($data['id']) ? intval($data['id']) : 0;

if ($product_id > 0) {
    try {
        // CSDL đã cấu hình CASCADE nên chỉ cần xóa bảng gốc
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Lỗi CSDL: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID sản phẩm không hợp lệ.']);
}
?>