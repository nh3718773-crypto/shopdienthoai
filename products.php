<?php
session_start();

// Kiểm tra phân quyền (Chỉ Admin và Staff mới được vào)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    header("Location: ../index.php");
    exit();
}

require_once '../database.php';

// Lấy danh sách sản phẩm kèm tên danh mục và tên thương hiệu
$sqlProducts = "
    SELECT p.id, p.name, p.thumbnail, p.price, p.status, p.created_at, 
           c.name as category_name, b.name as brand_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN brands b ON p.brand_id = b.id
    ORDER BY p.created_at DESC
";
$stmt = $pdo->query($sqlProducts);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Sản phẩm - Admin PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#2563eb', sidebar: '#1e293b' } } } }
    </script>
</head>
<body class="bg-gray-100 font-sans flex min-h-screen">

    <aside class="w-64 bg-sidebar text-white flex flex-col hidden md:flex shadow-xl">
        <div class="h-16 flex items-center justify-center border-b border-gray-700">
            <a href="../index.php" class="text-2xl font-black text-white tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
            </a>
        </div>
        
        <nav class="flex-1 px-4 py-6 space-y-2">
            <a href="index.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-3 rounded-xl font-medium transition">
                <i class="fa-solid fa-chart-pie w-5"></i> Tổng quan
            </a>
            <a href="products.php" class="flex items-center gap-3 bg-blue-600 text-white px-4 py-3 rounded-xl font-medium transition shadow-md">
                <i class="fa-solid fa-mobile-screen w-5"></i> Sản phẩm
            </a>
            <a href="#" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-3 rounded-xl font-medium transition">
                <i class="fa-solid fa-box-open w-5"></i> Đơn hàng
            </a>
            <a href="#" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-3 rounded-xl font-medium transition">
                <i class="fa-solid fa-users w-5"></i> Khách hàng
            </a>
            
            <?php if($_SESSION['role_id'] == 1): ?>
            <a href="#" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-3 rounded-xl font-medium transition">
                <i class="fa-solid fa-gear w-5"></i> Cài đặt hệ thống
            </a>
            <?php endif; ?>
        </nav>
        
        <div class="p-4 border-t border-gray-700">
            <a href="../logout.php" class="flex items-center gap-3 hover:bg-red-500 hover:text-white text-gray-300 px-4 py-3 rounded-xl font-medium transition">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="h-16 bg-white shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
            <h1 class="text-xl font-bold text-gray-800">Quản lý Sản phẩm</h1>
            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($_SESSION['full_name']) ?></p>
                    <p class="text-xs text-gray-500"><?= $_SESSION['role_id'] == 1 ? 'Quản trị viên (Admin)' : 'Nhân viên (Staff)' ?></p>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name']) ?>&background=2563eb&color=fff" class="w-10 h-10 rounded-full shadow-sm">
            </div>
        </header>

        <div class="p-8">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                
                <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <div class="relative w-full sm:w-96">
                        <input type="text" placeholder="Tìm kiếm sản phẩm..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none">
                        <i class="fa-solid fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                    <a href="product_add.php" class="bg-primary hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-lg transition shadow-sm flex items-center gap-2 whitespace-nowrap">
                        <i class="fa-solid fa-plus"></i> Thêm sản phẩm
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-100 text-sm text-gray-600">
                                <th class="py-4 px-6 font-semibold w-16">ID</th>
                                <th class="py-4 px-6 font-semibold">Sản phẩm</th>
                                <th class="py-4 px-6 font-semibold">Danh mục / Hãng</th>
                                <th class="py-4 px-6 font-semibold">Giá bán</th>
                                <th class="py-4 px-6 font-semibold text-center">Trạng thái</th>
                                <th class="py-4 px-6 font-semibold text-center w-32">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php if(empty($products)): ?>
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-500">Chưa có sản phẩm nào. Hãy thêm sản phẩm mới!</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($products as $p): ?>
                                <tr class="border-b border-gray-50 hover:bg-gray-50/80 transition">
                                    <td class="py-4 px-6 text-gray-500">#<?= $p['id'] ?></td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-4">
                                            <img src="<?= htmlspecialchars($p['thumbnail'] ?: 'https://via.placeholder.com/50') ?>" class="w-12 h-12 rounded object-contain border border-gray-100 bg-white">
                                            <div>
                                                <p class="font-bold text-gray-800 line-clamp-1"><?= htmlspecialchars($p['name']) ?></p>
                                                <p class="text-xs text-gray-400 mt-0.5">Thêm ngày: <?= date('d/m/Y', strtotime($p['created_at'])) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <p class="font-medium text-gray-800"><?= htmlspecialchars($p['category_name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($p['brand_name']) ?></p>
                                    </td>
                                    <td class="py-4 px-6 font-bold text-red-600">
                                        <?= number_format($p['price'], 0, ',', '.') ?> đ
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <?php if($p['status'] == 'active'): ?>
                                            <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Đang bán</span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 bg-gray-100 text-gray-600 rounded-full text-xs font-bold">Đã ẩn</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="product_edit.php?id=<?= $p['id'] ?>" class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center hover:bg-blue-600 hover:text-white transition" title="Sửa">
                                                <i class="fa-solid fa-pen-to-square"></i>
                                            </a>
                                            
                                            <button onclick="deleteProduct(<?= $p['id'] ?>)" class="w-8 h-8 rounded-lg bg-red-50 text-red-600 flex items-center justify-center hover:bg-red-600 hover:text-white transition" title="Xóa">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
    function deleteProduct(id) {
        Swal.fire({
            title: 'Xóa sản phẩm này?',
            text: "Hành động này không thể hoàn tác! Toàn bộ cấu hình và thông số sẽ bị xóa theo.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Vâng, Xóa nó!',
            cancelButtonText: 'Hủy bỏ'
        }).then((result) => {
            if (result.isConfirmed) {
                // Gọi tới file API xử lý xóa
                fetch('product_delete.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Đã xóa!', 'Sản phẩm đã biến mất khỏi hệ thống.', 'success')
                        .then(() => window.location.reload());
                    } else {
                        Swal.fire('Lỗi!', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Lỗi hệ thống!', 'Không thể kết nối đến máy chủ.', 'error');
                });
            }
        })
    }
    </script>
</body>
</html>