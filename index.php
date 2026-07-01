<?php
session_start();
require_once 'database.php';

$user_id = $_SESSION['user_id'] ?? null;
$is_logged_in = $user_id !== null;

// Lấy role_id, nếu chưa đăng nhập thì mặc định coi là Khách hàng (role_id = 3)
$role_id = $_SESSION['role_id'] ?? 3; 

// 1. Đếm số lượng sản phẩm trong giỏ hàng (CHỈ DÀNH CHO KHÁCH HÀNG)
$cart_count = 0;
if ($is_logged_in && $role_id == 3) {
    $stmtCart = $pdo->prepare("
        SELECT SUM(ci.quantity) as total_items 
        FROM carts c 
        JOIN cart_items ci ON c.id = ci.cart_id 
        WHERE c.user_id = ?
    ");
    $stmtCart->execute([$user_id]);
    $res = $stmtCart->fetch();
    $cart_count = (int)$res['total_items'];
}

// 2. Lấy danh mục & Thương hiệu
$stmtCategories = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY name ASC");
$categories = $stmtCategories->fetchAll();

$stmtBrands = $pdo->query("SELECT id, name, slug FROM brands WHERE status = 'active' ORDER BY name ASC");
$brands = $stmtBrands->fetchAll();

// 3. Lấy Sản phẩm Nổi bật và Sản phẩm Mới
$sqlFeatured = "SELECT p.*, MIN(p.price + COALESCE(v.extra_price, 0)) as min_price FROM products p LEFT JOIN product_variants v ON p.id = v.product_id WHERE p.status = 'active' AND p.is_featured = 1 GROUP BY p.id ORDER BY p.created_at DESC LIMIT 10";
$featuredProducts = $pdo->query($sqlFeatured)->fetchAll();

$sqlNew = "SELECT p.*, MIN(p.price + COALESCE(v.extra_price, 0)) as min_price FROM products p LEFT JOIN product_variants v ON p.id = v.product_id WHERE p.status = 'active' GROUP BY p.id ORDER BY p.created_at DESC LIMIT 10";
$newProducts = $pdo->query($sqlNew)->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cửa hàng bán điện thoại - PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#2563eb', secondary: '#f3f4f6' } } } }</script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <a href="index.php" class="text-2xl font-black text-primary tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
            </a>

            <div class="hidden md:flex flex-1 max-w-2xl mx-8 relative">
                <input type="text" placeholder="Bạn cần tìm điện thoại gì? (VD: iPhone 15 Pro Max)..." 
                       class="w-full bg-gray-100 border-none rounded-full py-2.5 pl-5 pr-12 focus:ring-2 focus:ring-primary outline-none transition-all">
                <button class="absolute right-4 top-2.5 text-gray-500 hover:text-primary">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>

            <div class="flex items-center space-x-6">
                <?php if($role_id == 3): ?>
                <a href="<?= $is_logged_in ? 'cart.php' : 'login.php' ?>" class="relative text-gray-600 hover:text-primary transition">
                    <i class="fa-solid fa-cart-shopping text-xl"></i>
                    <?php if ($cart_count > 0): ?>
                        <span class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold h-4 w-4 rounded-full flex items-center justify-center">
                            <?= $cart_count ?>
                        </span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                
                <?php if($is_logged_in): ?>
                    <?php if(in_array($role_id, [1, 2])): ?>
                        <a href="admin/index.php" class="text-sm font-bold flex items-center gap-2 bg-gray-800 text-white px-3 py-1.5 rounded-lg hover:bg-gray-700 transition shadow-sm">
                            <i class="fa-solid fa-shield-halved"></i> 
                            <span class="hidden md:inline">Quản trị</span>
                        </a>
                    <?php endif; ?>
                    <a href="profile.php" class="text-sm font-semibold flex items-center gap-2 hover:text-primary border-l border-gray-200 pl-4 ml-2">
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name']) ?>&background=random" class="w-8 h-8 rounded-full">
                        <span class="hidden md:block">Hi, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
                    </a>
                    <a href="logout.php" class="text-sm font-semibold text-red-500 hover:text-red-700 ml-2 border-l border-gray-200 pl-4 transition-colors" title="Đăng xuất">
                        <i class="fa-solid fa-right-from-bracket"></i> <span class="hidden md:inline">Đăng xuất</span>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="text-sm font-semibold text-gray-600 hover:text-primary border-l border-gray-200 pl-4 ml-2">Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="max-w-7xl mx-auto px-4 py-6">
        <div class="rounded-2xl overflow-hidden relative shadow-lg bg-gray-900 aspect-[21/9] md:aspect-[3/1]">
            <img src="https://images.unsplash.com/photo-1616348436168-de43ad0db179?q=80&w=2000&auto=format&fit=crop" 
                 alt="Banner" class="w-full h-full object-cover opacity-80">
            <div class="absolute inset-0 flex flex-col justify-center px-10 md:px-20 text-white">
                <h2 class="text-3xl md:text-5xl font-bold mb-4 drop-shadow-md">Khám phá Thế giới Công nghệ</h2>
                <p class="text-lg mb-6 max-w-md drop-shadow-md">Điện thoại chính hãng. Mua ngay nhận ưu đãi giảm giá sâu và quà tặng hấp dẫn.</p>
                <a href="#new-products" class="bg-primary hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-full w-max transition-transform hover:scale-105">Xem ngay</a>
            </div>
        </div>
    </section>

    <?php if(!empty($featuredProducts)): ?>
    <section class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex justify-between items-end mb-6">
            <h2 class="text-2xl font-bold text-gray-800 border-l-4 border-red-500 pl-3">Sản Phẩm Nổi Bật</h2>
            <a href="products.php?featured=1" class="text-sm text-primary hover:underline">Xem tất cả <i class="fa-solid fa-angle-right"></i></a>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <?php foreach($featuredProducts as $product): ?>
            <div class="group bg-white rounded-xl shadow-sm hover:shadow-xl transition-all duration-300 border border-gray-100 relative p-4 flex flex-col">
                <span class="absolute top-2 left-2 bg-orange-100 text-orange-600 text-xs font-bold px-2 py-1 rounded z-10">HOT</span>
                
                <a href="product_detail.php?id=<?= $product['id'] ?>" class="block relative aspect-square mb-4">
                    <img src="<?= htmlspecialchars($product['thumbnail'] ?: 'https://images.unsplash.com/photo-1592899677974-c466c4f1ac78?q=80&w=400&auto=format&fit=crop') ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300">
                </a>
                
                <a href="product_detail.php?id=<?= $product['id'] ?>" class="font-medium text-gray-800 text-sm line-clamp-2 hover:text-primary mb-2">
                    <?= htmlspecialchars($product['name']) ?>
                </a>
                
                <div class="mt-auto">
                    <div class="text-red-600 font-bold text-lg"><?= number_format($product['min_price'] ?: $product['price'], 0, ',', '.') ?> đ</div>
                    <?php if($product['sale_price'] > 0): ?>
                        <div class="text-gray-400 text-xs line-through mb-3"><?= number_format($product['price'], 0, ',', '.') ?> đ</div>
                    <?php else: ?>
                        <div class="mb-3 h-4"></div>
                    <?php endif; ?>
                    
                    <?php if($role_id == 3): ?>
                        <button onclick="addToCart(<?= $product['id'] ?>)" class="w-full bg-blue-50 text-primary hover:bg-primary hover:text-white rounded-lg py-2 text-sm font-semibold transition-colors">
                            Thêm vào giỏ
                        </button>
                    <?php else: ?>
                        <a href="admin/product_edit.php?id=<?= $product['id'] ?>" class="block text-center w-full bg-gray-200 text-gray-700 hover:bg-gray-300 rounded-lg py-2 text-sm font-semibold transition-colors">
                            <i class="fa-solid fa-pen-to-square"></i> Sửa SP
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section id="new-products" class="max-w-7xl mx-auto px-4 py-8 bg-white rounded-3xl shadow-sm my-8 border border-gray-100">
        <div class="flex justify-between items-end mb-6">
            <h2 class="text-2xl font-bold text-gray-800 border-l-4 border-blue-500 pl-3">Mới Lên Kệ</h2>
            <a href="products.php" class="text-sm text-primary hover:underline">Xem thêm <i class="fa-solid fa-angle-right"></i></a>
        </div>
        
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
            <?php foreach($newProducts as $product): ?>
            <div class="group bg-white rounded-xl shadow-sm hover:shadow-lg transition-all duration-300 border border-gray-50 relative p-4 flex flex-col">
                <?php if($product['is_new']): ?>
                    <span class="absolute top-2 left-2 bg-blue-100 text-blue-600 text-xs font-bold px-2 py-1 rounded z-10">MỚI</span>
                <?php endif; ?>
                
                <a href="product_detail.php?id=<?= $product['id'] ?>" class="block relative aspect-square mb-4">
                    <img src="<?= htmlspecialchars($product['thumbnail'] ?: 'https://images.unsplash.com/photo-1592899677974-c466c4f1ac78?q=80&w=400&auto=format&fit=crop') ?>" class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-300">
                </a>
                
                <a href="product_detail.php?id=<?= $product['id'] ?>" class="font-medium text-gray-800 text-sm line-clamp-2 hover:text-primary mb-2">
                    <?= htmlspecialchars($product['name']) ?>
                </a>
                
                <div class="mt-auto pt-4 border-t border-gray-50">
                    <div class="text-red-600 font-bold text-lg"><?= number_format($product['min_price'] ?: $product['price'], 0, ',', '.') ?> đ</div>
                    
                    <?php if($role_id == 3): ?>
                        <button onclick="addToCart(<?= $product['id'] ?>)" class="w-full mt-3 bg-gray-100 text-gray-700 hover:bg-primary hover:text-white rounded-lg py-2 text-sm font-semibold transition-colors">
                            Mua ngay
                        </button>
                    <?php else: ?>
                        <a href="admin/product_edit.php?id=<?= $product['id'] ?>" class="block text-center w-full mt-3 bg-gray-200 text-gray-700 hover:bg-gray-300 rounded-lg py-2 text-sm font-semibold transition-colors">
                            <i class="fa-solid fa-pen-to-square"></i> Sửa SP
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if($role_id == 3): ?>
    <script>
    function addToCart(productId) {
        
        // KIỂM TRA ĐĂNG NHẬP TẠI ĐÂY
        <?php if(!$is_logged_in): ?>
        Swal.fire({
            title: 'Yêu cầu đăng nhập',
            text: 'Bạn cần đăng nhập để thêm sản phẩm vào giỏ hàng!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Đăng nhập ngay',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'login.php';
            }
        });
        return; // Dừng việc gọi API nếu chưa đăng nhập
        <?php endif; ?>

        // GỌI API NẾU ĐÃ ĐĂNG NHẬP
        fetch('api/cart/add.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                product_id: productId,
                variant_id: 0, 
                quantity: 1
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    title: 'Thành công!',
                    text: data.message,
                    icon: 'success',
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    timer: 1500,
                    timerProgressBar: true,
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire('Chú ý!', data.message, 'warning');
            }
        })
        .catch(error => {
            console.error('Lỗi:', error);
            Swal.fire('Lỗi kết nối!', 'Vui lòng thử lại sau.', 'error');
        });
    }
    </script>
    <?php endif; ?>

</body>
</html>