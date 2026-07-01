<?php
session_start();

// Xóa tất cả các biến trong session
$_SESSION = array();

// Hủy toàn bộ session
session_destroy();

// Chuyển hướng người dùng về lại trang chủ sau khi đăng xuất
header("Location: index.php");
exit();
?>