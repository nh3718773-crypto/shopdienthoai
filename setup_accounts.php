<?php
require_once 'database.php';

// Mật khẩu mặc định cho các tài khoản
$default_password = '123456';
$hashed_password = password_hash($default_password, PASSWORD_DEFAULT);

// Danh sách tài khoản cần tạo
$accounts = [
    [
        'role_id' => 1, // 1 là Admin
        'full_name' => 'Quản trị viên (Admin)',
        'email' => 'admin@phonevip.com'
    ],
    [
        'role_id' => 2, // 2 là Staff
        'full_name' => 'Nhân viên Bán hàng',
        'email' => 'staff@phonevip.com'
    ]
];

echo "<h2>Đang thiết lập tài khoản...</h2>";

foreach ($accounts as $acc) {
    // Kiểm tra xem email đã tồn tại chưa để tránh lỗi trùng lặp
    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmtCheck->execute([$acc['email']]);
    
    if (!$stmtCheck->fetch()) {
        // Thêm tài khoản mới
        $sqlInsert = "INSERT INTO users (role_id, full_name, email, password, status) VALUES (?, ?, ?, ?, 'active')";
        $stmtInsert = $pdo->prepare($sqlInsert);
        
        if ($stmtInsert->execute([$acc['role_id'], $acc['full_name'], $acc['email'], $hashed_password])) {
            echo "<p style='color: green;'>✅ Đã tạo thành công: <b>{$acc['email']}</b> (Quyền: {$acc['role_id']})</p>";
        } else {
            echo "<p style='color: red;'>❌ Lỗi khi tạo: {$acc['email']}</p>";
        }
    } else {
        echo "<p style='color: orange;'>⚠️ Tài khoản <b>{$acc['email']}</b> đã tồn tại trong hệ thống.</p>";
    }
}

echo "<h3>Hoàn tất! Mật khẩu mặc định cho cả 2 tài khoản là: <b style='color:red;'>123456</b></h3>";
echo "<p>Vui lòng xóa file <b>setup_accounts.php</b> này đi để bảo mật hệ thống.</p>";
?>