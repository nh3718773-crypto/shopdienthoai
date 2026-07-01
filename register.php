<?php
session_start();
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $errors[] = "Vui lòng điền đầy đủ thông tin.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Định dạng email không hợp lệ.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Mật khẩu xác nhận không khớp.";
    } else {
        $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmtCheck->execute([$email]);
        if ($stmtCheck->fetch()) {
            $errors[] = "Email này đã được đăng ký. Vui lòng sử dụng email khác.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sqlInsert = "INSERT INTO users (role_id, full_name, email, password, status) VALUES (3, ?, ?, ?, 'active')";
            $stmtInsert = $pdo->prepare($sqlInsert);
            
            if ($stmtInsert->execute([$full_name, $email, $hashed_password])) {
                $success = "Đăng ký tài khoản thành công!";
            } else {
                $errors[] = "Có lỗi xảy ra từ máy chủ. Vui lòng thử lại.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#2563eb' } } } }
    </script>
</head>
<body class="bg-gray-50 text-gray-800 flex items-center justify-center min-h-screen">

    <div class="bg-white p-8 rounded-2xl shadow-lg w-full max-w-md">
        <div class="mb-4">
            <a href="index.php" class="text-sm text-gray-500 hover:text-primary transition flex items-center gap-2 w-max font-medium">
                <i class="fa-solid fa-arrow-left"></i> Về trang chủ
            </a>
        </div>

        <div class="text-center mb-8">
            <a href="index.php" class="text-3xl font-black text-primary tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
            </a>
            <p class="text-gray-500 mt-2">Tạo tài khoản mới</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-50 text-red-600 p-4 rounded-xl mb-6 text-sm">
                <?php foreach ($errors as $error) echo "<p>• $error</p>"; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-50 text-green-600 p-4 rounded-xl mb-6 text-sm font-semibold">
                <?= $success ?>
                <p class="mt-2 text-gray-600 font-normal">Đang chuyển hướng đến trang đăng nhập...</p>
                <script>setTimeout(() => { window.location.href = 'login.php'; }, 2500);</script>
            </div>
        <?php else: ?>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Họ và tên</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Mật khẩu</label>
                    <input type="password" name="password" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
                
                <button type="submit" class="w-full bg-primary hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl transition shadow-md mt-4">
                    Đăng ký tài khoản
                </button>
            </form>
        <?php endif; ?>

        <p class="text-center text-sm text-gray-600 mt-6">
            Đã có tài khoản? <a href="login.php" class="text-primary font-bold hover:underline">Đăng nhập ngay</a>
        </p>
    </div>

</body>
</html>