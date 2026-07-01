<?php
session_start();

// Kiểm tra phân quyền
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    header("Location: ../index.php");
    exit();
}

require_once '../database.php';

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

// 1. Lấy ID sản phẩm từ URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($product_id <= 0) die("Sản phẩm không hợp lệ.");

// 2. Lấy dữ liệu sản phẩm, biến thể và thông số hiện tại
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();
if (!$product) die("Không tìm thấy sản phẩm.");

$stmtVar = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? LIMIT 1");
$stmtVar->execute([$product_id]);
$variant = $stmtVar->fetch();

$stmtSpecs = $pdo->prepare("SELECT * FROM product_specs WHERE product_id = ?");
$stmtSpecs->execute([$product_id]);
$specs = $stmtSpecs->fetchAll();

$categories = $pdo->query("SELECT id, name FROM categories WHERE status = 'active'")->fetchAll();
$brands = $pdo->query("SELECT id, name FROM brands WHERE status = 'active'")->fetchAll();

$error = '';
$success = '';

// 3. Xử lý khi bấm nút Cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category_id = $_POST['category_id'] ?? 0;
    $brand_id = $_POST['brand_id'] ?? 0;
    $price = $_POST['price'] ?? 0;
    $sale_price = $_POST['sale_price'] ?? 0;
    $thumbnail = trim($_POST['thumbnail'] ?? ''); 
    $description = trim($_POST['description'] ?? '');
    $color = trim($_POST['color'] ?? 'Mặc định');

    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_new = isset($_POST['is_new']) ? 1 : 0;

    if (empty($name) || $category_id == 0 || $brand_id == 0 || $price <= 0) {
        $error = "Vui lòng nhập đầy đủ tên, danh mục, thương hiệu và giá bán.";
    } else {
        try {
            $pdo->beginTransaction();
            $slug = createSlug($name);

            // Cập nhật bảng products
            $sqlUpdate = "UPDATE products SET category_id=?, brand_id=?, name=?, slug=?, description=?, price=?, sale_price=?, thumbnail=?, is_featured=?, is_new=? WHERE id=?";
            $pdo->prepare($sqlUpdate)->execute([$category_id, $brand_id, $name, $slug, $description, $price, $sale_price, $thumbnail, $is_featured, $is_new, $product_id]);
            
            // Cập nhật màu sắc vào bảng product_variants
            if ($variant) {
                $sqlVarUpdate = "UPDATE product_variants SET color=?, image=? WHERE id=?";
                $pdo->prepare($sqlVarUpdate)->execute([$color, $thumbnail, $variant['id']]);
            }

            // Cập nhật thông số (Xóa thông số cũ và Insert lại thông số mới từ form)
            $pdo->prepare("DELETE FROM product_specs WHERE product_id=?")->execute([$product_id]);
            $spec_names = $_POST['spec_name'] ?? [];
            $spec_values = $_POST['spec_value'] ?? [];
            
            if (!empty($spec_names)) {
                $sqlSpec = "INSERT INTO product_specs (product_id, spec_name, spec_value) VALUES (?, ?, ?)";
                $stmtSpec = $pdo->prepare($sqlSpec);
                foreach ($spec_names as $index => $s_name) {
                    $s_val = $spec_values[$index] ?? '';
                    if (trim($s_name) !== '' && trim($s_val) !== '') {
                        $stmtSpec->execute([$product_id, trim($s_name), trim($s_val)]);
                    }
                }
            }

            $pdo->commit();
            $success = "Cập nhật sản phẩm thành công!";
            
            // Tải lại dữ liệu mới nhất để hiển thị
            $stmt->execute([$product_id]); $product = $stmt->fetch();
            $stmtVar->execute([$product_id]); $variant = $stmtVar->fetch();
            $stmtSpecs->execute([$product_id]); $specs = $stmtSpecs->fetchAll();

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
    <title>Sửa Sản Phẩm - Admin PhoneVIP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#2563eb', sidebar: '#1e293b' } } } }</script>
</head>
<body class="bg-gray-100 font-sans flex min-h-screen">

    <aside class="w-64 bg-sidebar text-white flex flex-col hidden md:flex shadow-xl">
        <div class="h-16 flex items-center justify-center border-b border-gray-700">
            <a href="../index.php" class="text-2xl font-black text-white tracking-tighter">PHONE<span class="text-orange-500">VIP</span></a>
        </div>
        <nav class="flex-1 px-4 py-6 space-y-1">
            <a href="index.php" class="flex items-center gap-3 hover:bg-gray-800 text-gray-300 hover:text-white px-4 py-2.5 rounded-xl transition"><i class="fa-solid fa-chart-pie w-5"></i> Tổng quan</a>
            <a href="products.php" class="flex items-center gap-3 bg-blue-600 text-white px-4 py-2.5 rounded-xl shadow-md"><i class="fa-solid fa-mobile-screen w-5"></i> Quản lý sản phẩm</a>
        </nav>
    </aside>

    <main class="flex-1 flex flex-col h-screen overflow-y-auto">
        <header class="h-16 bg-white shadow-sm flex items-center justify-between px-8 sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <a href="products.php" class="text-gray-500 hover:text-primary transition"><i class="fa-solid fa-arrow-left text-lg"></i></a>
                <h1 class="text-xl font-bold text-gray-800">Sửa Sản Phẩm: #<?= $product['id'] ?></h1>
            </div>
        </header>

        <div class="p-8 max-w-5xl mx-auto w-full">
            <?php if($error) echo "<div class='bg-red-50 text-red-700 p-4 mb-6 rounded'>$error</div>"; ?>
            <?php if($success) echo "<div class='bg-green-50 text-green-700 p-4 mb-6 rounded'>$success <a href='../product_detail.php?id={$product['id']}' target='_blank' class='underline font-bold ml-2'>Xem sản phẩm</a></div>"; ?>

            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <h2 class="text-lg font-bold text-gray-800 border-b pb-3">Thông tin cơ bản</h2>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Tên sản phẩm <span class="text-red-500">*</span></label>
                                <input type="text" name="name" value="<?= htmlspecialchars($product['name']) ?>" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Danh mục <span class="text-red-500">*</span></label>
                                    <select name="category_id" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 outline-none">
                                        <?php foreach($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category_id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Thương hiệu <span class="text-red-500">*</span></label>
                                    <select name="brand_id" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 outline-none">
                                        <?php foreach($brands as $brand): ?>
                                            <option value="<?= $brand['id'] ?>" <?= $brand['id'] == $product['brand_id'] ? 'selected' : '' ?>><?= htmlspecialchars($brand['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Đặc điểm nổi bật (Mô tả)</label>
                                <textarea name="description" rows="5" class="w-full border border-gray-300 rounded-xl px-4 py-3 outline-none resize-none"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                            <div class="flex justify-between items-center border-b pb-3 mb-4">
                                <h2 class="text-lg font-bold text-gray-800">Thông số kỹ thuật</h2>
                                <button type="button" onclick="addSpecRow()" class="text-sm bg-green-50 text-green-600 hover:bg-green-600 hover:text-white px-3 py-1.5 rounded-lg font-bold transition">+ Thêm dòng</button>
                            </div>
                            
                            <div id="specs-container" class="space-y-3">
                                <?php if(!empty($specs)): ?>
                                    <?php foreach($specs as $spec): ?>
                                        <div class="flex items-center gap-3 spec-row">
                                            <input type="text" name="spec_name[]" value="<?= htmlspecialchars($spec['spec_name']) ?>" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                                            <input type="text" name="spec_value[]" value="<?= htmlspecialchars($spec['spec_value']) ?>" placeholder="Giá trị" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                                            <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="flex items-center gap-3 spec-row">
                                        <input type="text" name="spec_name[]" value="Màn hình" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                                        <input type="text" name="spec_value[]" placeholder="VD: 6.8 inch..." class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                                        <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <h2 class="text-lg font-bold text-gray-800 border-b pb-3">Bán hàng</h2>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Giá gốc (VNĐ) <span class="text-red-500">*</span></label>
                                <input type="number" name="price" value="<?= $product['price'] ?>" required class="w-full border border-gray-300 rounded-xl px-4 py-2.5 outline-none text-red-600 font-bold">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Giá khuyến mãi (VNĐ)</label>
                                <input type="number" name="sale_price" value="<?= $product['sale_price'] ?>" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 outline-none">
                            </div>
                            <div class="pt-2">
                                <label class="block text-sm font-bold text-gray-700 mb-2">Màu sắc mặc định</label>
                                <input type="text" name="color" value="<?= htmlspecialchars($variant['color'] ?? '') ?>" class="w-full border border-blue-300 bg-blue-50 rounded-xl px-4 py-2.5 outline-none">
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-5">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Link Ảnh đại diện</label>
                                <input type="url" name="thumbnail" value="<?= htmlspecialchars($product['thumbnail']) ?>" class="w-full border border-gray-300 rounded-xl px-4 py-2.5 outline-none text-sm mb-3">
                                <?php if($product['thumbnail']): ?>
                                    <img src="<?= htmlspecialchars($product['thumbnail']) ?>" class="w-full h-40 object-contain border rounded-xl">
                                <?php endif; ?>
                            </div>

                            <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                                <label class="block text-sm font-bold text-gray-700 mb-3">Hiển thị trang chủ</label>
                                <div class="space-y-3">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?> class="w-4 h-4 text-primary rounded focus:ring-primary">
                                        <span class="text-sm font-medium text-gray-700">Sản phẩm Nổi bật (HOT)</span>
                                    </label>
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="checkbox" name="is_new" value="1" <?= $product['is_new'] ? 'checked' : '' ?> class="w-4 h-4 text-primary rounded focus:ring-primary">
                                        <span class="text-sm font-medium text-gray-700">Sản phẩm Mới (NEW)</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 flex justify-end gap-4 sticky bottom-4 z-20">
                    <a href="products.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold py-3 px-6 rounded-xl transition">Quay lại</a>
                    <button type="submit" class="bg-primary hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-xl shadow-md transition">
                        <i class="fa-solid fa-floppy-disk mr-2"></i> Cập nhật thay đổi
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
                <input type="text" name="spec_name[]" placeholder="Tên thông số" class="w-1/3 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                <input type="text" name="spec_value[]" placeholder="Giá trị thông số" class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm outline-none">
                <button type="button" onclick="removeSpecRow(this)" class="text-red-400 hover:text-red-600 px-2"><i class="fa-solid fa-trash"></i></button>
            `;
            container.appendChild(row);
        }
        function removeSpecRow(button) { button.closest('.spec-row').remove(); }
    </script>
</body>
</html>