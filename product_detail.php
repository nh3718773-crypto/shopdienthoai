<?php
session_start();
require_once 'database.php';

$is_logged_in = isset($_SESSION['user_id']);

// Lấy ID sản phẩm từ URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($product_id <= 0) {
    header("Location: index.php");
    exit();
}

// 1. Truy vấn thông tin sản phẩm chính và tên danh mục, thương hiệu
$sqlProduct = "
    SELECT p.*, c.name as category_name, b.name as brand_name 
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN brands b ON p.brand_id = b.id
    WHERE p.id = ? AND p.status = 'active'
";
$stmt = $pdo->prepare($sqlProduct);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    die("Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.");
}

// 2. Truy vấn tất cả các biến thể của sản phẩm này (RAM, ROM, Màu, Giá cộng thêm)
$sqlVariants = "SELECT * FROM product_variants WHERE product_id = ? AND status = 'active'";
$stmtVariants = $pdo->prepare($sqlVariants);
$stmtVariants->execute([$product_id]);
$variants = $stmtVariants->fetchAll();

// 3. Truy vấn thông số kỹ thuật chi tiết
$sqlSpecs = "SELECT spec_name, spec_value FROM product_specs WHERE product_id = ?";
$stmtSpecs = $pdo->prepare($sqlSpecs);
$stmtSpecs->execute([$product_id]);
$specs = $stmtSpecs->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: { colors: { primary: '#2563eb', secondary: '#f3f4f6' } }
            }
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
            </a>
            <div class="hidden md:flex flex-1 max-w-2xl mx-8 relative">
                <input type="text" placeholder="Bạn cần tìm điện thoại gì?..." class="w-full bg-gray-100 border-none rounded-full py-2.5 pl-5 pr-12 focus:ring-2 focus:ring-primary outline-none">
                <button class="absolute right-4 top-2.5 text-gray-500 hover:text-primary">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
            <div class="flex items-center space-x-6">
                <a href="cart.php" class="relative text-gray-600 hover:text-primary">
                    <i class="fa-solid fa-cart-shopping text-xl"></i>
                    <span class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center">3</span>
                </a>
                <?php if($is_logged_in): ?>
                    <a href="profile.php" class="text-sm font-semibold flex items-center gap-2">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name']) ?>" class="w-8 h-8 rounded-full">
                        <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="text-sm font-semibold text-gray-600 hover:text-primary">Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex items-center space-x-2 text-sm text-gray-500 mb-6">
            <a href="index.php" class="hover:text-primary">Trang chủ</a>
            <i class="fa-solid fa-angle-right text-xs"></i>
            <span class="hover:text-primary cursor-pointer"><?= htmlspecialchars($product['category_name']) ?></span>
            <i class="fa-solid fa-angle-right text-xs"></i>
            <span class="text-gray-800 font-medium"><?= htmlspecialchars($product['brand_name']) ?></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 bg-white p-6 rounded-2xl shadow-sm">
            <div class="flex flex-col items-center">
                <div class="w-full max-w-[450px] aspect-square bg-white border border-gray-100 rounded-2xl p-4 flex items-center justify-center overflow-hidden">
                    <img id="main-product-image" src="<?= htmlspecialchars($product['thumbnail']) ?>" 
                         alt="<?= htmlspecialchars($product['name']) ?>" class="w-full h-full object-contain transition-transform duration-300">
                </div>
            </div>

            <div class="flex flex-col">
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2"><?= htmlspecialchars($product['name']) ?></h1>
                
                <div class="flex items-center space-x-4 mb-4 text-sm">
                    <span class="text-yellow-500 font-semibold">★ <?= number_format($product['rating_avg'], 1) ?></span>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-600">Đã bán: <strong class="text-gray-900"><?= $product['sold_count'] ?></strong></span>
                    <span class="text-gray-400">|</span>
                    <span class="text-gray-600">Mã SKU: <strong class="text-gray-900"><?= htmlspecialchars($product['sku']) ?></strong></span>
                </div>

                <div class="bg-gray-50 p-4 rounded-xl mb-6">
                    <div class="flex items-baseline space-x-3">
                        <span id="dynamic-price" class="text-3xl font-bold text-red-600">
                            <?= number_format($product['price'], 0, ',', '.') ?> đ
                        </span>
                        <?php if($product['sale_price'] > 0): ?>
                        <span class="text-gray-400 line-through text-sm">
                            <?= number_format($product['sale_price'], 0, ',', '.') ?> đ
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if(!empty($variants)): ?>
                <div class="mb-6">
                    <h3 class="text-sm font-semibold text-gray-700 mb-3">Chọn phiên bản cấu hình & màu sắc:</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach($variants as $index => $variant): ?>
                        <button type="button" 
                                onclick="selectVariant(<?= $variant['id'] ?>, <?= $variant['extra_price'] ?>, '<?= htmlspecialchars($variant['image'] ?: $product['thumbnail']) ?>')"
                                class="variant-btn border-2 <?= $index === 0 ? 'border-primary bg-blue-50/50' : 'border-gray-200' ?> rounded-xl p-3 text-left hover:border-primary transition-all flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-sm text-gray-900">
                                    <?= htmlspecialchars($variant['ram'] . ' / ' . $variant['rom']) ?>
                                </p>
                                <p class="text-xs text-gray-500">Màu: <?= htmlspecialchars($variant['color']) ?></p>
                            </div>
                            <span class="text-xs font-bold text-primary">
                                <?= $variant['extra_price'] > 0 ? '+ ' . number_format($variant['extra_price'], 0, ',', '.') . ' đ' : 'Giá gốc' ?>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="mt-auto pt-6 border-t border-gray-100 flex items-center space-x-4">
                    <div class="flex items-center border border-gray-300 rounded-lg overflow-hidden">
                        <button onclick="updateQty(-1)" class="px-3 py-2 bg-gray-50 hover:bg-gray-100 font-bold text-lg">-</button>
                        <input type="text" id="cart-quantity" value="1" readonly class="w-12 text-center border-none font-semibold focus:ring-0">
                        <button onclick="updateQty(1)" class="px-3 py-2 bg-gray-50 hover:bg-gray-100 font-bold text-lg">+</button>
                    </div>
                    <button onclick="submitToCart()" class="flex-1 bg-primary hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-xl transition-all shadow-md active:scale-[0.98]">
                        Thêm vào giỏ hàng
                    </button>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mt-8">
            <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-sm">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100">Đặc điểm nổi bật</h2>
                <div class="prose max-w-none text-gray-600 leading-relaxed">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm h-max">
                <h2 class="text-xl font-bold text-gray-900 mb-4 pb-2 border-b border-gray-100">Thông số kỹ thuật</h2>
                <table class="w-full text-sm text-left">
                    <tbody>
                        <?php if(!empty($specs)): ?>
                            <?php foreach($specs as $spec): ?>
                            <tr class="border-b border-gray-50">
                                <td class="py-3 font-medium text-gray-500 w-1/3"><?= htmlspecialchars($spec['spec_name']) ?></td>
                                <td class="py-3 text-gray-900 font-medium"><?= htmlspecialchars($spec['spec_value']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" class="text-gray-400 py-4 text-center">Đang cập nhật thông số...</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        // Lưu giá trị gốc của sản phẩm từ PHP
        const basePrice = <?= floatval($product['price']) ?>;
        
        // Theo dõi biến thể hiện tại đang được chọn (Mặc định lấy từ nút đầu tiên nếu có)
        let selectedVariantId = <?= !empty($variants) ? $variants[0]['id'] : 'null' ?>;

        function selectVariant(variantId, extraPrice, imageUrl) {
            selectedVariantId = variantId;

            // 1. Tính toán lại tổng tiền bán ra mới
            const newPrice = basePrice + parseFloat(extraPrice);
            document.getElementById('dynamic-price').innerText = newPrice.toLocaleString('vi-VN') + ' đ';

            // 2. Thay đổi hình ảnh lớn tương ứng với biến thể màu sắc
            document.getElementById('main-product-image').src = imageUrl;

            // 3. Đổi style trạng thái active cho nút được nhấn
            const buttons = document.querySelectorAll('.variant-btn');
            buttons.forEach(btn => {
                btn.classList.remove('border-primary', 'bg-blue-50/50');
                btn.classList.add('border-gray-200');
            });
            event.currentTarget.classList.remove('border-gray-200');
            event.currentTarget.classList.add('border-primary', 'bg-blue-50/50');
        }

        function updateQty(amount) {
            const qtyInput = document.getElementById('cart-quantity');
            let currentQty = parseInt(qtyInput.value);
            currentQty += amount;
            if (currentQty < 1) currentQty = 1;
            qtyInput.value = currentQty;
        }

        function submitToCart() {
    const quantity = document.getElementById('cart-quantity').value;

    if (selectedVariantId === null) {
        Swal.fire('Thông báo', 'Vui lòng chọn phiên bản cấu hình trước khi mua.', 'warning');
        return;
    }

    fetch('api/cart/add.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: <?= isset($product_id) ? $product_id : 0 ?>,
            variant_id: selectedVariantId, // Lấy ID phiên bản đang được chọn
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Thành công!',
                text: 'Đã thêm ' + quantity + ' sản phẩm vào giỏ hàng.',
                icon: 'success',
                toast: true,
                position: 'bottom-end',
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true
            });
        } else {
            Swal.fire('Chú ý!', data.message, 'warning');
        }
    })
    .catch(error => console.error('Lỗi:', error));
}
    </script>
</body>
</html>