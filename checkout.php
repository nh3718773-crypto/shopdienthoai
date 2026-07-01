<?php
session_start();
require_once 'database.php';

// Giả lập user_id = 1 để đồng bộ với trang cart.php hiện tại của bạn
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1;

// 1. Lấy danh sách sản phẩm trong giỏ hàng để hiển thị lại ở phần tóm tắt đơn hàng
$sqlCart = "
    SELECT 
        ci.id as cart_item_id, ci.quantity, v.id as variant_id, 
        v.ram, v.rom, v.color, v.extra_price,
        p.name as product_name, p.price as base_price
    FROM carts c
    JOIN cart_items ci ON c.id = ci.cart_id
    JOIN product_variants v ON ci.variant_id = v.id
    JOIN products p ON v.product_id = p.id
    WHERE c.user_id = ?
";
$stmt = $pdo->prepare($sqlCart);
$stmt->execute([$user_id]);
$cartItems = $stmt->fetchAll();

// Nếu giỏ hàng trống, không cho thanh toán, đá về trang chủ
if (empty($cartItems)) {
    header("Location: index.php");
    exit();
}

// Tính tổng tiền tạm tính của giỏ hàng
$subtotal = 0;
foreach ($cartItems as $item) {
    $item_price = $item['base_price'] + $item['extra_price'];
    $subtotal += $item_price * $item['quantity'];
}
$shipping_fee = 30000; // Phí ship cố định (30k) hoặc tùy bạn cấu hình
$total = $subtotal + $shipping_fee;

// 2. Xử lý khi người dùng nhấn nút "Xác nhận đặt hàng" (Gửi dữ liệu POST)
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';

    // Validate cơ bản
    if (empty($full_name)) $errors[] = "Vui lòng nhập họ và tên người nhận.";
    if (empty($phone)) $errors[] = "Vui lòng nhập số điện thoại.";
    if (empty($address)) $errors[] = "Vui lòng nhập địa chỉ giao hàng.";

    if (empty($errors)) {
        try {
            // Bắt đầu một Transaction để đảm bảo an toàn dữ liệu (lỗi ở đâu sẽ rollback lại)
            $pdo->beginTransaction();

            // Tạo mã đơn hàng ngẫu nhiên (Ví dụ: DH-65A1B2)
            $order_code = 'DH-' . strtoupper(substr(md5(uniqid()), 0, 8));

            // Chèn dữ liệu vào bảng `orders`
            $sqlOrder = "INSERT INTO orders (order_code, user_id, full_name, phone, address, note, subtotal, shipping_fee, total, payment_method, status) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
            $stmtOrder = $pdo->prepare($sqlOrder);
            $stmtOrder->execute([$order_code, $user_id, $full_name, $phone, $address, $note, $subtotal, $shipping_fee, $total, $payment_method]);
            
            // Lấy ra ID của đơn hàng vừa tạo
            $order_id = $pdo->lastInsertId();

            // Chèn từng sản phẩm từ giỏ hàng vào bảng `order_items`
            $sqlOrderItem = "INSERT INTO order_items (order_id, variant_id, product_name, variant_info, price, quantity, subtotal) 
                             VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtOrderItem = $pdo->prepare($sqlOrderItem);

            foreach ($cartItems as $item) {
                $item_price = $item['base_price'] + $item['extra_price'];
                $item_subtotal = $item_price * $item['quantity'];
                
                // Chuỗi thông tin phiên bản (Ví dụ: "8GB/256GB - Màu Đen")
                $variant_info = ($item['ram'] ?? '') . '/' . ($item['rom'] ?? '') . ' | Màu: ' . ($item['color'] ?? 'Tiêu chuẩn');

                $stmtOrderItem->execute([
                    $order_id,
                    $item['variant_id'],
                    $item['product_name'],
                    $variant_info,
                    $item_price,
                    $item['quantity'],
                    $item_subtotal
                ]);
            }

            // Xóa sạch các sản phẩm trong giỏ hàng sau khi đã lên đơn thành công
            $sqlClearCart = "DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE c.user_id = ?";
            $pdo->prepare($sqlClearCart)->execute([$user_id]);

            // Commit toàn bộ giao dịch vào database
            $pdo->commit();

            // Hiển thị thông báo thành công bằng SweetAlert2 rồi chuyển hướng
            $order_success = true;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Có lỗi xảy ra trong quá trình đặt hàng: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán đơn hàng - PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#2563eb' } } } }
    </script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
                <span class="text-gray-400 font-normal text-lg ml-2 border-l border-gray-300 pl-2">Thanh toán</span>
            </a>
            <a href="cart.php" class="text-primary hover:underline font-medium"><i class="fa-solid fa-arrow-left mr-1"></i> Quay lại giỏ hàng</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <form method="POST" class="flex flex-col lg:flex-row gap-8">
            
            <div class="w-full lg:w-2/3 space-y-6">
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-xl font-bold mb-4 flex items-center gap-2 text-gray-800">
                        <i class="fa-solid fa-location-dot text-primary"></i> Thông tin nhận hàng
                    </h2>

                    <?php if (!empty($errors)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded-r-lg text-sm">
                            <?php foreach ($errors as $error) echo "<p>• $error</p>"; ?>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Họ và tên người nhận <span class="text-red-500">*</span></label>
                            <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" placeholder="Ví dụ: Nguyễn Văn A" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Số điện thoại di động <span class="text-red-500">*</span></label>
                                <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="Ví dụ: 0987654321" class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Địa chỉ email (Không bắt buộc)</label>
                                <input type="email" placeholder="để nhận hóa đơn đơn hàng..." class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Địa chỉ nhận hàng đầy đủ <span class="text-red-500">*</span></label>
                            <input type="text" name="address" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh..." class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Ghi chú đơn hàng</label>
                            <textarea name="note" rows="3" placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..." class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none transition"><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h2 class="text-xl font-bold mb-4 flex items-center gap-2 text-gray-800">
                        <i class="fa-solid fa-credit-card text-primary"></i> Phương thức thanh toán
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="border-2 border-primary bg-blue-50/40 rounded-xl p-4 flex items-center gap-3 cursor-pointer hover:border-primary transition">
                            <input type="radio" name="payment_method" value="cod" checked class="w-4 h-4 text-primary focus:ring-primary">
                            <div>
                                <p class="font-bold text-sm text-gray-900">Thanh toán khi nhận hàng (COD)</p>
                                <p class="text-xs text-gray-500">Trả tiền mặt khi shipper giao tới nơi</p>
                            </div>
                        </label>

                        <label class="border border-gray-200 rounded-xl p-4 flex items-center gap-3 cursor-pointer hover:border-primary transition">
                            <input type="radio" name="payment_method" value="bank_transfer" class="w-4 h-4 text-primary focus:ring-primary">
                            <div>
                                <p class="font-bold text-sm text-gray-900">Chuyển khoản ngân hàng</p>
                                <p class="text-xs text-gray-500">Quét mã QR VietQR nhận hàng nhanh</p>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <div class="w-full lg:w-1/3">
                <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-24">
                    <h3 class="text-lg font-bold mb-4 pb-2 border-b border-gray-100">Đơn hàng của bạn</h3>
                    
                    <div class="max-h-60 overflow-y-auto divide-y divide-gray-100 mb-4 pr-1">
                        <?php foreach ($cartItems as $item): 
                            $price = $item['base_price'] + $item['extra_price'];
                        ?>
                        <div class="py-3 flex justify-between items-start text-sm">
                            <div class="max-w-[70%]">
                                <p class="font-bold text-gray-800 line-clamp-1"><?= htmlspecialchars($item['product_name']) ?></p>
                                <p class="text-xs text-gray-400 mt-0.5">SL: <?= $item['quantity'] ?> | <?= htmlspecialchars($item['ram'] ?? '') ?>/<?= htmlspecialchars($item['rom'] ?? '') ?></p>
                            </div>
                            <span class="font-semibold text-gray-700"><?= number_format($price * $item['quantity'], 0, ',', '.') ?> đ</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="space-y-3 pt-4 border-t border-gray-100 text-sm text-gray-600">
                        <div class="flex justify-between">
                            <span>Tạm tính tổng sản phẩm</span>
                            <span class="font-semibold text-gray-800"><?= number_format($subtotal, 0, ',', '.') ?> đ</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Phí vận chuyển toàn quốc</span>
                            <span class="font-semibold text-gray-800"><?= number_format($shipping_fee, 0, ',', '.') ?> đ</span>
                        </div>
                        <div class="flex justify-between items-end pt-4 border-t border-gray-100 text-base">
                            <span class="font-bold text-gray-800">Tổng cộng thanh toán</span>
                            <span class="text-xl font-bold text-red-600"><?= number_format($total, 0, ',', '.') ?> đ</span>
                        </div>
                    </div>
                    
                    <button type="submit" class="block w-full bg-orange-500 hover:bg-orange-600 text-white text-center font-bold py-3.5 rounded-xl transition shadow-md mt-6 cursor-pointer text-lg">
                        Xác nhận Đặt hàng
                    </button>
                </div>
            </div>
        </form>
    </main>

    <?php if (isset($order_success) && $order_success): ?>
    <script>
        Swal.fire({
            title: 'Đặt hàng thành công!',
            text: 'Cảm ơn bạn đã mua sắm tại PhoneVIP. Mã đơn hàng của bạn đã được hệ thống ghi nhận.',
            icon: 'success',
            confirmButtonText: 'Quay về trang chủ',
            confirmButtonColor: '#2563eb',
            allowOutsideClick: false
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'index.php';
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>