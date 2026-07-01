<?php
session_start();
require_once 'database.php';

// Tạm thời vô hiệu hóa việc chuyển hướng để test chức năng giỏ hàng
// $is_logged_in = isset($_SESSION['user_id']);
// if (!$is_logged_in) {
//     header("Location: login.php");
//     exit();
// }

// Gán cứng user_id = 1 để test. Sau này làm xong Login thì lấy $_SESSION['user_id']
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 1; 
$is_logged_in = true; // Giả lập đã đăng nhập

// Lấy các sản phẩm trong giỏ hàng
$sqlCart = "
    SELECT 
        ci.id as cart_item_id, 
        ci.quantity, 
        v.id as variant_id, 
        v.ram, v.rom, v.color, v.extra_price, v.image as variant_image,
        p.id as product_id, p.name as product_name, p.thumbnail as product_image, p.price as base_price
    FROM carts c
    JOIN cart_items ci ON c.id = ci.cart_id
    JOIN product_variants v ON ci.variant_id = v.id
    JOIN products p ON v.product_id = p.id
    WHERE c.user_id = ?
";
$stmt = $pdo->prepare($sqlCart);
$stmt->execute([$user_id]);
$cartItems = $stmt->fetchAll();

$total_price = 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng của bạn - PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#2563eb' } } } }
    </script>
</head>
<body class="bg-gray-50 text-gray-800">

    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
                <span class="text-gray-400 font-normal text-lg ml-2 border-l border-gray-300 pl-2">Giỏ hàng</span>
            </a>
            <a href="index.php" class="text-primary hover:underline font-medium"><i class="fa-solid fa-arrow-left mr-1"></i> Tiếp tục mua sắm</a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Giỏ hàng của bạn</h1>

        <?php if (empty($cartItems)): ?>
            <div class="bg-white rounded-2xl shadow-sm p-10 text-center">
                <img src="https://cdn-icons-png.flaticon.com/512/11329/11329060.png" class="w-32 mx-auto mb-4 opacity-50" alt="Giỏ hàng trống">
                <p class="text-gray-500 mb-6">Không có sản phẩm nào trong giỏ hàng.</p>
                <a href="index.php" class="bg-primary text-white px-6 py-3 rounded-lg font-bold hover:bg-blue-700 transition">Về trang chủ</a>
            </div>
        <?php else: ?>
            <div class="flex flex-col lg:flex-row gap-8">
                <div class="w-full lg:w-2/3">
                    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                        <?php foreach ($cartItems as $item): 
                            // Tính giá
                            $item_price = $item['base_price'] + $item['extra_price'];
                            $item_subtotal = $item_price * $item['quantity'];
                            $total_price += $item_subtotal;
                            
                            // Xử lý các giá trị rỗng (NULL) để không bị lỗi PHP
                            $img_src = $item['variant_image'] ?: ($item['product_image'] ?: 'https://images.unsplash.com/photo-1592899677974-c466c4f1ac78?q=80&w=150&auto=format&fit=crop');
                            $ram = $item['ram'] ?? '';
                            $rom = $item['rom'] ?? '';
                            $color = $item['color'] ?? 'Tiêu chuẩn';
                            $version_text = trim($ram . ($ram && $rom ? '/' : '') . $rom);
                            if ($version_text === '') $version_text = 'Mặc định';
                        ?>
                        <div class="flex items-center p-6 border-b border-gray-100 last:border-0 hover:bg-gray-50 transition" id="cart-item-<?= $item['cart_item_id'] ?>">
                            <img src="<?= htmlspecialchars($img_src) ?>" alt="Product" class="w-20 h-20 object-contain mr-6 rounded-md bg-white border border-gray-100 p-1">
                            
                            <div class="flex-1">
                                <a href="product_detail.php?id=<?= $item['product_id'] ?>" class="font-bold text-gray-800 hover:text-primary text-lg"><?= htmlspecialchars($item['product_name']) ?></a>
                                <p class="text-sm text-gray-500 mt-1">Phiên bản: <?= htmlspecialchars($version_text) ?> | Màu: <?= htmlspecialchars($color) ?></p>
                                <p class="text-primary font-bold mt-2"><?= number_format($item_price, 0, ',', '.') ?> đ</p>
                            </div>

                            <div class="flex items-center space-x-6">
                                <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                                    <button onclick="updateCart(<?= $item['cart_item_id'] ?>, 'decrease')" class="px-3 py-1 bg-gray-50 hover:bg-gray-200 font-bold cursor-pointer transition">-</button>
                                    <input type="text" value="<?= $item['quantity'] ?>" class="w-10 text-center border-none focus:ring-0 text-sm font-semibold pointer-events-none bg-white">
                                    <button onclick="updateCart(<?= $item['cart_item_id'] ?>, 'increase')" class="px-3 py-1 bg-gray-50 hover:bg-gray-200 font-bold cursor-pointer transition">+</button>
                                </div>
                                
                                <button onclick="updateCart(<?= $item['cart_item_id'] ?>, 'remove')" class="text-gray-400 hover:text-red-500 transition" title="Xóa khỏi giỏ">
                                    <i class="fa-solid fa-trash-can text-lg"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="w-full lg:w-1/3">
                    <div class="bg-white rounded-2xl shadow-sm p-6 sticky top-24">
                        <h3 class="text-lg font-bold mb-4 pb-4 border-b border-gray-100">Tổng thanh toán</h3>
                        
                        <div class="space-y-3 mb-6 text-gray-600">
                            <div class="flex justify-between">
                                <span>Tạm tính</span>
                                <span class="font-semibold text-gray-800"><?= number_format($total_price, 0, ',', '.') ?> đ</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span>Phí vận chuyển</span>
                                <span>Tính khi thanh toán</span>
                            </div>
                        </div>
                        
                        <div class="flex justify-between items-end mb-6 pt-4 border-t border-gray-100">
                            <span class="font-bold text-gray-800">Tổng cộng</span>
                            <span class="text-2xl font-bold text-red-600"><?= number_format($total_price, 0, ',', '.') ?> đ</span>
                        </div>

                        <a href="checkout.php" class="block w-full bg-primary hover:bg-blue-700 text-white text-center font-bold py-3 rounded-xl transition shadow-md">
                            Tiến hành Đặt hàng
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
    function updateCart(cartItemId, action) {
        // Hỏi xác nhận nếu là hành động xóa
        if (action === 'remove') {
            Swal.fire({
                title: 'Xóa sản phẩm?',
                text: "Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Xóa',
                cancelButtonText: 'Hủy'
            }).then((result) => {
                if (result.isConfirmed) {
                    processUpdate(cartItemId, action);
                }
            });
        } else {
            // Nếu là tăng/giảm thì gọi API luôn
            processUpdate(cartItemId, action);
        }
    }

    function processUpdate(cartItemId, action) {
        // Hiển thị loading nhẹ
        Swal.fire({
            title: 'Đang cập nhật...',
            toast: true,
            position: 'bottom-end',
            showConfirmButton: false,
            didOpen: () => { Swal.showLoading(); }
        });

        fetch('api/cart/update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cart_item_id: cartItemId,
                action: action
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Tải lại trang để giỏ hàng cập nhật số lượng và tổng tiền
                window.location.reload(); 
            } else {
                Swal.fire('Lỗi!', data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire('Lỗi!', 'Không thể kết nối đến máy chủ.', 'error');
        });
    }
    </script>
</body>
</html>