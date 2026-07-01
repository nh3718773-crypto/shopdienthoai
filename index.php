<?php
session_start();

// BẢO MẬT: Kiểm tra nếu chưa đăng nhập hoặc là Khách hàng (role_id = 3) thì đuổi ra ngoài
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    header("Location: ../index.php");
    exit();
}

// Lùi ra 1 cấp để gọi file database
require_once '../database.php';

// 1. Thống kê Tổng doanh thu (Chỉ tính đơn đã hoàn thành)
$stmtRev = $pdo->query("SELECT SUM(total) as revenue FROM orders WHERE status = 'completed'");
$revenue = $stmtRev->fetch()['revenue'] ?? 0;

// 2. Thống kê Số đơn hàng mới (Chờ xác nhận)
$stmtOrders = $pdo->query("SELECT COUNT(id) as pending_orders FROM orders WHERE status = 'pending'");
$pending_orders = $stmtOrders->fetch()['pending_orders'] ?? 0;

// 3. Thống kê Số khách hàng
$stmtUsers = $pdo->query("SELECT COUNT(id) as total_users FROM users WHERE role_id = 3");
$total_users = $stmtUsers->fetch()['total_users'] ?? 0;

// 4. Thống kê Tổng số sản phẩm đang kinh doanh
$stmtProducts = $pdo->query("SELECT COUNT(id) as total_products FROM products WHERE status = 'active'");
$total_products = $stmtProducts->fetch()['total_products'] ?? 0;

// 5. Lấy danh sách 5 đơn hàng mới nhất
$stmtRecentOrders = $pdo->query("
    SELECT order_code, full_name, total, status, created_at 
    FROM orders 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recentOrders = $stmtRecentOrders->fetchAll();

// Hàm hỗ trợ hiển thị màu sắc trạng thái đơn hàng
function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded-md text-xs font-bold">Chờ xác nhận</span>',
        'confirmed' => '<span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-md text-xs font-bold">Đã xác nhận</span>',
        'shipping' => '<span class="px-2 py-1 bg-purple-100 text-purple-700 rounded-md text-xs font-bold">Đang giao</span>',
        'completed' => '<span class="px-2 py-1 bg-green-100 text-green-700 rounded-md text-xs font-bold">Hoàn thành</span>',
        'cancelled' => '<span class="px-2 py-1 bg-red-100 text-red-700 rounded-md text-xs font-bold">Đã hủy</span>'
    ];
    return $badges[$status] ?? '<span class="px-2 py-1 bg-gray-100 text-gray-700 rounded-md text-xs font-bold">Không rõ</span>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Quản trị PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#2563eb', sidebar: '#1e293b' } } } }
    </script>
</head>
<body class="bg-gray-100 font-sans flex min-h-screen">

    <!-- SIDEBAR BÊN TRÁI -->
    <aside class="w-64 bg-sidebar text-white flex flex-col hidden md:flex shadow-xl">
        <div class="h-16 flex items-center justify-center border-b border-gray-700">
            <a href="../index.php" class="text-2xl font-black text-white tracking-tighter">
                PHONE<span class="text-orange-500">VIP</span>
            </a>
        </div>
        
        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto max-h-[calc(100vh-8rem)] scrollbar-thin">
            <a href="index.php" class="flex items-center gap-3 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-medium transition shadow-md">
                <i class="fa-solid fa-chart-pie w-5"></i> Tổng quan
            </a>
            <a href="orders.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl font-medium transition">
                <i class="fa-solid fa-box-open w-5"></i> Quản lý đơn hàng
            </a>
            <a href="inventory.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl font-medium transition">
                <i class="fa-solid fa-warehouse w-5"></i> Quản lý kho
            </a>

            <!-- PHÂN QUYỀN NÂNG CAO: Chỉ dành riêng cho ADMIN -->
            <?php if (isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1): ?>
                <div class="pt-4 pb-1 px-4 text-xs font-bold text-gray-500 uppercase tracking-wider">Cấu hình sản phẩm</div>
                <a href="products.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl font-medium transition">
                    <i class="fa-solid fa-mobile-screen w-5"></i> Quản lý sản phẩm
                </a>
                <a href="categories.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl font-medium transition">
                    <i class="fa-solid fa-layer-group w-5"></i> Quản lý danh mục
                </a>
            <?php endif; ?>
        </nav>
        
        <div class="p-4 border-t border-gray-700">
            <a href="../logout.php" class="flex items-center gap-3 hover:bg-red-500 hover:text-white text-gray-300 px-4 py-2.5 rounded-xl font-medium transition">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <!-- CONTENT BÊN PHẢI -->
    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="h-16 bg-white shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
            <h1 class="text-xl font-bold text-gray-800">Bảng điều khiển</h1>
            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($_SESSION['full_name']) ?></p>
                    <p class="text-xs text-gray-500"><?= $_SESSION['role_id'] == 1 ? 'Quản trị viên (Admin)' : 'Nhân viên (Staff)' ?></p>
                </div>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['full_name']) ?>&background=2563eb&color=fff" class="w-10 h-10 rounded-full shadow-sm border-2 border-white">
            </div>
        </header>

        <div class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-blue-500 flex items-center justify-between hover:shadow-md transition">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1">Tổng Doanh Thu</p>
                        <h3 class="text-2xl font-bold text-gray-800"><?= number_format($revenue, 0, ',', '.') ?> đ</h3>
                    </div>
                    <div class="w-12 h-12 bg-blue-50 rounded-full flex items-center justify-center text-blue-500 text-xl">
                        <i class="fa-solid fa-wallet"></i>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-yellow-500 flex items-center justify-between hover:shadow-md transition">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1">Đơn Cần Xử Lý</p>
                        <h3 class="text-2xl font-bold text-gray-800"><?= $pending_orders ?> <span class="text-sm font-normal text-gray-500">đơn</span></h3>
                    </div>
                    <div class="w-12 h-12 bg-yellow-50 rounded-full flex items-center justify-center text-yellow-500 text-xl">
                        <i class="fa-solid fa-box"></i>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-green-500 flex items-center justify-between hover:shadow-md transition">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1">Khách Hàng</p>
                        <h3 class="text-2xl font-bold text-gray-800"><?= $total_users ?> <span class="text-sm font-normal text-gray-500">người</span></h3>
                    </div>
                    <div class="w-12 h-12 bg-green-50 rounded-full flex items-center justify-center text-green-500 text-xl">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm p-6 border-l-4 border-purple-500 flex items-center justify-between hover:shadow-md transition">
                    <div>
                        <p class="text-sm font-medium text-gray-500 mb-1">Sản Phẩm</p>
                        <h3 class="text-2xl font-bold text-gray-800"><?= $total_products ?> <span class="text-sm font-normal text-gray-500">máy</span></h3>
                    </div>
                    <div class="w-12 h-12 bg-purple-50 rounded-full flex items-center justify-center text-purple-500 text-xl">
                        <i class="fa-solid fa-mobile-screen"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
                    <h2 class="text-lg font-bold text-gray-800">Đơn hàng mới nhất</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-white border-b border-gray-100 text-sm text-gray-500">
                                <th class="py-4 px-6 font-semibold">Mã đơn</th>
                                <th class="py-4 px-6 font-semibold">Khách hàng</th>
                                <th class="py-4 px-6 font-semibold">Ngày đặt</th>
                                <th class="py-4 px-6 font-semibold">Tổng tiền</th>
                                <th class="py-4 px-6 font-semibold">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm">
                            <?php if(empty($recentOrders)): ?>
                                <tr><td colspan="5" class="py-8 text-center text-gray-400">Chưa có đơn hàng nào trong hệ thống.</td></tr>
                            <?php else: ?>
                                <?php foreach($recentOrders as $order): ?>
                                <tr class="border-b border-gray-50 hover:bg-gray-50/50 transition">
                                    <td class="py-3 px-6 font-bold text-gray-800"><?= htmlspecialchars($order['order_code']) ?></td>
                                    <td class="py-3 px-6"><?= htmlspecialchars($order['full_name']) ?></td>
                                    <td class="py-3 px-6 text-gray-500"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td class="py-3 px-6 font-bold text-red-600"><?= number_format($order['total'], 0, ',', '.') ?> đ</td>
                                    <td class="py-3 px-6"><?= getStatusBadge($order['status']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>