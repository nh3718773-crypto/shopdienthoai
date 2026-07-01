<?php
require_once 'database.php';

$ten_admin = "Sếp Tổng";                 // Đổi tên bạn ở đây
$email_admin = "boss@phonevip.com";      // Đổi email bạn ở đây
$mat_khau = "123456";                    // Đổi mật khẩu ở đây

$hashed_password = password_hash($mat_khau, PASSWORD_DEFAULT);

try {
    // Kiểm tra xem email này đã tồn tại chưa
    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmtCheck->execute([$email_admin]);
    
    if ($stmtCheck->fetch()) {
        echo "<h3 style='color: orange;'>Tài khoản email <b>{$email_admin}</b> đã tồn tại! Vui lòng chọn email khác.</h3>";
    } else {
        // Chèn vào database với role_id = 1 (Quyền Admin cao nhất)
        $sqlInsert = "INSERT INTO users (role_id, full_name, email, password, status) VALUES (1, ?, ?, ?, 'active')";
        $stmtInsert = $pdo->prepare($sqlInsert);
        
        if ($stmtInsert->execute([$ten_admin, $email_admin, $hashed_password])) {
            echo "<h3 style='color: green;'>✅ Cấp tài khoản Admin thành công!</h3>";
            echo "<p><b>Tên:</b> {$ten_admin}</p>";
            echo "<p><b>Email:</b> {$email_admin}</p>";
            echo "<p><b>Mật khẩu:</b> {$mat_khau}</p>";
            echo "<p><a href='login.php'>Bấm vào đây để Đăng nhập ngay</a></p>";
        }
    }
} catch (PDOException $e) {
    echo "<h3 style='color: red;'>Lỗi hệ thống: " . $e->getMessage() . "</h3>";
}
?>