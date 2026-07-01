<?php
session_start();

// Kiểm tra phân quyền (Chỉ Admin và Staff mới được vào)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    header("Location: ../index.php");
    exit();
}

require_once '../database.php';

// Hàm tạo Slug (Đường dẫn tĩnh) thân thiện
function createSlug($str) {
    $unicode = [
        'a' => 'á|à|ả|ã|ạ|ă|ắ|ặ|ằ|ẳ|ẵ|â|ấ|ầ|ẩ|ẫ|ậ', 'd' => 'đ',
        'e' => 'é|è|ẻ|ẽ|ẹ|ê|ế|ề|ể|ễ|ệ', 'i' => 'í|ì|ỉ|ĩ|ị',
        'o' => 'ó|ò|ỏ|õ|ọ|ô|ố|ồ|ổ|ỗ|ộ|ơ|ớ|ờ|ở|ỡ|ợ',
        'u' => 'ú|ù|ủ|ũ|ụ|ư|ứ|ừ|ử|ữ|ự', 'y' => 'ý|ỳ|ỷ|ỹ|ỵ',
    ];
    foreach ($unicode as $nonUnicode => $uni) {
        $str = preg_replace("/($uni)/i", $nonUnicode, $str);
    }
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9-]/', '-', $str);
    $str = preg_replace('/-+/', "-", $str);
    return $str . '-' . time();
}

$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 'active'")->fetchAll();
$brands = $pdo->query("SELECT id, name FROM brands WHERE status = 'active'")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category_id = $_POST['category_id'] ?? 0;
    $brand_id = $_POST['brand_id'] ?? 0;
    $price = $_POST['price'] ?? 0;
    $sale_price = $_POST['sale_price'] ?? 0;
    $thumbnail = trim($_POST['thumbnail'] ?? ''); 
    $description = trim($_POST['description'] ?? ''); // Đặc điểm nổi bật
    
    // Lấy màu sắc, ẩn RAM/ROM
    $color = trim($_POST['color'] ?? 'Mặc định');
    $ram = ''; 
    $rom = ''; 

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $status = $_POST['status'] ?? 'active';

    if (empty($name) || $category_id == 0 || $brand_id == 0 || $price <= 0) {
        $error = "Vui lòng nhập đầy đủ tên sản phẩm, chọn danh mục, thương hiệu và giá bán hợp lệ.";
    } else {
        try {
            $pdo->beginTransaction();

            $slug = createSlug($name);
            $sku = 'SP-' . strtoupper(substr(md5(uniqid()), 0, 6));

            // 1. Lưu sản phẩm chính (Bảng products)
            $sqlProduct = "INSERT INTO products (category_id, brand_id, name, slug, sku, description, price, sale_price, thumbnail, is_featured, is_new, status) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sqlProduct);
            $stmt->execute([$category_id, $brand_id, $name, $slug, $sku, $description, $price, $sale_price, $thumbnail, $is_featured, $is_new, $status]);
            
            $new_product_id = $pdo->lastInsertId();

            // 2. Lưu phiên bản Màu sắc (Bảng product_variants)
            $variant_sku = $sku . '-V1';
            $sqlVariant = "INSERT INTO product_variants (product_id, ram, rom, color, extra_price, sku, image, status) 
                           VALUES (?, ?, ?, ?, 0, ?, ?, 'active')";
            $pdo->prepare($sqlVariant)->execute([$new_product_id, $ram, $rom, $color, $variant_sku, $thumbnail]);

            // 3. Lưu Thông số kỹ thuật (Bảng product_specs)
            $spec_names = $_POST['spec_name'] ?? [];
            $spec_values = $_POST['spec_value'] ?? [];
            
            if (!empty($spec_names)) {
                $sqlSpec = "INSERT INTO product_specs (product_id, spec_name, spec_value) VALUES (?, ?, ?)";
                $stmtSpec = $pdo->prepare($sqlSpec);
                
                foreach ($spec_names as $index => $s_name) {
                    $s_val = $spec_values[$index] ?? '';
                    if (trim($s_name) !== '' && trim($s_val) !== '') {
                        $stmtSpec->execute([$new_product_id, trim($s_name), trim($s_val)]);
                    }
                }
            }

            $pdo->commit();
            $success = "Thêm sản phẩm thành công! Sản phẩm đã xuất hiện trên trang chủ.";

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Lỗi hệ thống: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thêm Sản Phẩm Mới - Admin PhoneVIP</title>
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
        <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto max-h-[calc(100vh-8rem)] scrollbar-thin">
            <a href="index.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl font-medium transition">
                <i class="fa-solid fa-chart-pie w-5"></i> Tổng quan
            </a>
            <a href="products.php" class="flex items-center gap-3 bg-blue-600 text-white px-4 py-2.5 rounded-xl font-medium transition shadow-md">
                <i class="fa-solid fa-mobile-screen w-5"></i> Quản lý sản phẩm
            </a>
        </nav>
        <div class="p-4 border-t border-gray-700">
            <a href="../logout.php" class="flex items-center gap-3 hover:bg-red-500 hover:text-white text-gray-300 px-4 py-2.5 rounded-xl font-medium transition">
                <i class="fa-solid fa-right-from-bracket w-5"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="h-16 bg-white shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <a href="products.php" class="text-gray-500 hover:text-primary transition"><i class="fa-solid fa-arrow-left text-lg"></i></a>
                <h1 class="text-xl font-bold text-gray-800">Thêm Sản Phẩm</h1>
            </div>
        </header>

        <div class="p-8 max-w-5xl mx-auto w-full">
            <?php if($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded shadow-sm text-sm font-medium"><?= $error ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm text-sm font-medium">
                    <?= $success ?> <a href="../index.php" target="_blank" class="underline font-bold ml-2">Xem trang chủ</a>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <h2 class="text-lg font-bold text-gray-800 border-b pb-3"><i class="fa-solid fa-circle-info text-primary mr-2"></i>Thông tin cơ bản</h2>
                            
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Tên sản phẩm <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required placeholder="VD: Samsung Galaxy S24 Ultra" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary outline-none">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Danh mục <span class="text-red-500">*</span></label>
                                    <select name="category_id" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none">
                                        <option value="">-- Chọn danh mục --</option>
                                        <?php foreach($categories as $cat) echo "<option value='{$cat['id']}'>{$cat['name']}</option>"; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Thương hiệu <span class="text-red-500">*</span></label>
                                    <select name="brand_id" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none">
                                        <option value="">-- Chọn thương hiệu --</option>
                                        <?php foreach($brands as $brand) echo "<option value='{$brand['id']}'>{$brand['name']}</option>"; ?>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Đặc điểm nổi bật (Mô tả)</label>
                                <textarea name="description" rows="5" placeholder="Nhập các tính năng nổi bật, mô tả chi tiết về sản phẩm..." class="w-full border border-gray-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-primary focus:border-primary outline-none resize-none"></textarea>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                            <div class="flex justify-between items-center border-b pb-3 mb-4">
                                <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-list-check text-green-500 mr-2"></i>Thông số kỹ thuật</h2>
                                <button type="button" onclick="addSpecRow()" class="text-sm bg-green-50 text-green-600 hover:bg-green-600 hover:text-white px-3 py-1.5 rounded-lg font-bold transition">
                                    + Thêm dòng
                                </button>
                            </div>
                            
                            <div id="specs-container" class="space-y-3">
                                <div class="flex items-center gap-3 spec-row">
                                    <input type="text" name="spec_name[]" value="Màn hình" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <input type="text" name="spec_value[]" placeholder="VD: 6.8 inch, Dynamic AMOLED 2X" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                                </div>
                                <div class="flex items-center gap-3 spec-row">
                                    <input type="text" name="spec_name[]" value="Camera sau" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <input type="text" name="spec_value[]" placeholder="VD: Chính 200 MP & Phụ 50 MP, 12 MP, 10 MP" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                                </div>
                                <div class="flex items-center gap-3 spec-row">
                                    <input type="text" name="spec_name[]" value="Dung lượng pin" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <input type="text" name="spec_value[]" placeholder="VD: 5000 mAh, Sạc nhanh 45W" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                                    <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <h2 class="text-lg font-bold text-gray-800 border-b pb-3"><i class="fa-solid fa-tags text-orange-500 mr-2"></i>Bán hàng</h2>
                            
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Giá gốc (VNĐ) <span class="text-red-500">*</span></label>
                                <input type="number" name="price" required min="1000" placeholder="VD: 34990000" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none text-red-600 font-bold">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Giá khuyến mãi (VNĐ)</label>
                                <input type="number" name="sale_price" min="0" placeholder="Bỏ trống nếu không giảm giá" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div class="pt-2">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Màu sắc mặc định</label>
                                <input type="text" name="color" placeholder="VD: Đen, Trắng, Titan..." class="w-full border border-blue-300 bg-blue-50 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none">
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2"><i class="fa-regular fa-image text-purple-500 mr-2"></i>Link Ảnh đại diện</label>
                                <input type="text" name="thumbnail" placeholder="Dán đường dẫn ảnh..." class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none text-sm">
                            </div>

                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                                <label class="block text-sm font-bold text-gray-700 mb-3">Hiển thị trang chủ</label>
                                <div class="space-y-3">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="is_featured" value="1" class="w-4 h-4 text-primary rounded focus:ring-primary">
                                        <span class="text-sm font-medium text-gray-700">Sản phẩm Nổi bật (HOT)</span>
                                    </label>
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="is_new" value="1" checked class="w-4 h-4 text-primary rounded focus:ring-primary">
                                        <span class="text-sm font-medium text-gray-700">Sản phẩm Mới (NEW)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex justify-end gap-4 sticky bottom-4 z-20">
                    <a href="products.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-xl transition">Hủy bỏ</a>
                    <button type="submit" class="bg-primary hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl shadow-md transition flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i> Lưu Sản Phẩm
                    </button>
                </div>
            </form>

        </div>
    </main>

    <script>
        function addSpecRow() {
            const container = document.getElementById('specs-container');
            const row = document.createElement('div');
            row.className = 'flex items-center gap-3 spec-row mt-3';
            row.innerHTML = `
                <input type="text" name="spec_name[]" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                <input type="text" name="spec_value[]" placeholder="Giá trị thông số" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary outline-none">
                <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
            `;
            container.appendChild(row);
        }

        function removeSpecRow(button) {
            button.closest('.spec-row').remove();
        }
    </script>
</body>
</html>