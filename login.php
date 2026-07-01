<?php
session_start();
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = "Vui lòng nhập đầy đủ email và mật khẩu.";
    } else {
        $stmt = $pdo->prepare("SELECT id, role_id, full_name, password, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'locked') {
                $errors[] = "Tài khoản của bạn đã bị khóa. Vui lòng liên hệ hỗ trợ.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role_id'] = $user['role_id'];
                $_SESSION['full_name'] = $user['full_name'];

                if ($user['role_id'] == 1 || $user['role_id'] == 2) {
                    header("Location: admin/index.php"); 
                } else {
                    header("Location: index.php");
                }
                exit();
            }
        } else {
            $errors[] = "Email hoặc mật khẩu không chính xác.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập - PhoneVIP</title>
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
            <p class="text-gray-500 mt-2">Đăng nhập hệ thống</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg mb-6 text-sm">
                <?php foreach ($errors as $error) echo "<p>• $error</p>"; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-envelope text-gray-400"></i>
                    </div>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full border border-gray-300 rounded-xl pl-11 pr-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
            </div>

            <div>
                <div class="flex justify-between mb-1">
                    <label class="block text-sm font-semibold text-gray-700">Mật khẩu</label>
                    <a href="#" class="text-sm text-primary hover:underline">Quên mật khẩu?</a>
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <i class="fa-solid fa-lock text-gray-400"></i>
                    </div>
                    <input type="password" name="password" class="w-full border border-gray-300 rounded-xl pl-11 pr-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition" required>
                </div>
            </div>
            
            <button type="submit" class="w-full bg-primary hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl transition shadow-md mt-2">
                Đăng nhập
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 mt-6">
            Chưa có tài khoản? <a href="register.php" class="text-primary font-bold hover:underline">Đăng ký ngay</a>
        </p>
    </div>

</body>
</html>